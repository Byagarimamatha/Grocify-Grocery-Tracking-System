<?php
error_reporting(E_ALL);        
ini_set('display_errors', 1);  
session_start();
require_once '../config/db.php'; 
require_once '../PHPMailer/src/Exception.php';
require_once '../PHPMailer/src/PHPMailer.php';
require_once '../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = "";
$success = "";

// STEP 1: Register
if (isset($_POST['register'])) {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $error = "User already exists with this email.";
    } else {
        $otp = rand(100000, 999999);
        $expiry = date("Y-m-d H:i:s", strtotime('+5 minutes'));

        $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, otp, otp_expiry) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $name, $email, $phone, $password, $otp, $expiry);
        if ($stmt->execute()) {
            $_SESSION['otp_email'] = $email;

            // Send OTP
            $mail = new PHPMailer(true);
            try {
                $smtpUser = getenv('SMTP_USER') ?: '';
                $smtpPass = getenv('SMTP_PASS') ?: '';
                $smtpFrom = getenv('SMTP_FROM') ?: $smtpUser;
                $mail->isSMTP();
                $mail->Host = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = $smtpUser;
                $mail->Password = $smtpPass;
                $mail->SMTPSecure = 'tls';
                $mail->Port = (int)(getenv('SMTP_PORT') ?: 587);

                $mail->setFrom($smtpFrom ?: 'noreply@grocify.app', 'Grocify');
                $mail->addAddress($email);

                $mail->isHTML(true);
                $mail->Subject = 'OTP Verification';
                $mail->Body    = "Your OTP is <b>$otp</b>. Valid for 5 minutes.";

                $mail->send();
                $success = "OTP sent to your email. Please verify below.";
            } catch (Exception $e) {
                $error = "OTP Mail Error: {$mail->ErrorInfo}";
            }
        } else {
            $error = "Registration failed!";
        }
    }
}

// STEP 2: Verify OTP
if (isset($_POST['verify_otp'])) {
    $email = $_SESSION['otp_email'];
    $user_otp = $_POST['otp'];

    $stmt = $conn->prepare("SELECT otp, otp_expiry FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($db_otp, $db_expiry);
    $stmt->fetch();
    $stmt->close();

    if ($user_otp === $db_otp && strtotime($db_expiry) > time()) {
        $conn->query("UPDATE users SET is_verified = 1, otp = NULL, otp_expiry = NULL WHERE email = '$email'");
        $success = "Account verified! Redirecting to login...";
        unset($_SESSION['otp_email']);
        echo '<script>setTimeout(() => { window.location.href = "login.php"; }, 2000);</script>';
    } else {
        $error = "Invalid or expired OTP!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8">
    <title>Register | Grocify</title>
    <link rel="stylesheet" href="style.css"> <!-- ✅ CSS file in /auth folder -->
</head>
<body>
    <div class="auth-box">
        <h2>Register at <span style="color:#4c4cff;">Grocify</span></h2>

        <?php if ($error): ?>
            <div class="error-message"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($success && !isset($_SESSION['otp_email'])): ?>
            <div class="success-message"><?= $success ?></div>
        <?php endif; ?>

        <?php if (!isset($_SESSION['otp_email'])): ?>
        <form method="POST">
            <input name="name" placeholder="Full Name" required>
            <input name="email" placeholder="Email" type="email" required>
            <input name="phone" placeholder="Phone" required>
            <input name="password" placeholder="Password" type="password" required>
            <button name="register">Register & Get OTP</button>
        </form>
        <?php else: ?>
        <form method="POST">
            <input name="otp" placeholder="Enter OTP" required>
            <button name="verify_otp">Verify OTP</button>
        </form>
        <?php endif; ?>

        <div class="link">
            Already registered? <a href="login.php">Login here</a>
        </div>
    </div>
</body>
</html>
