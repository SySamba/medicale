<?php
require_once '../config/config.php';
requireLoginAPI();

header('Content-Type: application/json');

$db = new Database();
$user_id = $_SESSION['user_id'];
$channel_id = (int)$_GET['channel'];

$last_read = $db->query(
    "SELECT derniere_lecture FROM chat_channel_members WHERE channel_id = ? AND user_id = ?",
    [$channel_id, $user_id]
)->fetch();

if (!$last_read) {
    echo json_encode(['has_new' => false]);
    exit;
}

$new_messages = $db->query(
    "SELECT COUNT(*) as count FROM chat_messages 
     WHERE channel_id = ? AND supprime = FALSE AND date_creation > ?",
    [$channel_id, $last_read['derniere_lecture'] ?? '1970-01-01']
)->fetch();

echo json_encode(['has_new' => $new_messages['count'] > 0]);
