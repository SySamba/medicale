<?php
require_once '../config/config.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    setFlashMessage('Méthode non autorisée', 'error');
    redirect('../discussions.php');
}

$db = new Database();
$user_id = $_SESSION['user_id'];
$nom = sanitize($_POST['nom']);
$description = sanitize($_POST['description'] ?? '');
$type = sanitize($_POST['type']);

if (!in_array($type, ['public', 'prive'])) {
    setFlashMessage('Type de canal invalide', 'error');
    redirect('../discussions.php');
}

$db->query(
    "INSERT INTO chat_channels (nom, description, type, cree_par) VALUES (?, ?, ?, ?)",
    [$nom, $description, $type, $user_id]
);

$channel_id = $db->lastInsertId();

$db->query(
    "INSERT INTO chat_channel_members (channel_id, user_id, role) VALUES (?, ?, 'admin')",
    [$channel_id, $user_id]
);

if ($type === 'public') {
    $users = $db->query("SELECT id FROM users WHERE statut = 'actif' AND id != ?", [$user_id])->fetchAll();
    foreach ($users as $user) {
        $db->query(
            "INSERT INTO chat_channel_members (channel_id, user_id, role) VALUES (?, ?, 'membre')",
            [$channel_id, $user['id']]
        );
    }
}

setFlashMessage('Canal créé avec succès', 'success');
redirect('../discussions.php?channel=' . $channel_id);
