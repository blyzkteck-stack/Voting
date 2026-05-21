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

$positions = $db->prepare("SELECT * FROM positions WHERE election_id = ? ORDER BY display_order ASC");
$positions->execute([$election_id]);
$positions = $positions->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'add') {
    $position_id = (int)$_POST['position_id'];
    $user_id = (int)$_POST['user_id'];
    $manifesto = sanitize($_POST['manifesto']);

    $photo = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $target_dir = __DIR__ . '/../assets/uploads/';
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo = 'candidate_' . time() . '_' . rand(100, 999) . '.' . $ext;
        move_uploaded_file($_FILES['photo']['tmp_name'], $target_dir . $photo);
    }

    if (empty($position_id) || empty($user_id)) {
        $_SESSION['error'] = 'Please select a position and user.';
    } else {
        $stmt = $db->prepare("INSERT INTO candidates (position_id, user_id, manifesto, photo) VALUES (?, ?, ?, ?)");
        $stmt->execute([$position_id, $user_id, $manifesto, $photo]);
        $_SESSION['success'] = 'Candidate added successfully.';
    }
    redirect("candidates.php?election_id=$election_id");
}

if ($action === 'delete' && $id) {
    $stmt = $db->prepare("DELETE FROM candidates WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['success'] = 'Candidate removed successfully.';
    redirect("candidates.php?election_id=$election_id");
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>Candidates for: <?php echo $election['title']; ?></h2>
        <div>
            <a href="elections.php" class="btn btn-sm btn-primary">&larr; Back</a>
            <a href="?election_id=<?php echo $election_id; ?>&action=add" class="btn btn-sm btn-success">+ Add Candidate</a>
        </div>
    </div>

    <?php if ($action === 'add'): ?>
    <form method="POST" action="?election_id=<?php echo $election_id; ?>&action=add" enctype="multipart/form-data" style="max-width: 600px; margin-bottom: 30px;">
        <div class="form-row">
            <div class="form-group">
                <label for="position_id">Position</label>
                <select id="position_id" name="position_id" class="form-control" required>
                    <option value="">Select position</option>
                    <?php foreach ($positions as $p): ?>
                        <option value="<?php echo $p['id']; ?>"><?php echo $p['title']; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="user_id">Student</label>
                <select id="user_id" name="user_id" class="form-control" required>
                    <option value="">Select student</option>
                    <?php
                    $voters = $db->query("SELECT id, full_name, student_id FROM users WHERE role = 'voter' AND status = 'approved' ORDER BY full_name ASC")->fetchAll();
                    foreach ($voters as $v):
                    ?>
                        <option value="<?php echo $v['id']; ?>"><?php echo $v['full_name']; ?> (<?php echo $v['student_id']; ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label for="manifesto">Manifesto / Platform</label>
            <textarea id="manifesto" name="manifesto" class="form-control" placeholder="Candidate's manifesto..."></textarea>
        </div>
        <div class="form-group">
            <label for="photo">Photo (optional)</label>
            <input type="file" id="photo" name="photo" class="form-control" accept="image/*">
        </div>
        <button type="submit" class="btn btn-success">Add Candidate</button>
    </form>
    <?php endif; ?>

    <?php foreach ($positions as $p): ?>
        <?php
        $stmt = $db->prepare("
            SELECT c.*, u.full_name, u.student_id, u.course, u.year_level
            FROM candidates c
            JOIN users u ON c.user_id = u.id
            WHERE c.position_id = ?
            ORDER BY c.created_at ASC
        ");
        $stmt->execute([$p['id']]);
        $candidates = $stmt->fetchAll();
        ?>
        <h3 style="margin: 20px 0 10px; color: var(--gray-700);"><?php echo $p['title']; ?> (<?php echo count($candidates); ?>)</h3>
        <?php if (count($candidates) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Photo</th>
                    <th>Name</th>
                    <th>Student ID</th>
                    <th>Course</th>
                    <th>Year</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($candidates as $c): ?>
                <tr>
                    <td>
                        <?php if ($c['photo']): ?>
                            <img src="../assets/uploads/<?php echo $c['photo']; ?>" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;" alt="">
                        <?php else: ?>
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: var(--gray-200); display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">&#x1F464;</div>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $c['full_name']; ?></td>
                    <td><?php echo $c['student_id']; ?></td>
                    <td><?php echo $c['course'] ?: '-'; ?></td>
                    <td><?php echo $c['year_level'] ?: '-'; ?></td>
                    <td>
                        <a href="?election_id=<?php echo $election_id; ?>&action=delete&id=<?php echo $c['id']; ?>" class="btn btn-sm btn-danger btn-delete">Remove</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p style="color: var(--gray-500); margin-bottom: 20px;">No candidates for this position.</p>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
