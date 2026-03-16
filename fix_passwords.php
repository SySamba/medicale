<?php
require_once 'config/config.php';

$db = new Database();

$password = 'password123';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Nouveau hash généré pour 'password123': $hash<br><br>";

$users = [
    'diop@medical-distribution.com',
    'ndiaye@medical-distribution.com',
    'maimouna.ndiaye@medical-distribution.com',
    'mme.diop@medical-distribution.com',
    'faty.samb@medical-distribution.com',
    'albar.diaw@medical-distribution.com',
    'pierre.tendeng@medical-distribution.com',
    'latir.diouf@medical-distribution.com'
];

foreach ($users as $email) {
    $result = $db->query("UPDATE users SET password = ? WHERE email = ?", [$hash, $email]);
    echo "✓ Mot de passe mis à jour pour: $email<br>";
}

// Mettre à jour tous les autres utilisateurs aussi
$db->query("UPDATE users SET password = ?", [$hash]);
echo "<br>✓ Tous les utilisateurs ont été mis à jour<br>";

echo "<br><strong style='color: green;'>Tous les mots de passe ont été réinitialisés à 'password123'</strong><br>";
echo "<br><a href='login.php'>Aller à la page de connexion</a>";
?>
