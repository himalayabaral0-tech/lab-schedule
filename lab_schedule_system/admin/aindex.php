<?php
session_start();
require_once "../db.php";

$message = "";

// Handle login
if(isset($_POST['login'])){
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    // Get Admin role_id
    $role_query = mysqli_query($conn, "SELECT role_id FROM role WHERE role_name='Admin' LIMIT 1");
    $admin_role = mysqli_fetch_assoc($role_query);
    $admin_role_id = $admin_role['role_id'];

    // Check admin user
    $query = mysqli_query($conn, "SELECT * FROM user WHERE email='$email' AND role_id=$admin_role_id AND status=1");
    if(mysqli_num_rows($query) > 0){
        $user = mysqli_fetch_assoc($query);

        // Check password: hashed or plain-text
        if(password_verify($password, $user['password']) || $user['password'] === $password){
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role_id'] = $user['role_id'];

            header("Location: dashboard.php");
            exit;
        } else {
            $message = "Incorrect password!";
        }
    } else {
        $message = "Admin account not found!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Login</title>
    <style>
        body { font-family: Arial,sans-serif; background: #f4f4f4; display:flex; justify-content:center; align-items:center; height:100vh; }
        .login-box { background:white; padding:30px; border-radius:10px; box-shadow:0 0 15px rgba(0,0,0,0.2); width:320px; text-align:center; }
        h2 { margin-bottom:20px; color:#007bff; }
        input[type=email], input[type=password] { width:100%; padding:10px; margin:10px 0; border-radius:5px; border:1px solid #ccc; }
        button { width:100%; padding:10px; background:#007bff; color:white; border:none; border-radius:5px; cursor:pointer; }
        button:hover { background:#0056b3; }
        .message { color:red; margin-bottom:10px; }
        .link-btn { margin-top:15px; display:inline-block; padding:8px 15px; background:#17a2b8; color:white; text-decoration:none; border-radius:5px; }
        .link-btn:hover { background:#117a8b; }
    </style>
</head>
<body>
<div class="login-box">
    <h2>Admin Login</h2>
    <?php if($message!=""){ echo "<div class='message'>".htmlspecialchars($message)."</div>"; } ?>
    <form method="POST">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="login">Login</button>
    </form>

    <a href="../index.php" class="link-btn">Go to Main Site</a>
</div>
</body>
</html>
