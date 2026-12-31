<?php
session_start();
require_once '../config/db.php';
require_once '../PHPMailer/src/Exception.php';
require_once '../PHPMailer/src/PHPMailer.php';
require_once '../PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = $success = "";
$step = 1;

if (isset($_POST['send_otp'])) {
    $email = trim($_POST['email']);
    $_SESSION['reset_email'] = $email;

    $otp = rand(100000, 999999);
    $expiry = date("Y-m-d H:i:s", strtotime('+5 minutes'));

    $stmt = $conn->prepare("UPDATE users SET otp = ?, otp_expiry = ? WHERE email = ?");
    $stmt->bind_param("sss", $otp, $expiry, $email);
    if ($stmt->execute()) {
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
            $mail->Subject = 'Password Reset OTP';
            $mail->Body = "Your OTP is <b>$otp</b>. It expires in 5 minutes.";

            $mail->send();
            $success = "OTP sent to your email.";
            $step = 2;
        } catch (Exception $e) {
            $error = "Mailer error: " . $mail->ErrorInfo;
        }
    } else {
        $error = "User not found.";
    }
}

if (isset($_POST['verify_otp'])) {
    $email = $_SESSION['reset_email'] ?? '';
    $enteredOtp = trim($_POST['otp']);

    $stmt = $conn->prepare("SELECT otp, otp_expiry FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($otpFromDb, $otpExpiry);
    $stmt->fetch();
    $stmt->close();

    if ($otpFromDb && $enteredOtp == $otpFromDb) {
        if (strtotime($otpExpiry) > time()) {
            $success = "OTP verified! Enter new password.";
            $_SESSION['otp_verified'] = true;
            $step = 3;
        } else {
            $error = "OTP expired. Try again.";
            $step = 1;
        }
    } else {
        $error = "Invalid OTP.";
        $step = 2;
    }
}

if (isset($_POST['reset_password'])) {
    $email = $_SESSION['reset_email'] ?? '';
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];

    if ($newPassword !== $confirmPassword) {
        $error = "Passwords do not match.";
        $step = 3;
    } 
    
    /*
    elseif (strlen($newPassword) < 6) {
        $error = "Password must be at least 6 characters.";
        $step = 3;
    } */
    
    else {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ?, otp = NULL, otp_expiry = NULL WHERE email = ?");
        $stmt->bind_param("ss", $hashedPassword, $email);
        if ($stmt->execute()) {
            session_destroy();
            header("Location: login.php");
            exit;
        } else {
            $error = "Failed to update password.";
            $step = 3;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8">
    <title>Forgot Password | Grocify</title>
    <link rel="stylesheet" href="forgot_password.css">
</head>
<body>
<div class="reset-container">
    <h2>Forgot Password</h2>

    <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="message success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST">
        <?php if ($step === 1): ?>
            <input type="email" name="email" placeholder="Enter your email" required>
            <button type="submit" name="send_otp">Send OTP</button>

        <?php elseif ($step === 2): ?>
            <input type="text" name="otp" placeholder="Enter OTP" required>
            <button type="submit" name="verify_otp">Verify OTP</button>

        <?php elseif ($step === 3): ?>
            <input type="password" name="new_password" placeholder="New Password" required>
            <input type="password" name="confirm_password" placeholder="Confirm Password" required>
            <button type="submit" name="reset_password">Reset Password</button>
        <?php endif; ?>
    </form>
</div>
</body>
</html>
