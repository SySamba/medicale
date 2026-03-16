<?php
require_once 'config/config.php';

echo "<h2>Test de connexion - Diagnostic</h2>";

$db = new Database();

// Test 1: Vérifier les utilisateurs dans la base
echo "<h3>1. Utilisateurs dans la base de données :</h3>";
$users = $db->query("SELECT id, nom, prenom, email, role, statut FROM users")->fetchAll();

if (empty($users)) {
    echo "<p style='color: red;'><strong>❌ PROBLÈME : Aucun utilisateur dans la base de données!</strong></p>";
    echo "<p>Vous devez d'abord importer le fichier <code>database/update_users.sql</code></p>";
} else {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Nom</th><th>Prénom</th><th>Email</th><th>Rôle</th><th>Statut</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['nom']}</td>";
        echo "<td>{$user['prenom']}</td>";
        echo "<td>{$user['email']}</td>";
        echo "<td>{$user['role']}</td>";
        echo "<td>{$user['statut']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test 2: Vérifier un utilisateur spécifique
echo "<h3>2. Test de l'utilisateur diop@medical-distribution.com :</h3>";
$test_email = 'diop@medical-distribution.com';
$user = $db->query("SELECT * FROM users WHERE email = ?", [$test_email])->fetch();

if (!$user) {
    echo "<p style='color: red;'><strong>❌ Utilisateur non trouvé avec email: $test_email</strong></p>";
} else {
    echo "<p style='color: green;'><strong>✓ Utilisateur trouvé :</strong></p>";
    echo "<ul>";
    echo "<li>ID: {$user['id']}</li>";
    echo "<li>Nom: {$user['nom']} {$user['prenom']}</li>";
    echo "<li>Email: {$user['email']}</li>";
    echo "<li>Rôle: {$user['role']}</li>";
    echo "<li>Statut: {$user['statut']}</li>";
    echo "<li>Hash du mot de passe: " . substr($user['password'], 0, 30) . "...</li>";
    echo "</ul>";
    
    // Test 3: Vérifier le mot de passe
    echo "<h3>3. Test de vérification du mot de passe :</h3>";
    $test_password = 'password123';
    
    if (password_verify($test_password, $user['password'])) {
        echo "<p style='color: green;'><strong>✓ Le mot de passe 'password123' est CORRECT!</strong></p>";
    } else {
        echo "<p style='color: red;'><strong>❌ Le mot de passe 'password123' ne correspond PAS!</strong></p>";
        echo "<p>Hash actuel: {$user['password']}</p>";
        echo "<p>Hash attendu pour 'password123': " . password_hash('password123', PASSWORD_DEFAULT) . "</p>";
    }
}

// Test 4: Vérifier la requête de login
echo "<h3>4. Test de la requête de login :</h3>";
$stmt = $db->query(
    "SELECT * FROM users WHERE email = ? AND statut = 'actif'",
    [$test_email]
);
$login_user = $stmt->fetch();

if (!$login_user) {
    echo "<p style='color: red;'><strong>❌ La requête de login ne retourne aucun utilisateur!</strong></p>";
    echo "<p>Vérifiez que le statut est 'actif'</p>";
} else {
    echo "<p style='color: green;'><strong>✓ La requête de login fonctionne!</strong></p>";
}

echo "<hr>";
echo "<h3>Résumé :</h3>";
if (!empty($users) && $user && password_verify('password123', $user['password']) && $login_user) {
    echo "<p style='color: green; font-size: 18px;'><strong>✓ Tout semble correct! La connexion devrait fonctionner.</strong></p>";
    echo "<p><a href='login.php' style='padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;'>Aller à la page de connexion</a></p>";
} else {
    echo "<p style='color: red; font-size: 18px;'><strong>❌ Il y a un problème. Voir les détails ci-dessus.</strong></p>";
}
?>
