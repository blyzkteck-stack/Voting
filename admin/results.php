<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    $_SESSION['error'] = 'Access denied.';
    redirect('../auth/login.php');
}

$db = getDB();
$election_id = $_GET['election_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_results'])) {
    $eid = (int)$_POST['election_id'];
    $visible = (int)$_POST['visible'];
    $stmt = $db->prepare("UPDATE elections SET results_visible = ? WHERE id = ?");
    $stmt->execute([$visible, $eid]);
    $_SESSION['success'] = 'Results visibility updated.';
    redirect("results.php?election_id=$eid");
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>Election Results</h2>
    </div>

    <?php
    $elections = $db->query("SELECT * FROM elections ORDER BY created_at DESC")->fetchAll();
    ?>

    <?php if (count($elections) > 0): ?>
    <form method="GET" action="" style="margin-bottom: 20px;">
        <div class="form-row" style="max-width: 500px;">
            <div class="form-group">
                <label for="election_id">Select Election</label>
                <select id="election_id" name="election_id" class="form-control" onchange="this.form.submit()">
                    <option value="">-- Select --</option>
                    <?php foreach ($elections as $e): ?>
                        <option value="<?php echo $e['id']; ?>" <?php echo $election_id == $e['id'] ? 'selected' : ''; ?>>
                            <?php echo $e['title']; ?> (<?php echo $e['status']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </form>

    <?php if ($election_id): ?>
        <?php
        $stmt = $db->prepare("SELECT * FROM elections WHERE id = ?");
        $stmt->execute([$election_id]);
        $election = $stmt->fetch();

        if (!$election) {
            echo '<div class="alert alert-error">Election not found.</div>';
        } else {
            $positions = $db->prepare("SELECT * FROM positions WHERE election_id = ? ORDER BY display_order ASC");
            $positions->execute([$election_id]);
            $positions = $positions->fetchAll();

            $total_voters = countApprovedVoters();
            $votes_data = getAllVotesForElection($election_id);
        ?>
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px;">
            <div>
                <h3><?php echo $election['title']; ?></h3>
                <p style="color: var(--gray-500);">
                    Status: <span class="badge badge-<?php echo $election['status']; ?>"><?php echo $election['status']; ?></span>
                    | Results: <span class="badge badge-<?php echo $election['results_visible'] ? 'approved' : 'pending'; ?>">
                        <?php echo $election['results_visible'] ? 'Visible' : 'Hidden'; ?>
                    </span>
                </p>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="election_id" value="<?php echo $election['id']; ?>">
                <input type="hidden" name="visible" value="<?php echo $election['results_visible'] ? 0 : 1; ?>">
                <button type="submit" name="toggle_results" value="1" class="btn btn-sm btn-warning">
                    <?php echo $election['results_visible'] ? 'Hide Results' : 'Publish Results'; ?>
                </button>
            </form>
        </div>

        <?php foreach ($positions as $position):
            $stmt = $db->prepare("
                SELECT c.id, c.manifesto, c.photo, u.full_name, u.student_id, u.course
                FROM candidates c
                JOIN users u ON c.user_id = u.id
                WHERE c.position_id = ?
                ORDER BY u.full_name ASC
            ");
            $stmt->execute([$position['id']]);
            $candidates = $stmt->fetchAll();

            $total_position_votes = 0;
            $candidate_votes = [];
            foreach ($candidates as $c) {
                $count = 0;
                foreach ($votes_data as $vd) {
                    if ($vd['position_id'] == $position['id'] && $vd['candidate_id'] == $c['id']) {
                        $count = $vd['vote_count'];
                        break;
                    }
                }
                $candidate_votes[$c['id']] = $count;
                $total_position_votes += $count;
            }
        ?>
        <div class="position-section">
            <h3><?php echo $position['title']; ?></h3>
            <p class="position-desc">Total votes: <?php echo $total_position_votes; ?></p>

            <?php if (count($candidates) > 0): ?>
                <?php foreach ($candidates as $c):
                    $votes = $candidate_votes[$c['id']];
                    $pct = getPercentage($votes, $total_position_votes);
                ?>
                <div class="result-row">
                    <div class="candidate-info">
                        <?php if ($c['photo']): ?>
                            <img src="../assets/uploads/<?php echo $c['photo']; ?>" class="result-photo">
                        <?php else: ?>
                            <div class="result-photo result-photo-placeholder">&#x1F464;</div>
                        <?php endif; ?>
                        <div>
                            <div class="name"><?php echo $c['full_name']; ?></div>
                            <div class="votes"><?php echo $votes; ?> vote<?php echo $votes !== 1 ? 's' : ''; ?> (<?php echo $pct; ?>%)</div>
                        </div>
                    </div>
                    <div class="bar-container">
                        <div class="result-bar">
                            <div class="result-bar-fill" style="width: <?php echo max($pct, 2); ?>%;"><?php echo $pct; ?>%</div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color: var(--gray-500);">No candidates for this position.</p>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php } ?>
    <?php else: ?>
        <div class="empty-state">
            <div class="icon">&#x1F4CA;</div>
            <h3>Select an Election</h3>
            <p>Choose an election from the dropdown above to view results.</p>
        </div>
    <?php endif; ?>
    <?php else: ?>
    <div class="empty-state">
        <div class="icon">&#x1F4CA;</div>
        <h3>No Elections Yet</h3>
        <p>Create an election first to view results.</p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
