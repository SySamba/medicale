<?php
require_once 'config/config.php';
requireLogin();

if (!hasPermission('all')) {
    die('Accès refusé');
}

// Connexion PDO directe
try {
    $pdo = new PDO('mysql:host=localhost;dbname=aboraboramedical;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion: " . $e->getMessage());
}

$message = '';

// Si on veut forcer une tâche en validation
if (isset($_GET['force_validation']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("UPDATE taches SET statut = 'en_validation', pourcentage_avancement = 100 WHERE id = ?");
        $stmt->execute([$id]);
        $rowCount = $stmt->rowCount();
        $message = "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>✅ Tâche $id mise en validation! (Lignes affectées: $rowCount)</div>";
    } catch (PDOException $e) {
        $message = "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border-radius: 5px;'>❌ Erreur: " . $e->getMessage() . "</div>";
    }
}

// Si on veut corriger les statuts vides
if (isset($_GET['fix_empty'])) {
    $pdo->exec("UPDATE taches SET statut = 'a_faire' WHERE statut IS NULL OR statut = ''");
    $message = "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>✅ Statuts vides corrigés!</div>";
}

echo $message;

$db = new Database();

// Afficher toutes les tâches avec leur statut
echo "<h2>Toutes les tâches dans la base de données:</h2>";
$taches = $db->query("SELECT id, titre, statut, pourcentage_avancement, assigne_a FROM taches ORDER BY id DESC")->fetchAll();

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Titre</th><th>Statut</th><th>Progression</th><th>Assigné à</th></tr>";
foreach ($taches as $t) {
    $bg = $t['statut'] === 'en_validation' ? 'background: yellow;' : '';
    echo "<tr style='$bg'>";
    echo "<td>{$t['id']}</td>";
    echo "<td>{$t['titre']}</td>";
    echo "<td><strong>{$t['statut']}</strong></td>";
    echo "<td>{$t['pourcentage_avancement']}%</td>";
    echo "<td>{$t['assigne_a']}</td>";
    echo "</tr>";
}
echo "</table>";

// Compter les tâches en validation
$count = $db->query("SELECT COUNT(*) as total FROM taches WHERE statut = 'en_validation'")->fetch();
echo "<p><strong>Nombre de tâches en validation: {$count['total']}</strong></p>";

// Si on veut forcer une tâche en validation pour test
if (isset($_GET['force_validation']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $db->query("UPDATE taches SET statut = 'en_validation', pourcentage_avancement = 100 WHERE id = ?", [$id]);
    echo "<p style='color: green;'>Tâche $id mise en validation!</p>";
    echo "<a href='fix_validation_tasks.php'>Rafraîchir</a>";
}

echo "<h3>Actions:</h3>";
foreach ($taches as $t) {
    if ($t['statut'] !== 'en_validation' && $t['statut'] !== 'termine') {
        echo "<a href='?force_validation=1&id={$t['id']}'>Mettre tâche '{$t['titre']}' en validation</a><br>";
    }
}

echo "<br><br><a href='taches.php'>Retour aux tâches</a>";
?>
