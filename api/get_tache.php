<?php
require_once '../config/config.php';
requireLogin();

header('Content-Type: application/json');

$db = new Database();
$tache_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($tache_id) {
    $tache = $db->query("
        SELECT t.*, 
               u.nom, u.prenom,
               c.nom as createur_nom, c.prenom as createur_prenom
        FROM taches t
        LEFT JOIN users u ON t.assigne_a = u.id
        LEFT JOIN users c ON t.cree_par = c.id
        WHERE t.id = ?
    ", [$tache_id])->fetch();
    
    if ($tache) {
        echo json_encode(['success' => true, 'tache' => $tache]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Tâche non trouvée']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID invalide']);
}
?>
