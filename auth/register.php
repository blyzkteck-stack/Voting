<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? '../admin/dashboard.php' : '../voter/dashboard.php');
}

$allow_registration = getSetting('allow_registration');
if ($allow_registration !== '1') {
    $_SESSION['error'] = 'Registration is currently disabled. Contact the administrator.';
    redirect('login.php');
}

$auto_approve = getSetting('auto_approve') === '1';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = sanitize($_POST['student_id']);
    $email = sanitize($_POST['email']);
    $full_name = sanitize($_POST['full_name']);
    $course = sanitize($_POST['course']);
    $year_level = sanitize($_POST['year_level']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($student_id) || empty($email) || empty($full_name) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $db = getDB();

        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? OR student_id = ?");
        $stmt->execute([$email, $student_id]);
        if ($stmt->fetch()) {
            $error = 'A user with this email or student ID already exists.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $status = $auto_approve ? 'approved' : 'pending';

            $stmt = $db->prepare("INSERT INTO users (student_id, email, password, full_name, course, year_level, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$student_id, $email, $hashed, $full_name, $course, $year_level, $status])) {
                if ($auto_approve) {
                    $_SESSION['success'] = 'Registration successful! You can now login.';
                    redirect('login.php');
                } else {
                    $success = 'Registration successful! Your account is pending approval. You will be able to login once approved.';
                }
            } else {
                $error = 'Registration failed. Please try again.';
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
    <title>Register - Ejura College of Agricuture Voting System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="container" style="min-height: 100vh; display: flex; align-items: center; justify-content: center;">
    <div class="auth-card card" style="max-width: 550px;">
        <div class="card-header">
            <h2>Create Account</h2>
            <p>Register as a voter</p>
        </div>
        <div class="card-body">
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="student_id">Student ID *</label>
                        <input type="text" id="student_id" name="student_id" class="form-control" placeholder="e.g. 2024-0001" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="you@college.edu" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" placeholder="Enter your full name" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="course">Course</label>
                        <input type="text" id="course" name="course" class="form-control" placeholder="e.g. BSCS">
                    </div>
                    <div class="form-group">
                        <label for="year_level">Year Level</label>
                        <select id="year_level" name="year_level" class="form-control">
                            <option value="">Select year</option>
                            <option value="1st Year">1st Year</option>
                            <option value="2nd Year">2nd Year</option>
                            <option value="3rd Year">3rd Year</option>
                            <option value="4th Year">4th Year</option>
                            <option value="5th Year">5th Year</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password *</label>
                        <input type="password" id="password" name="password" class="form-control" placeholder="Min 6 characters" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password *</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-success btn-block">Register</button>
            </form>
            <div class="auth-link">
                Already have an account? <a href="login.php">Sign in</a>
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
