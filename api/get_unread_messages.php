<?php
require_once '../config/config.php';
requireLoginAPI();

header('Content-Type: application/json');

$db = new Database();
$user_id = $_SESSION['user_id'];

// Compter tous les messages non lus pour l'utilisateur
$result = $db->query("
    SELECT COUNT(*) as total_unread
    FROM chat_messages m
    INNER JOIN chat_channels c ON m.channel_id = c.id
    INNER JOIN chat_channel_members cm ON c.id = cm.channel_id
    WHERE cm.user_id = ?
    AND m.user_id != ?
    AND m.supprime = FALSE
    AND m.date_creation > COALESCE(cm.derniere_lecture, '1970-01-01')
", [$user_id, $user_id]);

$row = $result->fetch();
$unread_count = $row['total_unread'] ?? 0;

echo json_encode([
    'success' => true,
    'unread_count' => (int)$unread_count
]);
?>
