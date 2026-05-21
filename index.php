<?php
session_start();
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('admin/dashboard.php');
    } else {
        redirect('voter/dashboard.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo getSetting('site_name') ?: 'Ejura College of Agricuture Voting System'; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container" style="min-height: 100vh; display: flex; align-items: center; justify-content: center;">
    <div class="auth-card card" style="text-align: center; max-width: 500px;">
        <div class="card-header">
            <h2>Ejura College of Agriculture Voting System</h2>
            <p>Secure online voting platform for college elections</p>
        </div>
        <div class="card-body" style="padding-top: 20px;">
            <div style="margin-bottom: 24px;">
                <div style="font-size: 4rem; margin-bottom: 10px;">&#x1F5F3;</div>
                <p style="color: var(--gray-500); line-height: 1.7;">
                    Welcome to the college voting platform. Cast your votes securely
                    and participate in shaping your student leadership.
                </p>
            </div>
            <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
                <a href="auth/login.php" class="btn btn-primary">Login</a>
                <a href="auth/register.php" class="btn btn-success">Register</a>
            </div>
        </div>
    </div>
</div>
<script src="assets/js/script.js"></script>
</body>
</html>
