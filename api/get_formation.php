<?php
require_once '../config/config.php';
requireLoginAPI();

header('Content-Type: application/json');

$db = new Database();
$formation_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($formation_id) {
    $formation = $db->query("
        SELECT f.*,
               (SELECT COUNT(*) FROM formation_participants WHERE formation_id = f.id) as nb_inscrits
        FROM formations f
        WHERE f.id = ?
    ", [$formation_id])->fetch();
    
    if ($formation) {
        $participants = $db->query("
            SELECT fp.*, u.nom, u.prenom, u.email
            FROM formation_participants fp
            JOIN users u ON fp.user_id = u.id
            WHERE fp.formation_id = ?
        ", [$formation_id])->fetchAll();
        
        echo json_encode([
            'success' => true, 
            'formation' => $formation,
            'participants' => $participants
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Formation non trouvée']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID invalide']);
}
?>
