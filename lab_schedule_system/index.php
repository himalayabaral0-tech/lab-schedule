<?php
session_start();
require_once __DIR__ . "/db.php";

$action = $_POST['action'] ?? 'login';
$message = "";
$message_type = "";

// Fetch roles for registration dropdown
$roles_query = mysqli_query($conn, "SELECT * FROM role");

if(isset($_POST['submit'])){
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    $role_id = mysqli_real_escape_string($conn, $_POST['role_id']); 

    if($action === 'register'){
        $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
        $phone = mysqli_real_escape_string($conn, $_POST['phone']);

        // --- VALIDATION ---
        if(trim($full_name) === ''){
            $message = "Full Name cannot be empty!";
            $message_type = "error";
        }
        elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
            $message = "Please enter a valid email address!";
            $message_type = "error";
        } 
        elseif(!preg_match('/^[0-9]{10}$/', $phone)){
            $message = "Phone number must be exactly 10 digits!";
            $message_type = "error";
        } 
        elseif(
            strlen($password) < 8 || 
            !preg_match('/[A-Z]/', $password) || 
            !preg_match('/[a-z]/', $password) || 
            !preg_match('/[0-9]/', $password) || 
            !preg_match('/[\W]/', $password)
        ){
            $message = "Password must be at least 8 characters with uppercase, lowercase, number & special character!";
            $message_type = "error";
        } 
        else {
            $check = mysqli_query($conn, "SELECT user_id FROM user WHERE email='$email'");
            if(mysqli_num_rows($check) > 0){
                $message = "Error: Email already exists!";
                $message_type = "error";
            } else {
                $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
                $sql = "INSERT INTO user (full_name, email, phone, password, role_id, status) 
                        VALUES ('$full_name', '$email', '$phone', '$hashed_pass', '$role_id', 1)";
                if(mysqli_query($conn, $sql)){
                    $message = "Success! Account created. You can login now.";
                    $message_type = "success";
                    $action = 'login';
                } else {
                    $message = "Database error. Please try again.";
                    $message_type = "error";
                }
            }
        }
    } else {
        // LOGIN
        $query = mysqli_query($conn, "SELECT u.*, r.role_name 
                                      FROM user u 
                                      JOIN role r ON u.role_id=r.role_id 
                                      WHERE u.email='$email' 
                                      AND u.role_id='$role_id' 
                                      AND u.status=1");
        $user = mysqli_fetch_assoc($query);

        if($user){
            if(password_verify($password, $user['password'])){
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['role'] = $user['role_name'];
                $_SESSION['role_id'] = $user['role_id'];
                $_SESSION['full_name'] = $user['full_name'];

                // ROLE-BASED REDIRECT (update with your actual paths)
                $routes = [
                    'Admin' => '/lab_schedule_system/admin/dashboard.php',
                    'HOD' => '/lab_schedule_system/hod/hdash.php',
                    'Lab Assistant' => '/lab_schedule_system/lab_assistant/dashboard.php',
                    'Teacher' => '/lab_schedule_system/teacher/dashboard.php'
                ];

                header("Location: " . $routes[$user['role_name']]);
                exit;
            } else {
                $message = "Incorrect password!";
                $message_type = "error";
            }
        } else {
            $message = "Account not found or inactive!";
            $message_type = "error";
        }
    }
}

// Fetch active sliders
$slider = mysqli_query($conn, "SELECT * FROM slider WHERE status=1");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>University Lab Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
body, html { height:100%; width:100%; overflow:hidden; background:#000; }

.main-container { display:flex; height:100vh; width:100%; position:relative; }
.slider-wrapper { position:absolute; top:0; left:0; width:100%; height:100%; z-index:1; }
.slider-wrapper img { width:100%; height:100%; object-fit:cover; position:absolute; opacity:0; transition:opacity 1.2s ease-in-out; }
.slider-wrapper img.active { opacity:1; }
.dots-nav { position:absolute; bottom:30px; left:50%; transform:translateX(-50%); display:flex; gap:12px; z-index:10; }
.dot { width:12px; height:12px; border-radius:50%; background:rgba(255,255,255,0.5); cursor:pointer; transition:0.3s; }
.dot.active { background:#fff; transform:scale(1.4); }

.blue-auth-container { position:absolute; right:0; top:0; width:50%; height:100%; background:rgba(0,74,173,0.9); backdrop-filter:blur(15px); z-index:5; display:flex; justify-content:center; align-items:center; color:white; overflow:hidden; box-shadow:-10px 0 60px rgba(0,0,0,0.4); }
.blue-auth-container::before { content:''; position:absolute; left:-60px; top:0; width:120px; height:100%; background:inherit; border-radius:50% 0 0 50%; transform:rotate(-5deg); z-index:1; }

.auth-content { width:100%; max-width:420px; padding:20px; z-index:2; }
.logo-box img { max-width:140px; margin-bottom:20px; }
.welcome-text h1 { font-size:34px; font-weight:700; margin-bottom:5px; }
.welcome-text p { font-size:15px; opacity:0.85; margin-bottom:25px; }

.form-wrapper form { display:flex; flex-direction:column; gap:14px; }
.form-wrapper input, .form-wrapper select { padding:15px; border-radius:12px; border:1px solid rgba(255,255,255,0.2); font-size:15px; width:100%; background:rgba(255,255,255,0.1); color:white; outline:none; transition:0.3s; }
.form-wrapper input::placeholder { color: rgba(255,255,255,0.7); }
.form-wrapper input:focus, .form-wrapper select:focus { background:rgba(255,255,255,0.2); border-color:#ffcc00; }
.form-wrapper select option { background:#004aad; color:white; }

.form-wrapper button { padding:16px; background:#ffcc00; color:#004aad; border:none; border-radius:12px; font-weight:700; font-size:18px; cursor:pointer; transition:0.3s; margin-top:5px; }
.form-wrapper button:hover { background:#fff; transform:translateY(-2px); box-shadow:0 10px 20px rgba(0,0,0,0.2); }

.message { padding:14px; border-radius:10px; font-size:14px; margin-bottom:20px; font-weight:600; display:block; }
.message.success { background:rgba(40,167,69,0.2); color:#4ade80; border:1px solid #4ade80; }
.message.error { background:rgba(220,53,69,0.2); color:#f87171; border:1px solid #f87171; }

.switch-link { margin-top:20px; font-size:15px; }
.switch-link a { color:#ffcc00; font-weight:700; cursor:pointer; text-decoration:none; margin-left:5px; }

.hidden { display:none; }
#reg-fields { display:flex; flex-direction:column; gap:14px; }

@media(max-width:1000px){.blue-auth-container{width:100%;}.blue-auth-container::before{display:none;}}
</style>
</head>
<body>

<div class="main-container">
<div class="slider-wrapper">
<?php $first=true; while($s=mysqli_fetch_assoc($slider)){ ?>
<img src="uploads/slider/<?= $s['image']; ?>" class="<?= $first?'active':'' ?>">
<?php $first=false; } ?>
<div class="dots-nav"></div>
</div>

<div class="blue-auth-container">
<div class="auth-content">
<div class="logo-box"><img src="image/logoone.png" alt="Logo"></div>

<div class="welcome-text">
<h1 id="main-title"><?= ($action==='login')?'Welcome Back':'Join the System' ?></h1>
<p id="sub-title"><?= ($action==='login')?'Sign in to manage lab schedules.':'Enter your details to create an account.' ?></p>
</div>

<?php if($message!=""){ echo "<div class='message $message_type'>$message</div>"; } ?>

<div class="form-wrapper">
<form method="POST">

<div id="reg-fields" class="<?= ($action==='login')?'hidden':'' ?>">
<input type="text" name="full_name" placeholder="Full Name" required>
<input type="text" name="phone" placeholder="Phone Number" required>
</div>

<input type="email" name="email" placeholder="Email Address" required>
<input type="password" name="password" placeholder="Password" required>

<select name="role_id" required>
<option value="" disabled selected>Choose Access Level</option>
<?php
mysqli_data_seek($roles_query,0);
while($role=mysqli_fetch_assoc($roles_query)){
if($role['role_name']==='Admin') continue;
?>
<option value="<?= $role['role_id'] ?>"><?= $role['role_name'] ?></option>
<?php } ?>
</select>

<input type="hidden" name="action" id="formAction" value="<?= $action ?>">
<button type="submit" name="submit" id="submitBtn"><?= ($action==='login')?'SIGN IN':'REGISTER NOW' ?></button>
</form>
</div>

<div class="switch-link">
<span id="switchText"><?= ($action==='login')?'New to the portal?':'Already registered?' ?></span>
<a id="toggleBtn"><?= ($action==='login')?'Register Here':'Login Here' ?></a>
</div>
</div>
</div>
</div>

<script>
// SLIDER
let slides=document.querySelectorAll('.slider-wrapper img');
let dotsNav=document.querySelector('.dots-nav');
let currentIndex=0;
slides.forEach((_,i)=>{
let dot=document.createElement('span');
dot.classList.add('dot');
if(i===0)dot.classList.add('active');
dot.onclick=()=>{currentIndex=i;updateSlider();}
dotsNav.appendChild(dot);
});
function updateSlider(){
slides.forEach(img=>img.classList.remove('active'));
document.querySelectorAll('.dot').forEach(d=>d.classList.remove('active'));
slides[currentIndex].classList.add('active');
document.querySelectorAll('.dot')[currentIndex].classList.add('active');
}
setInterval(()=>{currentIndex=(currentIndex+1)%slides.length;updateSlider();},5000);

// TOGGLE
const toggleBtn=document.getElementById('toggleBtn');
const formAction=document.getElementById('formAction');
toggleBtn.onclick=()=>{
const reg=document.getElementById('reg-fields');
const submitBtn=document.getElementById('submitBtn');
const mainTitle=document.getElementById('main-title');
const subTitle=document.getElementById('sub-title');
const switchText=document.getElementById('switchText');
if(formAction.value==='login'){
formAction.value='register';
submitBtn.innerText='REGISTER NOW';
reg.classList.remove('hidden');
mainTitle.innerText='Join the System';
subTitle.innerText='Enter your details to create an account.';
switchText.innerText='Already registered?';
toggleBtn.innerText='Login Here';
}else{
formAction.value='login';
submitBtn.innerText='SIGN IN';
reg.classList.add('hidden');
mainTitle.innerText='Welcome Back';
subTitle.innerText='Sign in to manage lab schedules.';
switchText.innerText='New to the portal?';
toggleBtn.innerText='Register Here';
}
};
</script>
</body>
</html>
