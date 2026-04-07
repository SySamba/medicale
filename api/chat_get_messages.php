<?php
require_once '../config/config.php';
requireLoginAPI();

header('Content-Type: application/json');

if (!isset($_GET['channel_id'])) {
    echo json_encode(['success' => false, 'message' => 'Channel ID requis']);
    exit;
}

$db = new Database();
$user_id = $_SESSION['user_id'];
$channel_id = (int)$_GET['channel_id'];
$last_message_id = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0;

$is_member = $db->query(
    "SELECT id FROM chat_channel_members WHERE channel_id = ? AND user_id = ?",
    [$channel_id, $user_id]
)->fetch();

if (!$is_member) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

$query = "
    SELECT m.*, 
           u.nom, u.prenom, u.role as user_role,
           (SELECT COUNT(*) FROM chat_reactions WHERE message_id = m.id) as nb_reactions
    FROM chat_messages m
    INNER JOIN users u ON m.user_id = u.id
    WHERE m.channel_id = ? AND m.supprime = FALSE";

if ($last_message_id > 0) {
    $query .= " AND m.id > ?";
    $params = [$channel_id, $last_message_id];
} else {
    $params = [$channel_id];
}

$query .= " ORDER BY m.date_creation ASC";

$messages = $db->query($query, $params)->fetchAll();

$db->query("
    UPDATE chat_channel_members 
    SET derniere_lecture = NOW() 
    WHERE channel_id = ? AND user_id = ?
", [$channel_id, $user_id]);

echo json_encode(['success' => true, 'messages' => $messages]);
