<?php
require_once '../config/config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlashMessage('Méthode non autorisée', 'error');
    redirect('../discussions.php');
}

$db = new Database();
$user_id = $_SESSION['user_id'];
$other_user_id = (int)$_POST['user_id'];

if ($other_user_id === $user_id) {
    setFlashMessage('Vous ne pouvez pas créer une conversation avec vous-même', 'error');
    redirect('../discussions.php');
}

$existing_dm = $db->query("
    SELECT c.id 
    FROM chat_channels c
    INNER JOIN chat_channel_members cm1 ON c.id = cm1.channel_id
    INNER JOIN chat_channel_members cm2 ON c.id = cm2.channel_id
    WHERE c.type = 'direct'
    AND cm1.user_id = ?
    AND cm2.user_id = ?
", [$user_id, $other_user_id])->fetch();

if ($existing_dm) {
    redirect('../discussions.php?channel=' . $existing_dm['id']);
    exit;
}

$other_user = $db->query("SELECT nom, prenom FROM users WHERE id = ?", [$other_user_id])->fetch();

if (!$other_user) {
    setFlashMessage('Utilisateur introuvable', 'error');
    redirect('../discussions.php');
}

$channel_name = 'DM_' . min($user_id, $other_user_id) . '_' . max($user_id, $other_user_id);

$db->query(
    "INSERT INTO chat_channels (nom, description, type, cree_par) VALUES (?, ?, 'direct', ?)",
    [$channel_name, 'Message direct', $user_id]
);

$channel_id = $db->lastInsertId();

$db->query(
    "INSERT INTO chat_channel_members (channel_id, user_id, role) VALUES (?, ?, 'membre')",
    [$channel_id, $user_id]
);

$db->query(
    "INSERT INTO chat_channel_members (channel_id, user_id, role) VALUES (?, ?, 'membre')",
    [$channel_id, $other_user_id]
);

setFlashMessage('Conversation créée avec succès', 'success');
redirect('../discussions.php?channel=' . $channel_id);
