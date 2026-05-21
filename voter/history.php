<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn() || isAdmin()) {
    $_SESSION['error'] = 'Access denied.';
    redirect('../auth/login.php');
}

$db = getDB();
$user_id = $_SESSION['user_id'];

$stmt = $db->prepare("
    SELECT DISTINCT v.election_id, e.title as election_title, e.start_date, e.end_date, e.status, e.results_visible,
           COUNT(v.id) as votes_cast,
           (SELECT COUNT(*) FROM positions WHERE election_id = e.id) as total_positions
    FROM votes v
    JOIN elections e ON v.election_id = e.id
    WHERE v.voter_id = ?
    GROUP BY v.election_id, e.title, e.start_date, e.end_date, e.status, e.results_visible
    ORDER BY e.end_date DESC
");
$stmt->execute([$user_id]);
$history = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>My Voting History</h2>
    </div>

    <?php if (count($history) > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Election</th>
                <th>My Votes</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($history as $h): ?>
            <tr>
                <td><strong><?php echo $h['election_title']; ?></strong></td>
                <td><?php echo $h['votes_cast']; ?> / <?php echo $h['total_positions']; ?> positions</td>
                <td><span class="badge badge-<?php echo $h['status']; ?>"><?php echo $h['status']; ?></span></td>
                <td><?php echo date('M j, Y', strtotime($h['end_date'])); ?></td>
                <td>
                    <?php if ($h['results_visible'] || $h['status'] === 'closed'): ?>
                        <a href="vote.php?election_id=<?php echo $h['election_id']; ?>" class="btn btn-sm btn-primary">View</a>
                    <?php else: ?>
                        <span style="color: var(--gray-500); font-size: 0.85rem;">-</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
        <div class="icon">&#x1F4D6;</div>
        <h3>No Voting History</h3>
        <p>You haven't participated in any elections yet.</p>
        <a href="dashboard.php" class="btn btn-primary" style="margin-top: 16px;">View Active Elections</a>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
