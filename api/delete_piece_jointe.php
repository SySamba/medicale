<?php
require_once '../config/config.php';
requireLoginAPI();

header('Content-Type: application/json');

$db = new Database();
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pj_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    
    if ($pj_id) {
        // Récupérer la pièce jointe
        $pj = $db->query("SELECT * FROM taches_pieces_jointes WHERE id = ?", [$pj_id])->fetch();
        
        if ($pj) {
            // Vérifier les permissions (admin, responsable, ou celui qui a uploadé)
            $can_delete = hasPermission('delete_tasks') || 
                          hasPermission('edit_all_tasks') || 
                          $pj['uploaded_by'] == $user_id;
            
            if ($can_delete) {
                // Supprimer le fichier physique
                $file_path = UPLOAD_PATH . 'taches/pieces_jointes/' . $pj['nom_fichier'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
                
                // Supprimer de la base de données
                $db->query("DELETE FROM taches_pieces_jointes WHERE id = ?", [$pj_id]);
                
                echo json_encode(['success' => true, 'message' => 'Pièce jointe supprimée']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Permission refusée']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Pièce jointe non trouvée']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'ID invalide']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
}
?>
