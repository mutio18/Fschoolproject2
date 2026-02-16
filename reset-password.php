<?php
require_once 'config.php';

$success = '';
$error = '';

// Handle password reset request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    $email = trim($_POST['email']);
    
    $stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if ($user) {
        // Generate reset token (in real app, store this in database)
        $reset_token = bin2hex(random_bytes(32));
        $reset_link = "http://localhost/Fschoolproject2/reset-password.php?token=" . $reset_token;
        
        // In real app, you would:
        // 1. Store $reset_token in database with expiry
        // 2. Send email with reset link
        // 3. For now, we'll just show the link
        
        $success = "Password reset link: <a href='$reset_link'>Click here to reset password</a><br><small>(In production, this would be sent via email)</small>";
    } else {
        $error = "No account found with that email address.";
    }
}

// Handle actual password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($new_password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        // In real app, you would:
        // 1. Verify the reset token from database
        // 2. Update the password
        // 3. For now, we'll simulate success
        
        $success = "Password has been reset successfully! <a href='login.php'>Login with your new password</a>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - FreelanceHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="form-container" style="margin-top: 100px;">
        <h2 class="text-center">Reset Your Password</h2>
        
        <?php if ($success): ?>
            <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 5px; margin-bottom: 1rem;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 5px; margin-bottom: 1rem;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if (!isset($_GET['token'])): ?>
        <!-- Request Reset Form -->
        <form method="POST">
            <input type="hidden" name="request_reset" value="1">
            <div class="form-group">
                <label for="email">Enter your email address</label>
                <input type="email" id="email" name="email" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Send Reset Link</button>
        </form>
        <p class="text-center mt-1">
            Remember your password? <a href="login.php">Login here</a>
        </p>
        <?php else: ?>
        <!-- Reset Password Form -->
        <form method="POST">
            <input type="hidden" name="reset_password" value="1">
            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Reset Password</button>
        </form>
        <?php endif; ?>
    </div>
</body>
</html>