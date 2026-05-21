<?php
require_once __DIR__ . '/../config/database.php';

function getDB() {
    $database = new Database();
    return $database->connect();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function getSetting($key) {
    $db = getDB();
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : null;
}

function updateSetting($key, $value) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    return $stmt->execute([$key, $value, $value]);
}

function getElectionStatus($start_date, $end_date) {
    $now = date('Y-m-d H:i:s');
    if ($now < $start_date) return 'upcoming';
    if ($now >= $start_date && $now <= $end_date) return 'active';
    return 'closed';
}

function hasVotedForPosition($voter_id, $position_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM votes WHERE voter_id = ? AND position_id = ?");
    $stmt->execute([$voter_id, $position_id]);
    return $stmt->fetch()['count'] > 0;
}

function getVoteForPosition($voter_id, $position_id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT c.*, u.full_name as candidate_name, u.student_id
        FROM votes v
        JOIN candidates c ON v.candidate_id = c.id
        JOIN users u ON c.user_id = u.id
        WHERE v.voter_id = ? AND v.position_id = ?
    ");
    $stmt->execute([$voter_id, $position_id]);
    return $stmt->fetch();
}

function getAllVotesForElection($election_id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT v.position_id, v.candidate_id, COUNT(*) as vote_count
        FROM votes v
        WHERE v.election_id = ?
        GROUP BY v.position_id, v.candidate_id
    ");
    $stmt->execute([$election_id]);
    return $stmt->fetchAll();
}

function countVoters() {
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'voter'");
    return $stmt->fetch()['count'];
}

function countApprovedVoters() {
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'voter' AND status = 'approved'");
    return $stmt->fetch()['count'];
}

function countElections() {
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) as count FROM elections");
    return $stmt->fetch()['count'];
}

function countVotesCast() {
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(DISTINCT voter_id) as count FROM votes");
    return $stmt->fetch()['count'];
}

function countAllVotes() {
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) as count FROM votes");
    return $stmt->fetch()['count'];
}

function getPercentage($votes, $total) {
    if ($total == 0) return 0;
    return round(($votes / $total) * 100, 1);
}

function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;

    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 2592000) return floor($diff / 86400) . 'd ago';
    return date('M j, Y', $timestamp);
}

function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
