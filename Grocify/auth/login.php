<?php
error_reporting(E_ALL);        
ini_set('display_errors', 1);  
session_start();
require_once '../config/db.php';

$error = "";

if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, name, password, is_verified FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($id, $name, $hashed_pass, $verified);

    if ($stmt->fetch()) {
        if (!$verified) {
            $error = "⚠️ Please verify your email first.";
        } 
        elseif (password_verify($password, $hashed_pass)) {
            $_SESSION['user_id'] = $id;
            $_SESSION['name'] = $name; // <-- Add this!

            echo '<div class="success-message">✅ Login successful! Redirecting to dashboard...</div>';
            echo '<script>setTimeout(() => { window.location.href = "../dashboard/index.php"; }, 2000);</script>';
            exit();
        } 
        else {
            $error = "❌ Wrong password!";
        }
    } 
    else {
        $error = "❌ No user found with that email.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8">
    <title>Login | Grocify</title>
    <link rel="stylesheet" href="style.css"> <!-- ✅ Use your local auth/style.css -->
</head>
<body>
    <div class="auth-box">
        <h2>Login to <span style="color:#4c4cff;">Grocify</span></h2>

        <?php if ($error): ?>
            <div class="error-message"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button name="login" type="submit">Login</button>
        </form>

        <div class="link">
            New user? <a href="register.php">Register here</a><br>
            <a href="forgot_password.php">Forgot password?</a>
        </div>
    </div>
</body>
</html>
