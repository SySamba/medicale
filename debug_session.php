<?php
session_start();

echo "<h2>Informations de Session</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h2>Vérification de la connexion</h2>";
if (isset($_SESSION['user_id'])) {
    echo "✅ Utilisateur connecté<br>";
    echo "ID: " . $_SESSION['user_id'] . "<br>";
    echo "Nom: " . ($_SESSION['nom'] ?? 'NON DÉFINI') . "<br>";
    echo "Prénom: " . ($_SESSION['prenom'] ?? 'NON DÉFINI') . "<br>";
    echo "Email: " . ($_SESSION['email'] ?? 'NON DÉFINI') . "<br>";
    echo "Rôle: " . ($_SESSION['role'] ?? 'NON DÉFINI') . "<br>";
} else {
    echo "❌ Aucun utilisateur connecté<br>";
}

echo "<h2>Vérification de la base de données</h2>";
require_once 'config/database.php';
$db = new Database();

try {
    $users = $db->query("SELECT id, nom, prenom, email, role, statut FROM users")->fetchAll();
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Nom</th><th>Prénom</th><th>Email</th><th>Rôle</th><th>Statut</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . $user['nom'] . "</td>";
        echo "<td>" . $user['prenom'] . "</td>";
        echo "<td>" . $user['email'] . "</td>";
        echo "<td><strong>" . $user['role'] . "</strong></td>";
        echo "<td>" . $user['statut'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "Erreur: " . $e->getMessage();
}

echo "<h2>Test des permissions</h2>";
if (isset($_SESSION['role'])) {
    require_once 'config/config.php';
    
    echo "Rôle actuel: <strong>" . $_SESSION['role'] . "</strong><br><br>";
    
    $permissions_to_test = [
        'all',
        'manage_users',
        'view_all_tasks',
        'create_tasks',
        'view_all_meetings',
        'view_all_absences',
        'view_formations',
        'view_discussions'
    ];
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Permission</th><th>Résultat</th></tr>";
    foreach ($permissions_to_test as $perm) {
        $has = hasPermission($perm);
        echo "<tr>";
        echo "<td>" . $perm . "</td>";
        echo "<td>" . ($has ? "✅ OUI" : "❌ NON") . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<hr>";
echo "<a href='index.php'>Retour à l'accueil</a> | ";
echo "<a href='logout.php'>Se déconnecter</a>";
?>
