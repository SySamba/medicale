<?php
require_once 'config/config.php';

// Script d'installation - pas de restriction pour l'installation initiale
$db = new Database();

echo "<h2>Installation des mises à jour</h2>";

$errors = [];
$success = [];

// 1. Ajouter les colonnes pour les comptes rendus de réunions
try {
    $db->query("ALTER TABLE `reunions` ADD COLUMN `compte_rendu` TEXT NULL");
    $success[] = "Colonne 'compte_rendu' ajoutée à la table reunions";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        $success[] = "Colonne 'compte_rendu' existe déjà";
    } else {
        $errors[] = "Erreur compte_rendu: " . $e->getMessage();
    }
}

try {
    $db->query("ALTER TABLE `reunions` ADD COLUMN `decisions` TEXT NULL");
    $success[] = "Colonne 'decisions' ajoutée à la table reunions";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        $success[] = "Colonne 'decisions' existe déjà";
    } else {
        $errors[] = "Erreur decisions: " . $e->getMessage();
    }
}

try {
    $db->query("ALTER TABLE `reunions` ADD COLUMN `actions_suivre` TEXT NULL");
    $success[] = "Colonne 'actions_suivre' ajoutée à la table reunions";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        $success[] = "Colonne 'actions_suivre' existe déjà";
    } else {
        $errors[] = "Erreur actions_suivre: " . $e->getMessage();
    }
}

try {
    $db->query("ALTER TABLE `reunions` ADD COLUMN `compte_rendu_par` INT NULL");
    $success[] = "Colonne 'compte_rendu_par' ajoutée à la table reunions";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        $success[] = "Colonne 'compte_rendu_par' existe déjà";
    } else {
        $errors[] = "Erreur compte_rendu_par: " . $e->getMessage();
    }
}

try {
    $db->query("ALTER TABLE `reunions` ADD COLUMN `compte_rendu_date` DATETIME NULL");
    $success[] = "Colonne 'compte_rendu_date' ajoutée à la table reunions";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        $success[] = "Colonne 'compte_rendu_date' existe déjà";
    } else {
        $errors[] = "Erreur compte_rendu_date: " . $e->getMessage();
    }
}

// 2. Ajouter date_modification aux tables
try {
    $db->query("ALTER TABLE `reunions` ADD COLUMN `date_modification` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    $success[] = "Colonne 'date_modification' ajoutée à la table reunions";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        $success[] = "Colonne 'date_modification' existe déjà dans reunions";
    } else {
        $errors[] = "Erreur date_modification reunions: " . $e->getMessage();
    }
}

try {
    $db->query("ALTER TABLE `taches` ADD COLUMN `date_modification` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    $success[] = "Colonne 'date_modification' ajoutée à la table taches";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        $success[] = "Colonne 'date_modification' existe déjà dans taches";
    } else {
        $errors[] = "Erreur date_modification taches: " . $e->getMessage();
    }
}

try {
    $db->query("ALTER TABLE `users` ADD COLUMN `date_modification` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    $success[] = "Colonne 'date_modification' ajoutée à la table users";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        $success[] = "Colonne 'date_modification' existe déjà dans users";
    } else {
        $errors[] = "Erreur date_modification users: " . $e->getMessage();
    }
}

// 3. Ajouter la colonne valide_par à la table taches
try {
    $db->query("ALTER TABLE `taches` ADD COLUMN `valide_par` INT NULL");
    $success[] = "Colonne 'valide_par' ajoutée à la table taches";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        $success[] = "Colonne 'valide_par' existe déjà dans taches";
    } else {
        $errors[] = "Erreur valide_par: " . $e->getMessage();
    }
}

// 4. Créer la table des pièces jointes si elle n'existe pas
try {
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
    $success[] = "Table 'taches_pieces_jointes' créée ou existe déjà";
} catch (Exception $e) {
    $errors[] = "Erreur table taches_pieces_jointes: " . $e->getMessage();
}

// 4. Créer le dossier pour les pièces jointes
$upload_dir = UPLOAD_PATH . 'taches/pieces_jointes/';
if (!is_dir($upload_dir)) {
    if (mkdir($upload_dir, 0755, true)) {
        $success[] = "Dossier 'uploads/taches/pieces_jointes/' créé";
    } else {
        $errors[] = "Impossible de créer le dossier uploads/taches/pieces_jointes/";
    }
} else {
    $success[] = "Dossier 'uploads/taches/pieces_jointes/' existe déjà";
}

// Afficher les résultats
echo "<h3>Résultats de l'installation</h3>";

if (!empty($success)) {
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin-bottom: 15px;'>";
    echo "<h4 style='color: #155724;'>✅ Succès</h4><ul>";
    foreach ($success as $msg) {
        echo "<li>$msg</li>";
    }
    echo "</ul></div>";
}

if (!empty($errors)) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin-bottom: 15px;'>";
    echo "<h4 style='color: #721c24;'>❌ Erreurs</h4><ul>";
    foreach ($errors as $msg) {
        echo "<li>$msg</li>";
    }
    echo "</ul></div>";
}

echo "<h3>Fonctionnalités installées</h3>";
echo "<ul>";
echo "<li>✅ <strong>Comptes rendus de réunions</strong> - Admin et responsable peuvent créer des comptes rendus</li>";
echo "<li>✅ <strong>Pièces jointes aux tâches</strong> - Upload de fichiers PDF, Word, Excel, etc.</li>";
echo "<li>✅ <strong>Actualisation automatique</strong> - Les pages se mettent à jour automatiquement</li>";
echo "<li>✅ <strong>Progression automatique</strong> - Les tâches à 100% sont marquées terminées</li>";
echo "</ul>";

echo "<hr>";
echo "<p><a href='index.php' class='btn btn-primary'>Retour à l'accueil</a></p>";
?>
