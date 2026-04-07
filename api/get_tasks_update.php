<?php
require_once '../config/config.php';
requireLoginAPI();

header('Content-Type: application/json');

$db = new Database();
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Timestamp depuis lequel vérifier les mises à jour
$since = isset($_GET['since']) ? (int)$_GET['since'] : 0;
$since_date = date('Y-m-d H:i:s', $since / 1000);

// Vérifier s'il y a des tâches modifiées depuis le dernier check
$where = "";
$params = [$since_date, $since_date];

if ($role === 'employe') {
    $where = " AND assigne_a = ?";
    $params[] = $user_id;
}

$result = $db->query("
    SELECT COUNT(*) as count 
    FROM taches 
    WHERE (date_modification > ? OR date_creation > ?) $where
", $params);

$count = $result->fetch()['count'];

echo json_encode([
    'success' => true,
    'hasUpdates' => $count > 0,
    'count' => $count
]);
?>
