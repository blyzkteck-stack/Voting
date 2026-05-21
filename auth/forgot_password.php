<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? '../admin/dashboard.php' : '../voter/dashboard.php');
}

$error = '';
$success = '';
$show_reset_form = false;
$reset_user_id = null;
$reset_token = null;
$status_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();

    if (isset($_POST['reset_password'])) {
        $user_id = $_POST['user_id'] ?? null;
        $token = $_POST['token'] ?? null;
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($new_password) || strlen($new_password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            $stmt = $db->prepare("SELECT * FROM password_resets WHERE user_id = ? AND token = ? AND status = 'approved' AND expires_at > NOW() LIMIT 1");
            $stmt->execute([$user_id, $token]);
            $reset = $stmt->fetch();

            if ($reset) {
                $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed, $user_id]);
                $db->prepare("UPDATE password_resets SET status = 'completed' WHERE id = ?")->execute([$reset['id']]);
                $success = 'Your password has been reset successfully. You can now login with your new password.';
            } else {
                $error = 'Invalid or expired reset request. Please try again.';
            }
        }
    } else {
        $login = sanitize($_POST['login']);

        if (empty($login)) {
            $error = 'Please enter your email or student ID.';
        } else {
            $stmt = $db->prepare("SELECT * FROM users WHERE (email = ? OR student_id = ?) AND role = 'voter' LIMIT 1");
            $stmt->execute([$login, $login]);
            $user = $stmt->fetch();

            if (!$user) {
                $error = 'No voter account found with that email or student ID.';
            } elseif ($user['status'] === 'blocked') {
                $error = 'Your account has been blocked. Contact the administrator.';
            } elseif ($user['status'] === 'pending') {
                $error = 'Your account is pending approval. You cannot reset your password until approved.';
            } else {
                $stmt = $db->prepare("SELECT * FROM password_resets WHERE user_id = ? AND status IN ('pending', 'approved') AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
                $stmt->execute([$user['id']]);
                $existing = $stmt->fetch();

                if ($existing && $existing['status'] === 'approved') {
                    $show_reset_form = true;
                    $reset_user_id = $user['id'];
                    $reset_token = $existing['token'];
                } elseif ($existing && $existing['status'] === 'pending') {
                    $status_msg = 'Your reset request is pending admin approval. Please check back later.';
                } else {
                    $token = bin2hex(random_bytes(32));
                    $stmt = $db->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))");
                    $stmt->execute([$user['id'], $token]);
                    $status_msg = 'Your password reset request has been submitted for admin approval. Please check back later.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo getSetting('site_name') ?: 'College Voting'; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="container" style="min-height: 100vh; display: flex; align-items: center; justify-content: center;">
    <div class="auth-card card">
        <div class="card-header">
            <h2>Forgot Password</h2>
            <p>Enter your email or student ID to check reset status</p>
        </div>
        <div class="card-body">
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <div class="auth-link">
                    <a href="login.php">Login Here</a>
                </div>
            <?php elseif ($show_reset_form): ?>
                <div class="alert alert-success" style="margin-bottom: 16px;">Your reset request has been approved. Set a new password below.</div>
                <form method="POST" action="">
                    <input type="hidden" name="user_id" value="<?php echo $reset_user_id; ?>">
                    <input type="hidden" name="token" value="<?php echo $reset_token; ?>">
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Enter new password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Confirm new password" required minlength="6">
                    </div>
                    <button type="submit" name="reset_password" value="1" class="btn btn-primary btn-block">Reset Password</button>
                </form>
                <div class="auth-link">
                    <a href="login.php">&larr; Back to Login</a>
                </div>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($status_msg): ?>
                    <div class="alert alert-success"><?php echo $status_msg; ?></div>
                <?php endif; ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="login">Email or Student ID</label>
                        <input type="text" id="login" name="login" class="form-control" placeholder="Enter email or student ID" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Check Status</button>
                </form>
                <div class="auth-link">
                    <a href="login.php">&larr; Back to Login</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="../assets/js/script.js"></script>
</body>
</html>
