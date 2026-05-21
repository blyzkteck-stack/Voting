<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn() || isAdmin()) {
    $_SESSION['error'] = 'Access denied.';
    redirect('../auth/login.php');
}

$db = getDB();
$user_id = $_SESSION['user_id'];

$elections = $db->query("SELECT * FROM elections ORDER BY start_date DESC")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>Voter Dashboard</h2>
        <span style="color: var(--gray-500);">Welcome, <?php echo $_SESSION['full_name']; ?></span>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="number"><?php
            $stmt = $db->prepare("SELECT COUNT(DISTINCT election_id) as count FROM votes WHERE voter_id = ?");
            $stmt->execute([$user_id]);
            echo $stmt->fetch()['count'];
        ?></div>
        <div class="label">Elections Participated</div>
    </div>
    <div class="stat-card">
        <div class="number"><?php
            $stmt = $db->query("SELECT COUNT(*) as count FROM elections WHERE status = 'active'");
            echo $stmt->fetch()['count'];
        ?></div>
        <div class="label">Active Elections</div>
    </div>
    <div class="stat-card">
        <div class="number"><?php
            $total_positions = $db->query("SELECT COUNT(*) as count FROM positions p JOIN elections e ON p.election_id = e.id WHERE e.status = 'active'")->fetch()['count'];
            $voted_positions = $db->prepare("SELECT COUNT(*) as count FROM votes WHERE voter_id = ?");
            $voted_positions->execute([$user_id]);
            $voted = $voted_positions->fetch()['count'];
            echo $total_positions - $voted;
        ?></div>
        <div class="label">Remaining Votes</div>
    </div>
</div>

<?php if (count($elections) > 0): ?>
    <?php foreach ($elections as $election):
        $status = getElectionStatus($election['start_date'], $election['end_date']);

        $stmt = $db->prepare("SELECT COUNT(*) as count FROM positions WHERE election_id = ?");
        $stmt->execute([$election['id']]);
        $position_count = $stmt->fetch()['count'];

        $stmt = $db->prepare("SELECT COUNT(*) as count FROM votes v JOIN positions p ON v.position_id = p.id WHERE p.election_id = ? AND v.voter_id = ?");
        $stmt->execute([$election['id'], $user_id]);
        $voted_count = $stmt->fetch()['count'];
    ?>
    <div class="card" style="border-left: 4px solid <?php echo $status === 'active' ? 'var(--success)' : ($status === 'upcoming' ? 'var(--warning)' : 'var(--gray-300)'); ?>;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px;">
            <div>
                <h3 style="margin-bottom: 4px;"><?php echo $election['title']; ?></h3>
                <p style="color: var(--gray-500); font-size: 0.9rem;">
                    <?php echo $election['description'] ?: 'No description'; ?>
                </p>
                <p style="font-size: 0.85rem; color: var(--gray-500); margin-top: 8px;">
                    <strong>Start:</strong> <?php echo date('M j, Y g:i A', strtotime($election['start_date'])); ?> &nbsp;|&nbsp;
                    <strong>End:</strong> <?php echo date('M j, Y g:i A', strtotime($election['end_date'])); ?>
                </p>
            </div>
            <div style="text-align: right;">
                <span class="badge badge-<?php echo $status; ?>"><?php echo $status; ?></span>
                <?php if ($status === 'active'): ?>
                    <span class="countdown" data-end="<?php echo $election['end_date']; ?>" style="display: block; margin-top: 4px; font-size: 0.85rem; color: var(--gray-500);"></span>
                <?php endif; ?>
                <div style="margin-top: 8px;">
                    <?php if ($status === 'active'): ?>
                        <?php if ($voted_count < $position_count): ?>
                            <a href="vote.php?election_id=<?php echo $election['id']; ?>" class="btn btn-success btn-sm">Vote Now (<?php echo $voted_count; ?>/<?php echo $position_count; ?>)</a>
                        <?php else: ?>
                            <span class="badge badge-approved">&#10003; Voted All</span>
                        <?php endif; ?>
                    <?php elseif ($status === 'upcoming'): ?>
                        <span style="font-size: 0.85rem; color: var(--gray-500);">Opens <?php echo date('M j', strtotime($election['start_date'])); ?></span>
                    <?php elseif ($status === 'closed' && $election['results_visible']): ?>
                        <a href="vote.php?election_id=<?php echo $election['id']; ?>" class="btn btn-sm btn-primary">View Results</a>
                    <?php elseif ($status === 'closed'): ?>
                        <span style="font-size: 0.85rem; color: var(--gray-500);">Ended</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
<?php else: ?>
<div class="empty-state">
    <div class="icon">&#x1F4AD;</div>
    <h3>No Elections Available</h3>
    <p>There are no elections scheduled at this time. Check back later.</p>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
