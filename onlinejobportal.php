<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// DATABASE CONNECTION
$host = "localhost";
$user = "root";
$pass = "";
$db_name = "job_portal_db";

$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Database Connection failed: " . $conn->connect_error);
}
$conn->query("CREATE DATABASE IF NOT EXISTS $db_name");
$conn->select_db($db_name);

// TABLES
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    name VARCHAR(100), 
    email VARCHAR(100) UNIQUE, 
    password VARCHAR(255)
)");

$conn->query("CREATE TABLE IF NOT EXISTS jobs (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    posted_by INT, 
    title VARCHAR(100), 
    company VARCHAR(100), 
    location VARCHAR(100), 
    salary VARCHAR(50), 
    type VARCHAR(50), 
    description TEXT
)");

$conn->query("CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    user_id INT, 
    job_id INT, 
    resume VARCHAR(255), 
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// GLOBAL VARIABLES
$msg = "";
$error = "";
$page = $_GET['page'] ?? 'home';

// FORM PROCESSING
if (isset($_POST['register'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $q = "INSERT INTO users (name,email,password) VALUES ('$name','$email','$password')";
    if ($conn->query($q)) {
        header("Location:?page=login&reg=success"); exit();
    } else { $error = "Registration failed. Email might be used."; }
}

if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $res = $conn->query("SELECT * FROM users WHERE email='$email'");
    if ($res->num_rows > 0) {
        $u = $res->fetch_assoc();
        if (password_verify($password, $u['password'])) {
            $_SESSION['user_id']=$u['id']; $_SESSION['name']=$u['name'];
            header("Location:?page=explore"); exit();
        } else { $error="Incorrect password."; }
    } else { $error="No account found with that email."; }
}

if (isset($_POST['post_job'])) {
    $title = mysqli_real_escape_string($conn,$_POST['title']);
    $company = mysqli_real_escape_string($conn,$_POST['company']);
    $location = mysqli_real_escape_string($conn,$_POST['location']);
    $salary = mysqli_real_escape_string($conn,$_POST['salary']);
    $type = mysqli_real_escape_string($conn,$_POST['type']);
    $desc = mysqli_real_escape_string($conn,$_POST['desc']);
    $user_id = $_SESSION['user_id'];

    $conn->query("INSERT INTO jobs (posted_by,title,company,location,salary,type,description)
                  VALUES ('$user_id','$title','$company','$location','$salary','$type','$desc')");
    $msg="Job successfully published!";
}

// APPLY JOB WITH RESUME UPLOAD
if (isset($_POST['apply_job'])) {
    if (!isset($_SESSION['user_id'])) { header("Location:?page=login"); exit(); }

    $job_id = (int)$_POST['job_id'];
    $user_id = $_SESSION['user_id'];

    $resume = "";
    if (isset($_FILES['resume']) && $_FILES['resume']['error']==0) {
        $ext = pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION);
        $resume = "resumes/".$user_id."_".$job_id.".".$ext;
        move_uploaded_file($_FILES['resume']['tmp_name'], $resume);
    }

    $check = $conn->query("SELECT id FROM applications WHERE user_id='$user_id' AND job_id='$job_id'");
    if ($check->num_rows==0) {
        $conn->query("INSERT INTO applications (user_id,job_id,resume) VALUES ('$user_id','$job_id','$resume')");
        $msg="Application sent successfully!";
    } else { $error="You already applied."; }
}

// LOGOUT
if (isset($_GET['logout'])) {
    session_destroy(); header("Location:?page=home"); exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ONLINE JOB STREAM | Pro Job Network</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
<style>
body{font-family:'Plus Jakarta Sans',sans-serif;background:#fcfcfd;color:#1a1a1a}
.glass-nav{background:rgba(255,255,255,.85);backdrop-filter:blur(12px);border-bottom:1px solid #eee}
.card-pro{background:white;border:1px solid #f0f0f0;border-radius:24px;transition:all .3s ease}
.card-pro:hover{border-color:#3b82f6;box-shadow:0 20px 25px -5px rgba(0,0,0,.05);transform:translateY(-2px)}
</style>
</head>
<body>
<nav class="sticky top-0 z-50 glass-nav py-4 px-10 flex justify-between items-center">
<div class="flex items-center gap-10">
<a href="?page=home" class="text-2xl font-extrabold bg-gradient-to-r from-blue-600 to-indigo-700 bg-clip-text text-transparent">ONLINE JOB STREAM</a>
<?php if(isset($_SESSION['user_id'])): ?>
<div class="hidden md:flex gap-8 text-sm font-semibold text-gray-500">
<a href="?page=explore" class="hover:text-blue-600 transition">Find Jobs</a>
<a href="?page=post-job" class="hover:text-blue-600 transition">Post Job</a>
<a href="?page=my-apps" class="hover:text-blue-600 transition">My Application</a>
</div>
<?php endif; ?>
</div>
<div class="flex items-center gap-6">
<?php if(isset($_SESSION['user_id'])): ?>
<div class="text-right">
<p class="text-xs text-gray-400 font-bold uppercase tracking-tighter">Candidate</p>
<p class="text-sm font-bold text-gray-800"><?php echo htmlspecialchars($_SESSION['name']); ?></p>
</div>
<a href="?logout=1" class="bg-gray-100 text-gray-600 px-4 py-2 rounded-xl text-xs font-bold hover:bg-red-50 hover:text-red-600 transition">Logout</a>
<?php else: ?>
<a href="?page=login" class="text-sm font-bold text-gray-600 hover:text-blue-600">Login</a>
<a href="?page=register" class="bg-blue-600 text-white px-6 py-2.5 rounded-full text-sm font-bold shadow-lg shadow-blue-200 transition">Join Now</a>
<?php endif; ?>
</div>
</nav>

<div class="max-w-6xl mx-auto p-6">

<?php if($msg!=""): ?><div class="mb-6 p-4 bg-blue-50 text-blue-700 border border-blue-100 rounded-2xl text-sm font-bold text-center">✓ <?php echo $msg; ?></div><?php endif; ?>
<?php if($error!=""): ?><div class="mb-6 p-4 bg-red-50 text-red-700 border border-red-100 rounded-2xl text-sm font-bold text-center">⚠ <?php echo $error; ?></div><?php endif; ?>

<?php if($page=='home'): ?>
<header class="py-24 text-center">
<h1 class="text-7xl font-extrabold tracking-tight text-slate-900 mb-8">Elevate your <span class="text-blue-600">career</span>.</h1>
<p class="text-xl text-gray-500 max-w-2xl mx-auto mb-12">The world's most innovative companies post their open roles here. Connect, apply, and get hired.</p>
<div class="flex justify-center gap-4">
<a href="?page=explore" class="bg-slate-900 text-white px-10 py-4 rounded-2xl font-bold hover:scale-105 transition shadow-2xl">Browse Positions</a>
<a href="?page=post-job" class="bg-white border border-gray-200 text-gray-700 px-10 py-4 rounded-2xl font-bold hover:bg-gray-50 transition">For Recruiters</a>
</div>
</header>

<?php elseif($page=='register'||$page=='login'): ?>
<div class="max-w-md mx-auto mt-12 bg-white p-10 rounded-[32px] border border-gray-100 shadow-2xl">
<h2 class="text-3xl font-extrabold mb-8"><?php echo ($page=='login'?'Login':'Create Account'); ?></h2>
<form method="POST" class="space-y-4">
<?php if($page=='register'): ?><input type="text" name="name" placeholder="Full Name" required class="w-full bg-gray-50 rounded-2xl p-4 border-none focus:ring-2 focus:ring-blue-500 outline-none"><?php endif; ?>
<input type="email" name="email" placeholder="Email Address" required class="w-full bg-gray-50 rounded-2xl p-4 border-none focus:ring-2 focus:ring-blue-500 outline-none">
<input type="password" name="password" placeholder="Password" required class="w-full bg-gray-50 rounded-2xl p-4 border-none focus:ring-2 focus:ring-blue-500 outline-none">
<button name="<?php echo $page; ?>" class="w-full bg-blue-600 text-white py-4 rounded-2xl font-extrabold text-lg hover:bg-blue-700 transition shadow-lg shadow-blue-100 mt-4"><?php echo ($page=='login'?'Sign In':'Create My Profile'); ?></button>
</form>
</div>

<?php elseif($page=='explore'): ?>
<div class="grid grid-cols-1 md:grid-cols-12 gap-10 mt-10">
<div class="md:col-span-3">
<div class="sticky top-28 space-y-6">
<h3 class="text-xs font-black text-gray-400 uppercase tracking-widest">Filters</h3>
<form method="GET" class="space-y-3">
<input type="hidden" name="page" value="explore">
<input type="text" name="q" value="<?php echo $_GET['q'] ?? ''; ?>" placeholder="Job title/city..." class="w-full bg-white border border-gray-200 rounded-2xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
<button class="w-full bg-slate-900 text-white py-3 rounded-2xl font-bold text-xs hover:bg-black transition">Update Board</button>
</form>
</div>
</div>

<div class="md:col-span-9 space-y-6">
<h2 class="text-3xl font-extrabold text-slate-900 mb-8">Live Opportunities</h2>
<?php
$search="";
if(isset($_GET['q'])) { $q=mysqli_real_escape_string($conn,$_GET['q']); $search="WHERE title LIKE '%$q%' OR company LIKE '%$q%' OR location LIKE '%$q%'"; }
$jobs=$conn->query("SELECT * FROM jobs $search ORDER BY id DESC");
if($jobs->num_rows==0){ echo "<p class='text-center py-20 text-gray-400'>No jobs found yet.</p>"; }
while($job=$jobs->fetch_assoc()):
?>
<div class="card-pro p-8 flex flex-col md:flex-row justify-between items-center gap-6">
<div class="flex gap-6 items-center">
<div class="w-16 h-16 bg-blue-600 rounded-2xl flex items-center justify-center text-white text-2xl font-black italic shadow-lg shadow-blue-100"><?php echo substr($job['company'],0,1); ?></div>
<div>
<h3 class="text-xl font-black text-slate-900"><?php echo $job['title']; ?></h3>
<p class="text-sm font-bold text-blue-600"><?php echo $job['company']; ?> • <span class="text-gray-400 font-medium"><?php echo $job['location']; ?></span></p>
<div class="mt-4 flex gap-2">
<span class="px-3 py-1 bg-green-50 text-green-600 rounded-lg text-[10px] font-black uppercase tracking-widest"><?php echo $job['salary']; ?></span>
<span class="px-3 py-1 bg-slate-100 text-slate-500 rounded-lg text-[10px] font-black uppercase tracking-widest"><?php echo $job['type']; ?></span>
</div>
</div>
<form method="POST" enctype="multipart/form-data" class="flex flex-col md:flex-row gap-3">
<input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
<input type="file" name="resume" required class="rounded-xl text-sm p-2 border border-gray-200">
<button type="submit" name="apply_job" class="w-full md:w-auto text-center bg-blue-600 text-white px-8 py-3 rounded-xl font-black text-sm hover:bg-blue-700 transition">Apply</button>
</form>
</div>
</div>
<?php endwhile; ?>
</div>
</div>

<?php elseif($page=='post-job'): ?>
<div class="max-w-2xl mx-auto bg-white p-12 rounded-[40px] border border-gray-100 shadow-xl">
<h2 class="text-3xl font-black mb-8 text-slate-900">Post a Vacancy</h2>
<form method="POST" class="space-y-5">
<input type="text" name="title" required placeholder="Role Title" class="w-full bg-gray-50 border-none rounded-2xl p-4 focus:ring-2 focus:ring-blue-500 outline-none">
<div class="grid grid-cols-2 gap-4">
<input type="text" name="company" required placeholder="Company" class="bg-gray-50 border-none rounded-2xl p-4 focus:ring-2 focus:ring-blue-500 outline-none">
<input type="text" name="location" required placeholder="Location" class="bg-gray-50 border-none rounded-2xl p-4 focus:ring-2 focus:ring-blue-500 outline-none">
</div>
<div class="grid grid-cols-2 gap-4">
<input type="text" name="salary" required placeholder="Salary Range" class="bg-gray-50 border-none rounded-2xl p-4 focus:ring-2 focus:ring-blue-500 outline-none">
<select name="type" class="bg-gray-50 border-none rounded-2xl p-4 focus:ring-2 focus:ring-blue-500 outline-none font-bold">
<option>Full-time</option><option>Contract</option><option>Internship</option>
</select>
</div>
<textarea name="desc" rows="4" required placeholder="Description" class="w-full bg-gray-50 border-none rounded-2xl p-4 focus:ring-2 focus:ring-blue-500 outline-none"></textarea>
<button name="post_job" class="w-full bg-slate-900 text-white py-5 rounded-2xl font-black text-lg hover:bg-black transition mt-4">Publish Job</button>
</form>
</div>

<?php elseif($page=='my-apps'): ?>
<div class="max-w-4xl mx-auto py-10">
<h2 class="text-4xl font-black mb-10 text-slate-900 italic underline decoration-blue-200">My Applications</h2>
<div class="bg-white rounded-[32px] border border-gray-100 shadow-xl overflow-hidden">
<table class="w-full text-left">
<thead class="bg-gray-50 text-[10px] font-black text-gray-400 uppercase tracking-widest">
<tr><th class="p-6">Job</th><th class="p-6">Company</th><th class="p-6">Date</th><th class="p-6 text-right">Resume</th></tr>
</thead>
<tbody class="divide-y divide-gray-50 text-sm">
<?php
$uid=$_SESSION['user_id'];
$apps=$conn->query("SELECT jobs.*,applications.applied_at,applications.resume 
                    FROM applications JOIN jobs ON applications.job_id=jobs.id 
                    WHERE applications.user_id=$uid");
while($a=$apps->fetch_assoc()):
?>
<tr>
<td class="p-6 font-black"><?php echo $a['title']; ?></td>
<td class="p-6 font-bold text-blue-600"><?php echo $a['company']; ?></td>
<td class="p-6 text-gray-400 font-medium"><?php echo date('M d, Y',strtotime($a['applied_at'])); ?></td>
<td class="p-6 text-right">
<?php if($a['resume']!=""): ?><a href="<?php echo $a['resume']; ?>" class="text-blue-600 font-bold text-sm hover:underline" target="_blank">View Resume</a><?php endif; ?>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>
</div>
<?php endif; ?>

</div>
<!-- Code injected by live-server -->
<script>
	// <![CDATA[  <-- For SVG support
	if ('WebSocket' in window) {
		(function () {
			function refreshCSS() {
				var sheets = [].slice.call(document.getElementsByTagName("link"));
				var head = document.getElementsByTagName("head")[0];
				for (var i = 0; i < sheets.length; ++i) {
					var elem = sheets[i];
					var parent = elem.parentElement || head;
					parent.removeChild(elem);
					var rel = elem.rel;
					if (elem.href && typeof rel != "string" || rel.length == 0 || rel.toLowerCase() == "stylesheet") {
						var url = elem.href.replace(/(&|\?)_cacheOverride=\d+/, '');
						elem.href = url + (url.indexOf('?') >= 0 ? '&' : '?') + '_cacheOverride=' + (new Date().valueOf());
					}
					parent.appendChild(elem);
				}
			}
			var protocol = window.location.protocol === 'http:' ? 'ws://' : 'wss://';
			var address = protocol + window.location.host + window.location.pathname + '/ws';
			var socket = new WebSocket(address);
			socket.onmessage = function (msg) {
				if (msg.data == 'reload') window.location.reload();
				else if (msg.data == 'refreshcss') refreshCSS();
			};
			if (sessionStorage && !sessionStorage.getItem('IsThisFirstTime_Log_From_LiveServer')) {
				console.log('Live reload enabled.');
				sessionStorage.setItem('IsThisFirstTime_Log_From_LiveServer', true);
			}
		})();
	}
	else {
		console.error('Upgrade your browser. This Browser is NOT supported WebSocket for Live-Reloading.');
	}
	// ]]>
</script>
</body>
</html>
