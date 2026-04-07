<?php
require_once 'config/config.php';
requireLogin();

if (!hasRole('administrateur')) {
    die("Accès refusé. Seuls les administrateurs peuvent exécuter ce script.");
}

$db = new Database();

echo "<h2>Installation de la table des pièces jointes</h2>";

try {
    // Créer la table taches_pieces_jointes
    $db->query("
        CREATE TABLE IF NOT EXISTS `taches_pieces_jointes` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `tache_id` INT NOT NULL,
            `nom_fichier` VARCHAR(255) NOT NULL,
            `nom_original` VARCHAR(255) NOT NULL,
            `taille` INT NOT NULL,
            `type_mime` VARCHAR(100),
            `uploaded_by` INT NOT NULL,
            `date_upload` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_tache_id (tache_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    
    echo "✅ Table <strong>taches_pieces_jointes</strong> créée avec succès!<br><br>";
    
    // Créer le dossier pour les pièces jointes
    $upload_dir = UPLOAD_PATH . 'taches/pieces_jointes/';
    if (!is_dir($upload_dir)) {
        if (mkdir($upload_dir, 0755, true)) {
            echo "✅ Dossier <strong>uploads/taches/pieces_jointes/</strong> créé avec succès!<br><br>";
        } else {
            echo "⚠️ Impossible de créer le dossier uploads/taches/pieces_jointes/<br><br>";
        }
    } else {
        echo "✅ Dossier <strong>uploads/taches/pieces_jointes/</strong> existe déjà.<br><br>";
    }
    
    echo "<h3>Installation terminée!</h3>";
    echo "<p>Vous pouvez maintenant ajouter des pièces jointes aux tâches.</p>";
    echo "<p><a href='taches.php' class='btn btn-primary'>Aller aux tâches</a></p>";
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage();
}
?>
