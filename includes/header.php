<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo getSetting('site_name') ?: 'Ejura College of Agricuture Voting System'; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php if (isLoggedIn()): ?>
<nav class="navbar">
    <div class="container nav-container">
        <a href="<?php echo isAdmin() ? '../admin/dashboard.php' : '../voter/dashboard.php'; ?>" class="nav-brand">
            <?php echo getSetting('site_name') ?: 'College Voting'; ?>
        </a>
        <button class="nav-toggle" onclick="toggleNav()">&#9776;</button>
        <div class="nav-links" id="navLinks">
            <?php if (isAdmin()): ?>
                <a href="../admin/dashboard.php">Dashboard</a>
                <a href="../admin/elections.php">Elections</a>
                <a href="../admin/candidates.php">Candidates</a>
                <a href="../admin/voters.php">Voters</a>
                <a href="../admin/results.php">Results</a>
                <a href="../admin/password_resets.php">Password Resets</a>
                <a href="../admin/settings.php">Settings</a>
            <?php else: ?>
                <a href="../voter/dashboard.php">Dashboard</a>
                <a href="../voter/history.php">My Votes</a>
            <?php endif; ?>
            <a href="../auth/logout.php" class="btn-logout">Logout (<?php echo $_SESSION['full_name']; ?>)</a>
        </div>
    </div>
</nav>
<?php endif; ?>
<div class="container main-content">
<?php
if (isset($_SESSION['success'])) {
    echo '<div class="alert alert-success">' . $_SESSION['success'] . '</div>';
    unset($_SESSION['success']);
}
if (isset($_SESSION['error'])) {
    echo '<div class="alert alert-error">' . $_SESSION['error'] . '</div>';
    unset($_SESSION['error']);
}
?>
