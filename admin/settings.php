<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn() || !isAdmin()) {
    $_SESSION['error'] = 'Access denied.';
    redirect('../auth/login.php');
}

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $updates = [
        'site_name' => sanitize($_POST['site_name']),
        'allow_registration' => $_POST['allow_registration'] ?? '0',
        'auto_approve' => $_POST['auto_approve'] ?? '0',
    ];

    foreach ($updates as $key => $value) {
        updateSetting($key, $value);
    }

    $_SESSION['success'] = 'Settings updated successfully.';
    redirect('settings.php');
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width: 600px;">
    <div class="card-header">
        <h2>System Settings</h2>
    </div>
    <form method="POST" action="">
        <div class="form-group">
            <label for="site_name">Site Name</label>
            <input type="text" id="site_name" name="site_name" class="form-control" value="<?php echo getSetting('site_name') ?: 'Ejura College of Agricuture Voting System'; ?>">
        </div>
        <div class="form-group">
            <label class="checkbox-label" style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                <input type="hidden" name="allow_registration" value="0">
                <input type="checkbox" name="allow_registration" value="1" <?php echo getSetting('allow_registration') === '1' ? 'checked' : ''; ?> style="width: 18px; height: 18px;">
                <span style="font-weight: 600;">Allow Self-Registration</span>
            </label>
            <p style="font-size: 0.85rem; color: var(--gray-500); margin-top: 4px; margin-left: 28px;">Students can register themselves via the registration page.</p>
        </div>
        <div class="form-group">
            <label class="checkbox-label" style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                <input type="hidden" name="auto_approve" value="0">
                <input type="checkbox" name="auto_approve" value="1" <?php echo getSetting('auto_approve') === '1' ? 'checked' : ''; ?> style="width: 18px; height: 18px;">
                <span style="font-weight: 600;">Auto-Approve Registrations</span>
            </label>
            <p style="font-size: 0.85rem; color: var(--gray-500); margin-top: 4px; margin-left: 28px;">New registrations are automatically approved without admin review.</p>
        </div>
        <button type="submit" class="btn btn-primary">Save Settings</button>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
