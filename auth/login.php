<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? '../admin/dashboard.php' : '../voter/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = sanitize($_POST['login']);
    $password = $_POST['password'];
    $role = sanitize($_POST['role']);

    if (empty($login) || empty($password) || empty($role)) {
        $error = 'Please fill in all fields.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE (email = ? OR student_id = ?) AND role = ? LIMIT 1");
        $stmt->execute([$login, $login, $role]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'blocked') {
                $error = 'Your account has been blocked. Contact the administrator.';
            } elseif ($user['status'] === 'pending') {
                $error = 'Your account is pending approval. Please wait for admin verification.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['student_id'] = $user['student_id'];

                redirect($user['role'] === 'admin' ? '../admin/dashboard.php' : '../voter/dashboard.php');
            }
        } else {
            $error = 'Invalid credentials. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Ejura College of Agricuture Voting System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="container" style="min-height: 100vh; display: flex; align-items: center; justify-content: center;">
    <div class="auth-card card">
        <div class="card-header">
            <h2>Login</h2>
            <p>Sign in with your email or student ID</p>
        </div>
        <div class="card-body">
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="login">Email or Student ID</label>
                    <input type="text" id="login" name="login" class="form-control" placeholder="Enter email or student ID" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="Enter password" required>
                </div>
                <div class="form-group role-selector">
                    <label>I am a</label>
                    <div class="role-options">
                        <label class="role-option">
                            <input type="radio" name="role" value="voter" checked>
                            <span class="role-label">Student</span>
                        </label>
                        <label class="role-option">
                            <input type="radio" name="role" value="admin">
                            <span class="role-label">Admin</span>
                        </label>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Sign In</button>
            </form>
            <div class="auth-link">
                <a href="forgot_password.php">Forgot Password?</a>
            </div>
            <div class="auth-link">
                Don't have an account? <a href="register.php">Register here</a>
            </div>
            <div class="auth-link">
                <a href="../index.php">&larr; Back to Home</a>
            </div>
        </div>
    </div>
</div>
<script src="../assets/js/script.js"></script>
</body>
</html>
