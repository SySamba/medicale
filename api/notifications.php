<?php
require_once '../config/config.php';
requireLoginAPI();

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

$db = new Database();
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    $notification_id = (int)$_POST['notification_id'];
    $db->query("UPDATE notifications SET lu = TRUE WHERE id = ? AND user_id = ?", [$notification_id, $user_id]);
    echo json_encode(['success' => true]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    $db->query("UPDATE notifications SET lu = TRUE WHERE user_id = ? AND lu = FALSE", [$user_id]);
    echo json_encode(['success' => true]);
    exit;
}

$unread_count = $db->query(
    "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND lu = FALSE",
    [$user_id]
)->fetch()['count'];

$notifications = $db->query(
    "SELECT * FROM notifications WHERE user_id = ? AND lu = FALSE ORDER BY date_creation DESC LIMIT 10",
    [$user_id]
)->fetchAll();

$formatted_notifications = array_map(function($notif) {
    $date = new DateTime($notif['date_creation']);
    $now = new DateTime();
    $diff = $now->diff($date);
    
    if ($diff->days == 0) {
        if ($diff->h == 0) {
            $time_ago = $diff->i . ' min';
        } else {
            $time_ago = $diff->h . 'h';
        }
    } else if ($diff->days == 1) {
        $time_ago = 'Hier';
    } else {
        $time_ago = $diff->days . 'j';
    }
    
    return [
        'id' => $notif['id'],
        'type' => $notif['type'],
        'titre' => $notif['titre'],
        'message' => $notif['message'],
        'lien' => $notif['lien'],
        'lu' => (bool)$notif['lu'],
        'date' => $time_ago
    ];
}, $notifications);

echo json_encode([
    'unread_count' => $unread_count,
    'notifications' => $formatted_notifications
]);
?>
