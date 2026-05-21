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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $status = sanitize($_POST['status']);

    if (empty($title) || empty($start_date) || empty($end_date)) {
        $_SESSION['error'] = 'Title, start date, and end date are required.';
    } else {
        if ($id) {
            $stmt = $db->prepare("UPDATE elections SET title=?, description=?, start_date=?, end_date=?, status=? WHERE id=?");
            $stmt->execute([$title, $description, $start_date, $end_date, $status, $id]);
            $_SESSION['success'] = 'Election updated successfully.';
        } else {
            $stmt = $db->prepare("INSERT INTO elections (title, description, start_date, end_date, status, created_by) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $description, $start_date, $end_date, $status, $_SESSION['user_id']]);
            $_SESSION['success'] = 'Election created successfully.';
        }
        redirect('elections.php');
    }
}

if ($action === 'delete' && $id) {
    $stmt = $db->prepare("DELETE FROM elections WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['success'] = 'Election deleted successfully.';
    redirect('elections.php');
}

include __DIR__ . '/../includes/header.php';
?>

<?php if ($action === 'add' || ($action === 'edit' && $id)): ?>
    <?php
    $election = null;
    if ($action === 'edit' && $id) {
        $stmt = $db->prepare("SELECT * FROM elections WHERE id = ?");
        $stmt->execute([$id]);
        $election = $stmt->fetch();
        if (!$election) {
            $_SESSION['error'] = 'Election not found.';
            redirect('elections.php');
        }
    }
    $title = $election['title'] ?? '';
    $description = $election['description'] ?? '';
    $start_date = isset($election['start_date']) ? date('Y-m-d\TH:i', strtotime($election['start_date'])) : '';
    $end_date = isset($election['end_date']) ? date('Y-m-d\TH:i', strtotime($election['end_date'])) : '';
    $status = $election['status'] ?? 'upcoming';
    ?>
    <div class="card" style="max-width: 700px;">
        <div class="card-header">
            <h2><?php echo $id ? 'Edit Election' : 'Create Election'; ?></h2>
            <a href="elections.php" class="btn btn-sm btn-primary">&larr; Back</a>
        </div>
        <form method="POST" action="">
            <div class="form-group">
                <label for="title">Election Title</label>
                <input type="text" id="title" name="title" class="form-control" value="<?php echo $title; ?>" required>
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control"><?php echo $description; ?></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="start_date">Start Date & Time</label>
                    <input type="datetime-local" id="start_date" name="start_date" class="form-control" value="<?php echo $start_date; ?>" required>
                </div>
                <div class="form-group">
                    <label for="end_date">End Date & Time</label>
                    <input type="datetime-local" id="end_date" name="end_date" class="form-control" value="<?php echo $end_date; ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="upcoming" <?php echo $status === 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                    <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="closed" <?php echo $status === 'closed' ? 'selected' : ''; ?>>Closed</option>
                </select>
            </div>
            <button type="submit" class="btn btn-success"><?php echo $id ? 'Update Election' : 'Create Election'; ?></button>
        </form>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-header">
            <h2>Manage Elections</h2>
            <a href="?action=add" class="btn btn-success btn-sm">+ New Election</a>
        </div>
        <?php
        $elections = $db->query("SELECT e.*, (SELECT COUNT(*) FROM positions WHERE election_id = e.id) as position_count, (SELECT COUNT(*) FROM votes WHERE election_id = e.id) as vote_count FROM elections e ORDER BY created_at DESC")->fetchAll();
        ?>
        <?php if (count($elections) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Positions</th>
                    <th>Votes Cast</th>
                    <th>Status</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($elections as $e): ?>
                <tr>
                    <td><strong><?php echo $e['title']; ?></strong></td>
                    <td><?php echo $e['position_count']; ?></td>
                    <td><?php echo $e['vote_count']; ?></td>
                    <td><span class="badge badge-<?php echo $e['status']; ?>"><?php echo $e['status']; ?></span></td>
                    <td><?php echo date('M j, g:i A', strtotime($e['start_date'])); ?></td>
                    <td><?php echo date('M j, g:i A', strtotime($e['end_date'])); ?></td>
                    <td>
                        <a href="?action=edit&id=<?php echo $e['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                        <a href="positions.php?election_id=<?php echo $e['id']; ?>" class="btn btn-sm btn-warning">Positions</a>
                        <a href="?action=delete&id=<?php echo $e['id']; ?>" class="btn btn-sm btn-danger btn-delete">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <div class="icon">&#x1F4CA;</div>
            <h3>No Elections Yet</h3>
            <p>Create your first election to get started.</p>
            <a href="?action=add" class="btn btn-success" style="margin-top: 16px;">+ Create Election</a>
        </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
