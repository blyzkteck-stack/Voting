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
    $stmt = $db->prepare("SELECT pr.*, u.full_name, u.student_id FROM password_resets pr JOIN users u ON pr.user_id = u.id WHERE pr.id = ? AND pr.status = 'pending' LIMIT 1");
    $stmt->execute([$id]);
    $reset = $stmt->fetch();

    if ($reset) {
        $stmt = $db->prepare("UPDATE password_resets SET status = 'approved', admin_id = ?, approved_at = NOW() WHERE id = ?");
        $stmt->execute([$_SESSION['user_id'], $id]);
        $_SESSION['success'] = "Reset request approved for {$reset['full_name']} ({$reset['student_id']}). The voter can now reset their password by visiting the Forgot Password page.";
    } else {
        $_SESSION['error'] = 'Reset request not found or already processed.';
    }
    redirect('password_resets.php');
}

if ($action === 'reject' && $id) {
    $stmt = $db->prepare("UPDATE password_resets SET status = 'rejected', admin_id = ?, admin_notes = ? WHERE id = ? AND status = 'pending'");
    $notes = sanitize($_GET['notes'] ?? '');
    $stmt->execute([$_SESSION['user_id'], $notes, $id]);
    $_SESSION['success'] = 'Reset request rejected.';
    redirect('password_resets.php');
}

$stmt = $db->query("SELECT pr.*, u.full_name, u.student_id, u.email FROM password_resets pr JOIN users u ON pr.user_id = u.id ORDER BY FIELD(pr.status, 'pending', 'approved', 'completed', 'rejected'), pr.created_at DESC");
$requests = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>Password Reset Requests</h2>
    </div>

    <?php if (count($requests) > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Student</th>
                <th>Email</th>
                <th>Requested</th>
                <th>Expires</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($requests as $r): ?>
            <tr>
                <td><?php echo $r['full_name']; ?> (<?php echo $r['student_id']; ?>)</td>
                <td><?php echo $r['email']; ?></td>
                <td><?php echo date('M j, Y g:i A', strtotime($r['created_at'])); ?></td>
                <td><?php echo date('M j, Y g:i A', strtotime($r['expires_at'])); ?></td>
                <td><span class="badge badge-<?php echo $r['status'] === 'approved' || $r['status'] === 'completed' ? 'approved' : ($r['status'] === 'pending' ? 'pending' : 'blocked'); ?>"><?php echo $r['status']; ?></span></td>
                <td>
                    <?php if ($r['status'] === 'pending'): ?>
                        <a href="?action=approve&id=<?php echo $r['id']; ?>" class="btn btn-sm btn-success">Approve</a>
                        <a href="?action=reject&id=<?php echo $r['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Reject this request?')">Reject</a>
                    <?php elseif ($r['status'] === 'approved'): ?>
                        <span style="font-size: 0.8rem; color: var(--gray-500);">Approved</span>
                    <?php elseif ($r['status'] === 'completed'): ?>
                        <span style="font-size: 0.8rem; color: var(--gray-500);">Completed</span>
                    <?php else: ?>
                        <span style="font-size: 0.8rem; color: var(--gray-500);">Rejected</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
        <div class="icon">&#x1F512;</div>
        <h3>No Reset Requests</h3>
        <p>There are no password reset requests yet.</p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
