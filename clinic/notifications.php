<?php
require_once 'includes/config.php';
requireLogin();

$db  = getDB();
$uid = $_SESSION['user_id'];

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'get_notifications') {
    $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 15");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $notifs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    jsonResponse(['success' => true, 'notifications' => $notifs]);
}

if ($action === 'mark_read') {
    $nid = (int)($_POST['notif_id'] ?? 0);
    if ($nid) {
        $stmt = $db->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?");
        $stmt->bind_param("ii", $nid, $uid);
        $stmt->execute();
    } else {
        // Mark all read
        $stmt = $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
    }
    jsonResponse(['success' => true]);
}

jsonResponse(['success' => false, 'message' => 'Unknown action']);
