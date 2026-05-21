<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    $_SESSION['error'] = 'Access denied.';
    redirect('../auth/login.php');
}

$db = getDB();

$total_voters = countApprovedVoters();
$total_elections = countElections();
$votes_cast = countVotesCast();
$total_votes = countAllVotes();

$elections = $db->query("SELECT * FROM elections ORDER BY created_at DESC LIMIT 5")->fetchAll();

$recent_voters = $db->query("SELECT * FROM users WHERE role = 'voter' ORDER BY created_at DESC LIMIT 5")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2>Admin Dashboard</h2>
        <span style="color: var(--gray-500); font-size: 0.9rem;">Welcome, <?php echo $_SESSION['full_name']; ?></span>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="number"><?php echo $total_elections; ?></div>
        <div class="label">Elections</div>
    </div>
    <div class="stat-card">
        <div class="number"><?php echo $total_voters; ?></div>
        <div class="label">Approved Voters</div>
    </div>
    <div class="stat-card">
        <div class="number"><?php echo $votes_cast; ?></div>
        <div class="label">Voters Who Voted</div>
    </div>
    <div class="stat-card">
        <div class="number"><?php echo $total_votes; ?></div>
        <div class="label">Total Votes Cast</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>Recent Elections</h2>
        <a href="elections.php" class="btn btn-primary btn-sm">Manage All</a>
    </div>
    <?php if (count($elections) > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Status</th>
                <th>Start</th>
                <th>End</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($elections as $election): ?>
            <tr>
                <td><?php echo $election['title']; ?></td>
                <td><span class="badge badge-<?php echo $election['status']; ?>"><?php echo $election['status']; ?></span></td>
                <td><?php echo date('M j, Y g:i A', strtotime($election['start_date'])); ?></td>
                <td><?php echo date('M j, Y g:i A', strtotime($election['end_date'])); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
        <p>No elections yet. <a href="elections.php?action=add">Create one</a>.</p>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <h2>Recent Registrations</h2>
        <a href="voters.php" class="btn btn-primary btn-sm">Manage All</a>
    </div>
    <?php if (count($recent_voters) > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Student ID</th>
                <th>Status</th>
                <th>Registered</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recent_voters as $voter): ?>
            <tr>
                <td><?php echo $voter['full_name']; ?></td>
                <td><?php echo $voter['student_id']; ?></td>
                <td><span class="badge badge-<?php echo $voter['status']; ?>"><?php echo $voter['status']; ?></span></td>
                <td><?php echo timeAgo($voter['created_at']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
        <p>No voter registrations yet.</p>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
