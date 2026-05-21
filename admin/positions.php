<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    $_SESSION['error'] = 'Access denied.';
    redirect('../auth/login.php');
}

$db = getDB();
$election_id = $_GET['election_id'] ?? null;
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if (!$election_id) {
    $_SESSION['error'] = 'No election specified.';
    redirect('elections.php');
}

$stmt = $db->prepare("SELECT * FROM elections WHERE id = ?");
$stmt->execute([$election_id]);
$election = $stmt->fetch();

if (!$election) {
    $_SESSION['error'] = 'Election not found.';
    redirect('elections.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    $max_vote = (int)$_POST['max_vote'];
    $display_order = (int)$_POST['display_order'];

    if (empty($title)) {
        $_SESSION['error'] = 'Position title is required.';
    } else {
        if ($id) {
            $stmt = $db->prepare("UPDATE positions SET title=?, max_vote=?, display_order=? WHERE id=? AND election_id=?");
            $stmt->execute([$title, $max_vote, $display_order, $id, $election_id]);
            $_SESSION['success'] = 'Position updated successfully.';
        } else {
            $stmt = $db->prepare("INSERT INTO positions (election_id, title, max_vote, display_order) VALUES (?, ?, ?, ?)");
            $stmt->execute([$election_id, $title, $max_vote, $display_order]);
            $_SESSION['success'] = 'Position added successfully.';
        }
        redirect("positions.php?election_id=$election_id");
    }
}

if ($action === 'delete' && $id) {
    $stmt = $db->prepare("DELETE FROM positions WHERE id = ? AND election_id = ?");
    $stmt->execute([$id, $election_id]);
    $_SESSION['success'] = 'Position deleted successfully.';
    redirect("positions.php?election_id=$election_id");
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>Positions for: <?php echo $election['title']; ?></h2>
        <div>
            <a href="elections.php" class="btn btn-sm btn-primary">&larr; Back to Elections</a>
            <a href="?election_id=<?php echo $election_id; ?>&action=add" class="btn btn-sm btn-success">+ Add Position</a>
            <a href="candidates.php?election_id=<?php echo $election_id; ?>" class="btn btn-sm btn-warning">Candidates</a>
        </div>
    </div>

    <?php if ($action === 'add' || ($action === 'edit' && $id)): ?>
        <?php
        $position = null;
        if ($action === 'edit' && $id) {
            $stmt = $db->prepare("SELECT * FROM positions WHERE id = ? AND election_id = ?");
            $stmt->execute([$id, $election_id]);
            $position = $stmt->fetch();
        }
        $p_title = $position['title'] ?? '';
        $p_max = $position['max_vote'] ?? 1;
        $p_order = $position['display_order'] ?? 0;
        ?>
        <form method="POST" action="" style="max-width: 500px; margin-bottom: 20px;">
            <div class="form-group">
                <label for="title">Position Title</label>
                <input type="text" id="title" name="title" class="form-control" value="<?php echo $p_title; ?>" placeholder="e.g. President" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="max_vote">Max Votes per Voter</label>
                    <input type="number" id="max_vote" name="max_vote" class="form-control" value="<?php echo $p_max; ?>" min="1" max="10">
                </div>
                <div class="form-group">
                    <label for="display_order">Display Order</label>
                    <input type="number" id="display_order" name="display_order" class="form-control" value="<?php echo $p_order; ?>" min="0">
                </div>
            </div>
            <button type="submit" class="btn btn-success"><?php echo $id ? 'Update' : 'Add'; ?> Position</button>
        </form>
    <?php endif; ?>

    <?php
    $positions = $db->prepare("SELECT * FROM positions WHERE election_id = ? ORDER BY display_order ASC, id ASC");
    $positions->execute([$election_id]);
    $positions = $positions->fetchAll();
    ?>

    <?php if (count($positions) > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Order</th>
                <th>Title</th>
                <th>Max Vote</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($positions as $p): ?>
            <tr>
                <td><?php echo $p['display_order']; ?></td>
                <td><strong><?php echo $p['title']; ?></strong></td>
                <td><?php echo $p['max_vote']; ?></td>
                <td>
                    <a href="?election_id=<?php echo $election_id; ?>&action=edit&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                    <a href="?election_id=<?php echo $election_id; ?>&action=delete&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-danger btn-delete">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
        <p>No positions added yet for this election.</p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
