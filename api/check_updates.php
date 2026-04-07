<?php
require_once '../config/config.php';
requireLoginAPI();

header('Content-Type: application/json');

$db = new Database();
$type = isset($_GET['type']) ? $_GET['type'] : '';
$since = isset($_GET['since']) ? (int)$_GET['since'] : 0;

// Si pas de timestamp, utiliser il y a 10 secondes
if ($since === 0) {
    $since = time() - 10;
}
$since_date = date('Y-m-d H:i:s', $since);

$hasUpdates = false;

switch ($type) {
    case 'reunions':
        $result = $db->query("
            SELECT COUNT(*) as count FROM reunions 
            WHERE date_modification > ? OR date_creation > ?
        ", [$since_date, $since_date]);
        $hasUpdates = $result->fetch()['count'] > 0;
        break;
        
    case 'messages':
        $user_id = $_SESSION['user_id'];
        $result = $db->query("
            SELECT COUNT(*) as count FROM chat_messages m
            INNER JOIN chat_channel_members cm ON m.channel_id = cm.channel_id
            WHERE cm.user_id = ? AND m.date_creation > ? AND m.supprime = FALSE
        ", [$user_id, $since_date]);
        $hasUpdates = $result->fetch()['count'] > 0;
        break;
        
    case 'users':
        $result = $db->query("
            SELECT COUNT(*) as count FROM users 
            WHERE date_modification > ?
        ", [$since_date]);
        $hasUpdates = $result->fetch()['count'] > 0;
        break;
        
    case 'notifications':
        $user_id = $_SESSION['user_id'];
        $result = $db->query("
            SELECT COUNT(*) as count FROM notifications 
            WHERE user_id = ? AND date_creation > ? AND lu = FALSE
        ", [$user_id, $since_date]);
        $hasUpdates = $result->fetch()['count'] > 0;
        break;
        
    default:
        $hasUpdates = false;
}

echo json_encode([
    'success' => true,
    'hasUpdates' => $hasUpdates,
    'timestamp' => time()
]);
?>
