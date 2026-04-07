<?php
require_once '../config/config.php';
requireLoginAPI();

header('Content-Type: application/json');

$db = new Database();
$reunion_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($reunion_id) {
    $reunion = $db->query("
        SELECT r.*, 
               u.nom as createur_nom, u.prenom as createur_prenom
        FROM reunions r
        LEFT JOIN users u ON r.cree_par = u.id
        WHERE r.id = ?
    ", [$reunion_id])->fetch();
    
    if ($reunion) {
        $participants = $db->query("
            SELECT rp.*, u.nom, u.prenom, u.email
            FROM reunion_participants rp
            JOIN users u ON rp.user_id = u.id
            WHERE rp.reunion_id = ?
        ", [$reunion_id])->fetchAll();
        
        echo json_encode([
            'success' => true, 
            'reunion' => $reunion,
            'participants' => $participants
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Réunion non trouvée']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID invalide']);
}
?>
