<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['reset_email']) || !$_SESSION['otp_verified']) {
    header("Location: forgot-password.php");
    exit;
}

$error = $success = "";

if (isset($_POST['reset_password'])) {
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    $email = $_SESSION['reset_email'];

    if ($newPassword !== $confirmPassword) {
        $error = "Passwords do not match.";
    } 
    else {
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE users SET password = ?, otp = NULL, otp_expiry = NULL WHERE email = ?");
        $stmt->bind_param("ss", $hashed, $email);
        if ($stmt->execute()) {
            $success = "Password reset successful!";
            session_destroy(); // logout session
            header("Refresh: 2; URL=login.php");
            exit;
        } else {
            $error = "Failed to reset password. Try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta charset="UTF-8">
    <title>Reset Password - Grocify</title>
    <link rel="stylesheet" href="forgot_password.css">
</head>
<body>

<div class="reset-container">
    <h2>Set New Password</h2>

    <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="message success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="password" name="new_password" placeholder="New password" required>
        <input type="password" name="confirm_password" placeholder="Confirm password" required>
        <button type="submit" name="reset_password">Reset Password</button>
    </form>
</div>

</body>
</html>
