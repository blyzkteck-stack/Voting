<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    $_SESSION['error'] = 'Access denied.';
    redirect('../auth/login.php');
}

$db = getDB();

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($action === 'approve' && $id) {
    $stmt = $db->prepare("UPDATE users SET status = 'approved' WHERE id = ? AND role = 'voter'");
    $stmt->execute([$id]);
    $_SESSION['success'] = 'Voter approved successfully.';
    redirect('voters.php');
}

if ($action === 'block' && $id) {
    $stmt = $db->prepare("UPDATE users SET status = 'blocked' WHERE id = ? AND role = 'voter'");
    $stmt->execute([$id]);
    $_SESSION['success'] = 'Voter blocked successfully.';
    redirect('voters.php');
}

if ($action === 'delete' && $id) {
    $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND role = 'voter'");
    $stmt->execute([$id]);
    $_SESSION['success'] = 'Voter deleted successfully.';
    redirect('voters.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    if ($file['error'] === UPLOAD_ERR_OK && pathinfo($file['name'], PATHINFO_EXTENSION) === 'csv') {
        $handle = fopen($file['tmp_name'], 'r');
        $headers = fgetcsv($handle);
        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) >= 5) {
                $student_id = trim($row[0]);
                $email = trim($row[1]);
                $full_name = trim($row[2]);
                $course = trim($row[3] ?? '');
                $year_level = trim($row[4] ?? '');
                $password = password_hash(trim($row[5] ?? 'password123'), PASSWORD_DEFAULT);

                $check = $db->prepare("SELECT id FROM users WHERE email = ? OR student_id = ?");
                $check->execute([$email, $student_id]);
                if (!$check->fetch()) {
                    $stmt = $db->prepare("INSERT INTO users (student_id, email, password, full_name, course, year_level, role, status) VALUES (?, ?, ?, ?, ?, ?, 'voter', 'approved')");
                    $stmt->execute([$student_id, $email, $password, $full_name, $course, $year_level]);
                    $imported++;
                } else {
                    $skipped++;
                }
            }
        }
        fclose($handle);
        $_SESSION['success'] = "CSV import complete. Imported: $imported, Skipped (duplicates): $skipped.";
    } else {
        $_SESSION['error'] = 'Please upload a valid CSV file.';
    }
    redirect('voters.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_manual'])) {
    $student_id = sanitize($_POST['student_id']);
    $email = sanitize($_POST['email']);
    $full_name = sanitize($_POST['full_name']);
    $course = sanitize($_POST['course']);
    $year_level = sanitize($_POST['year_level']);
    $password = password_hash('password123', PASSWORD_DEFAULT);

    if (empty($student_id) || empty($email) || empty($full_name)) {
        $_SESSION['error'] = 'Student ID, email, and full name are required.';
    } else {
        $check = $db->prepare("SELECT id FROM users WHERE email = ? OR student_id = ?");
        $check->execute([$email, $student_id]);
        if ($check->fetch()) {
            $_SESSION['error'] = 'A user with this email or student ID already exists.';
        } else {
            $stmt = $db->prepare("INSERT INTO users (student_id, email, password, full_name, course, year_level, role, status) VALUES (?, ?, ?, ?, ?, ?, 'voter', 'approved')");
            $stmt->execute([$student_id, $email, $password, $full_name, $course, $year_level]);
            $_SESSION['success'] = "Voter added successfully. Default password: password123";
        }
    }
    redirect('voters.php');
}

$status_filter = $_GET['status'] ?? 'all';
$query = "SELECT * FROM users WHERE role = 'voter'";
$params = [];
if ($status_filter !== 'all') {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}
$query .= " ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$voters = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>Manage Voters</h2>
        <div>
            <a href="?action=add" class="btn btn-sm btn-success">+ Add Manually</a>
            <a href="?action=import" class="btn btn-sm btn-primary">Import CSV</a>
        </div>
    </div>

    <?php if ($action === 'import'): ?>
    <div style="max-width: 500px; margin-bottom: 30px; padding: 20px; background: var(--gray-50); border-radius: var(--radius); border: 1px dashed var(--gray-300);">
        <h3 style="margin-bottom: 12px;">Import Voters from CSV</h3>
        <p style="font-size: 0.85rem; color: var(--gray-500); margin-bottom: 12px;">
            CSV format: <strong>student_id, email, full_name, course, year_level, password</strong><br>
            Password column is optional (default: password123).
        </p>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <input type="file" id="csv_file" name="csv_file" class="form-control" accept=".csv" required>
            </div>
            <button type="submit" class="btn btn-primary">Import CSV</button>
            <a href="voters.php" class="btn btn-sm" style="margin-left: 8px;">Cancel</a>
        </form>
    </div>
    <?php endif; ?>

    <?php if ($action === 'add'): ?>
    <form method="POST" action="" style="max-width: 500px; margin-bottom: 30px; padding: 20px; background: var(--gray-50); border-radius: var(--radius); border: 1px dashed var(--gray-300);">
        <h3 style="margin-bottom: 12px;">Add Voter Manually</h3>
        <div class="form-group">
            <label for="student_id">Student ID</label>
            <input type="text" id="student_id" name="student_id" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control" required>
        </div>
        <div class="form-group">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" class="form-control" required>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="course">Course</label>
                <input type="text" id="course" name="course" class="form-control">
            </div>
            <div class="form-group">
                <label for="year_level">Year Level</label>
                <select id="year_level" name="year_level" class="form-control">
                    <option value="">Select</option>
                    <option value="1st Year">1st Year</option>
                    <option value="2nd Year">2nd Year</option>
                    <option value="3rd Year">3rd Year</option>
                    <option value="4th Year">4th Year</option>
                </select>
            </div>
        </div>
        <p style="font-size: 0.8rem; color: var(--gray-500); margin-bottom: 12px;">Default password: <strong>password123</strong></p>
        <button type="submit" name="add_manual" value="1" class="btn btn-success">Add Voter</button>
        <a href="voters.php" class="btn btn-sm" style="margin-left: 8px;">Cancel</a>
    </form>
    <?php endif; ?>

    <div style="margin-bottom: 16px; display: flex; gap: 8px; flex-wrap: wrap;">
        <a href="?status=all" class="btn btn-sm <?php echo $status_filter === 'all' ? 'btn-primary' : ''; ?>">All (<?php echo count($voters); ?>)</a>
        <a href="?status=approved" class="btn btn-sm <?php echo $status_filter === 'approved' ? 'btn-primary' : ''; ?>">Approved</a>
        <a href="?status=pending" class="btn btn-sm <?php echo $status_filter === 'pending' ? 'btn-primary' : ''; ?>">Pending</a>
        <a href="?status=blocked" class="btn btn-sm <?php echo $status_filter === 'blocked' ? 'btn-primary' : ''; ?>">Blocked</a>
    </div>

    <?php if (count($voters) > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Student ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Course</th>
                <th>Year</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($voters as $v): ?>
            <tr>
                <td><?php echo $v['student_id']; ?></td>
                <td><?php echo $v['full_name']; ?></td>
                <td><?php echo $v['email']; ?></td>
                <td><?php echo $v['course'] ?: '-'; ?></td>
                <td><?php echo $v['year_level'] ?: '-'; ?></td>
                <td><span class="badge badge-<?php echo $v['status']; ?>"><?php echo $v['status']; ?></span></td>
                <td>
                    <?php if ($v['status'] === 'pending'): ?>
                        <a href="?action=approve&id=<?php echo $v['id']; ?>" class="btn btn-sm btn-success">Approve</a>
                    <?php endif; ?>
                    <?php if ($v['status'] === 'approved'): ?>
                        <a href="?action=block&id=<?php echo $v['id']; ?>" class="btn btn-sm btn-warning">Block</a>
                    <?php endif; ?>
                    <?php if ($v['status'] === 'blocked'): ?>
                        <a href="?action=approve&id=<?php echo $v['id']; ?>" class="btn btn-sm btn-success">Unblock</a>
                    <?php endif; ?>
                    <a href="?action=delete&id=<?php echo $v['id']; ?>" class="btn btn-sm btn-danger btn-delete">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
        <div class="icon">&#x1F465;</div>
        <h3>No Voters Found</h3>
        <p>Add voters manually or import via CSV.</p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
