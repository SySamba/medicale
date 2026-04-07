<?php
require_once '../config/config.php';
requireLoginAPI();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}

$db = new Database();
$user_id = $_SESSION['user_id'];
$channel_id = (int)$_POST['channel_id'];
$message = trim($_POST['message']);

if (empty($message) && !isset($_FILES['fichier'])) {
    echo json_encode(['success' => false, 'message' => 'Le message ne peut pas être vide']);
    exit;
}

$is_member = $db->query(
    "SELECT id FROM chat_channel_members WHERE channel_id = ? AND user_id = ?",
    [$channel_id, $user_id]
)->fetch();

if (!$is_member) {
    echo json_encode(['success' => false, 'message' => 'Vous n\'êtes pas membre de ce canal']);
    exit;
}

$fichier_url = null;

if (isset($_FILES['fichier']) && $_FILES['fichier']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../uploads/chat/';
    
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $file_extension = strtolower(pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt'];
    
    if (!in_array($file_extension, $allowed_extensions)) {
        echo json_encode(['success' => false, 'message' => 'Type de fichier non autorisé']);
        exit;
    }
    
    if ($_FILES['fichier']['size'] > 10 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'Fichier trop volumineux (max 10 Mo)']);
        exit;
    }
    
    $file_name = uniqid() . '_' . time() . '.' . $file_extension;
    $file_path = $upload_dir . $file_name;
    
    if (move_uploaded_file($_FILES['fichier']['tmp_name'], $file_path)) {
        $fichier_url = 'uploads/chat/' . $file_name;
    } else {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'upload du fichier']);
        exit;
    }
}

$db->query(
    "INSERT INTO chat_messages (channel_id, user_id, message, fichier_url) VALUES (?, ?, ?, ?)",
    [$channel_id, $user_id, $message, $fichier_url]
);

$message_id = $db->lastInsertId();

$db->query("
    UPDATE chat_channel_members 
    SET derniere_lecture = NOW() 
    WHERE channel_id = ? AND user_id = ?
", [$channel_id, $user_id]);

$channel_members = $db->query(
    "SELECT user_id FROM chat_channel_members WHERE channel_id = ? AND user_id != ?",
    [$channel_id, $user_id]
)->fetchAll();

foreach ($channel_members as $member) {
    $db->query(
        "INSERT INTO notifications (user_id, type, titre, message, lien) VALUES (?, 'systeme', ?, ?, ?)",
        [
            $member['user_id'],
            'Nouveau message',
            'Vous avez reçu un nouveau message',
            'discussions.php?channel=' . $channel_id
        ]
    );
}

echo json_encode(['success' => true]);
