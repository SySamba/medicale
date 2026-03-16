<?php
require_once 'config/config.php';
requireLogin();

if (!hasRole('administrateur')) {
    die('Accès non autorisé. Seuls les administrateurs peuvent installer les nouvelles fonctionnalités.');
}

$page_title = 'Installation des nouvelles fonctionnalités';
$db = new Database();
$messages = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {
    try {
        $sql_file = __DIR__ . '/database/add_chat_absences.sql';
        
        if (!file_exists($sql_file)) {
            throw new Exception("Fichier SQL introuvable: $sql_file");
        }
        
        $sql = file_get_contents($sql_file);
        
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            function($stmt) {
                return !empty($stmt) && 
                       !preg_match('/^--/', $stmt) && 
                       !preg_match('/^\/\*/', $stmt);
            }
        );
        
        foreach ($statements as $statement) {
            if (trim($statement)) {
                try {
                    $db->query($statement);
                    $messages[] = "✓ Requête exécutée avec succès";
                } catch (Exception $e) {
                    if (strpos($e->getMessage(), 'already exists') !== false) {
                        $messages[] = "⚠ Table déjà existante (ignoré)";
                    } else {
                        throw $e;
                    }
                }
            }
        }
        
        $messages[] = "<strong>✓ Installation terminée avec succès!</strong>";
        $messages[] = "Les nouvelles fonctionnalités sont maintenant disponibles:";
        $messages[] = "- Discussions (type Slack)";
        $messages[] = "- Gestion des absences et retards";
        
    } catch (Exception $e) {
        $errors[] = "Erreur lors de l'installation: " . $e->getMessage();
    }
}

$tables_to_check = [
    'chat_channels' => 'Canaux de discussion',
    'chat_channel_members' => 'Membres des canaux',
    'chat_messages' => 'Messages',
    'chat_reactions' => 'Réactions aux messages',
    'absences' => 'Absences',
    'retards' => 'Retards',
    'presences' => 'Présences quotidiennes'
];

$existing_tables = [];
foreach ($tables_to_check as $table => $description) {
    try {
        $result = $db->query("SHOW TABLES LIKE '$table'")->fetch();
        $existing_tables[$table] = $result ? true : false;
    } catch (Exception $e) {
        $existing_tables[$table] = false;
    }
}

include 'includes/header.php';
?>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-12">
                <h1 class="m-0"><i class="fas fa-download"></i> Installation des nouvelles fonctionnalités</h1>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <?php if (!empty($messages)): ?>
            <div class="alert alert-success">
                <h5><i class="fas fa-check-circle"></i> Installation réussie</h5>
                <ul class="mb-0">
                    <?php foreach ($messages as $msg): ?>
                        <li><?php echo $msg; ?></li>
                    <?php endforeach; ?>
                </ul>
                <hr>
                <p class="mb-0">
                    <a href="discussions.php" class="btn btn-success btn-sm">
                        <i class="fas fa-comments"></i> Accéder aux Discussions
                    </a>
                    <a href="absences.php" class="btn btn-primary btn-sm">
                        <i class="fas fa-calendar-times"></i> Accéder aux Absences & Retards
                    </a>
                </p>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <h5><i class="fas fa-exclamation-triangle"></i> Erreurs</h5>
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-info-circle"></i> Nouvelles fonctionnalités</h3>
                    </div>
                    <div class="card-body">
                        <h5><i class="fas fa-comments text-success"></i> Système de discussions (type Slack)</h5>
                        <ul>
                            <li>Canaux de discussion publics et privés</li>
                            <li>Messages en temps réel</li>
                            <li>Gestion des membres par canal</li>
                            <li>Notifications de nouveaux messages</li>
                        </ul>
                        
                        <hr>
                        
                        <h5><i class="fas fa-calendar-times text-danger"></i> Gestion des absences et retards</h5>
                        <ul>
                            <li>Demandes d'absence (congé, maladie, formation, autre)</li>
                            <li>Système d'approbation pour les responsables</li>
                            <li>Enregistrement des retards avec durée et justification</li>
                            <li>Statistiques et rapports</li>
                            <li>Suivi des présences quotidiennes</li>
                        </ul>
                        
                        <hr>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-lightbulb"></i> <strong>Note:</strong> Cette installation va créer les tables nécessaires dans votre base de données et insérer des canaux de discussion par défaut.
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-database"></i> État des tables</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Table</th>
                                    <th>État</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tables_to_check as $table => $description): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($description); ?></td>
                                        <td>
                                            <?php if ($existing_tables[$table]): ?>
                                                <span class="badge badge-success"><i class="fas fa-check"></i> Installée</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning"><i class="fas fa-times"></i> Non installée</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header bg-primary">
                        <h3 class="card-title"><i class="fas fa-play"></i> Installation</h3>
                    </div>
                    <div class="card-body">
                        <?php 
                        $all_installed = !in_array(false, $existing_tables);
                        if ($all_installed): 
                        ?>
                            <div class="alert alert-success mb-0">
                                <i class="fas fa-check-circle"></i> Toutes les tables sont déjà installées!
                            </div>
                        <?php else: ?>
                            <p>Cliquez sur le bouton ci-dessous pour installer les nouvelles fonctionnalités.</p>
                            <form method="POST">
                                <button type="submit" name="install" class="btn btn-primary btn-block">
                                    <i class="fas fa-download"></i> Installer maintenant
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
