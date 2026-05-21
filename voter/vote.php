<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn() || isAdmin()) {
    $_SESSION['error'] = 'Access denied.';
    redirect('../auth/login.php');
}

$db = getDB();
$user_id = $_SESSION['user_id'];
$election_id = $_GET['election_id'] ?? null;

if (!$election_id) {
    $_SESSION['error'] = 'No election specified.';
    redirect('dashboard.php');
}

$stmt = $db->prepare("SELECT * FROM elections WHERE id = ?");
$stmt->execute([$election_id]);
$election = $stmt->fetch();

if (!$election) {
    $_SESSION['error'] = 'Election not found.';
    redirect('dashboard.php');
}

$status = getElectionStatus($election['start_date'], $election['end_date']);

$positions = $db->prepare("SELECT * FROM positions WHERE election_id = ? ORDER BY display_order ASC, id ASC");
$positions->execute([$election_id]);
$positions = $positions->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrf)) {
        $_SESSION['error'] = 'Invalid security token. Please try again.';
        redirect("vote.php?election_id=$election_id");
    }

    if ($status !== 'active') {
        $_SESSION['error'] = 'This election is not currently active.';
        redirect("vote.php?election_id=$election_id");
    }

    $submitted_votes = $_POST['votes'] ?? [];
    $voted_count = 0;
    $errors = [];

    $db->beginTransaction();
    try {
        foreach ($positions as $position) {
            $position_id = $position['id'];
            if (hasVotedForPosition($user_id, $position_id)) {
                continue;
            }
            $selected = $submitted_votes[$position_id] ?? null;
            if ($selected) {
                $stmt = $db->prepare("SELECT id FROM candidates WHERE id = ? AND position_id = ?");
                $stmt->execute([$selected, $position_id]);
                if ($stmt->fetch()) {
                    $stmt = $db->prepare("INSERT INTO votes (election_id, position_id, candidate_id, voter_id) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$election_id, $position_id, $selected, $user_id]);
                    $voted_count++;
                }
            }
        }
        $db->commit();
        $_SESSION['success'] = "Your votes have been cast successfully! ($voted_count position(s) voted)";
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error'] = 'An error occurred while casting your vote. Please try again.';
    }

    redirect("vote.php?election_id=$election_id");
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2><?php echo $election['title']; ?></h2>
        <a href="dashboard.php" class="btn btn-sm btn-primary">&larr; Back to Dashboard</a>
    </div>
    <p style="color: var(--gray-500); margin-bottom: 8px;"><?php echo $election['description'] ?: ''; ?></p>
    <p style="font-size: 0.85rem; color: var(--gray-500);">
        Status: <span class="badge badge-<?php echo $status; ?>"><?php echo $status; ?></span>
        <?php if ($status === 'active'): ?>
            | Ends: <span class="countdown" data-end="<?php echo $election['end_date']; ?>" style="font-weight: 600;"></span>
        <?php endif; ?>
    </p>
</div>

<?php if ($status === 'active'): ?>
<form method="POST" action="">
    <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">

    <?php foreach ($positions as $position):
        $already_voted = hasVotedForPosition($user_id, $position['id']);
        $stmt = $db->prepare("
            SELECT c.*, u.full_name, u.student_id, u.course
            FROM candidates c
            JOIN users u ON c.user_id = u.id
            WHERE c.position_id = ?
            ORDER BY u.full_name ASC
        ");
        $stmt->execute([$position['id']]);
        $candidates = $stmt->fetchAll();
    ?>
    <div class="card position-section">
        <h3><?php echo $position['title']; ?></h3>
        <p class="position-desc">Select up to <?php echo $position['max_vote']; ?> candidate(s)</p>

        <?php if ($already_voted): ?>
            <?php $vote = getVoteForPosition($user_id, $position['id']); ?>
            <div class="voted-info">
                &#10003; You voted for <strong><?php echo $vote['candidate_name']; ?></strong>
            </div>
        <?php elseif (count($candidates) > 0): ?>
            <div class="candidates-grid">
                <?php foreach ($candidates as $c): ?>
                <div class="candidate-card" data-position-id="<?php echo $position['id']; ?>">
                    <input type="radio" name="votes[<?php echo $position['id']; ?>]" value="<?php echo $c['id']; ?>" style="display: none;" id="candidate_<?php echo $c['id']; ?>">
                    <div class="avatar">
                        <?php if ($c['photo']): ?>
                            <img src="../assets/uploads/<?php echo $c['photo']; ?>" alt="">
                        <?php else: ?>
                            &#x1F464;
                        <?php endif; ?>
                    </div>
                    <div class="name"><?php echo $c['full_name']; ?></div>
                    <div class="student-id"><?php echo $c['student_id']; ?> <?php echo $c['course'] ? '| ' . $c['course'] : ''; ?></div>
                    <?php if ($c['manifesto']): ?>
                        <div class="manifesto"><?php echo $c['manifesto']; ?></div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="color: var(--gray-500);">No candidates available for this position.</p>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <?php
    $all_voted = true;
    foreach ($positions as $position) {
        if (!hasVotedForPosition($user_id, $position['id'])) {
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM candidates WHERE position_id = ?");
            $stmt->execute([$position['id']]);
            if ($stmt->fetch()['count'] > 0) {
                $all_voted = false;
                break;
            }
        }
    }
    ?>

    <?php if (!$all_voted): ?>
    <div class="card" style="text-align: center;">
        <button type="submit" class="btn btn-success btn-confirm-vote" style="padding: 14px 40px; font-size: 1.1rem;">
            Submit Your Vote
        </button>
        <p style="font-size: 0.85rem; color: var(--gray-500); margin-top: 8px;">
            Once submitted, you cannot change your votes.
        </p>
    </div>
    <?php endif; ?>
</form>
<?php elseif ($status === 'closed' && $election['results_visible']): ?>
    <div class="card">
        <h3 style="margin-bottom: 16px;">Election Results</h3>
        <?php
        $votes_data = getAllVotesForElection($election_id);
        foreach ($positions as $position):
            $stmt = $db->prepare("
                SELECT c.*, u.full_name, u.student_id, u.course
                FROM candidates c
                JOIN users u ON c.user_id = u.id
                WHERE c.position_id = ?
            ");
            $stmt->execute([$position['id']]);
            $candidates = $stmt->fetchAll();

            $total = 0;
            $cand_votes = [];
            foreach ($candidates as $c) {
                $count = 0;
                foreach ($votes_data as $vd) {
                    if ($vd['position_id'] == $position['id'] && $vd['candidate_id'] == $c['id']) {
                        $count = $vd['vote_count'];
                        break;
                    }
                }
                $cand_votes[$c['id']] = $count;
                $total += $count;
            }
        ?>
        <div class="position-section">
            <h3><?php echo $position['title']; ?></h3>
            <?php foreach ($candidates as $c):
                $votes = $cand_votes[$c['id']];
                $pct = getPercentage($votes, $total);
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
        </div>
        <?php endforeach; ?>
    </div>
<?php elseif ($status === 'upcoming'): ?>
    <div class="card">
        <div class="empty-state">
            <div class="icon">&#x23F3;</div>
            <h3>Election Not Yet Open</h3>
            <p>This election starts on <?php echo date('F j, Y \a\t g:i A', strtotime($election['start_date'])); ?>.</p>
        </div>
    </div>
<?php elseif ($status === 'closed' && !$election['results_visible']): ?>
    <div class="card">
        <div class="empty-state">
            <div class="icon">&#x1F512;</div>
            <h3>Results Not Yet Available</h3>
            <p>The election has ended. Results will be published by the administrator.</p>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
