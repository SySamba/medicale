<?php
require_once 'config/config.php';
requireLogin();

if (!hasRole('administrateur')) {
    die("Accès refusé. Seuls les administrateurs peuvent exécuter ce script.");
}

$db = new Database();

echo "<h2>Script de correction des rôles</h2>";

// Vérifier les rôles actuels
echo "<h3>Rôles actuels dans la base de données :</h3>";
$users = $db->query("SELECT id, nom, prenom, email, role FROM users")->fetchAll();

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Nom</th><th>Prénom</th><th>Email</th><th>Rôle actuel</th></tr>";
foreach ($users as $user) {
    echo "<tr>";
    echo "<td>" . $user['id'] . "</td>";
    echo "<td>" . $user['nom'] . "</td>";
    echo "<td>" . $user['prenom'] . "</td>";
    echo "<td>" . $user['email'] . "</td>";
    echo "<td><strong>" . $user['role'] . "</strong></td>";
    echo "</tr>";
}
echo "</table>";

// Formulaire de correction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fix_roles'])) {
    echo "<h3>Correction en cours...</h3>";
    
    foreach ($_POST['user_role'] as $user_id => $new_role) {
        if (in_array($new_role, ['administrateur', 'responsable', 'employe'])) {
            $db->query("UPDATE users SET role = ? WHERE id = ?", [$new_role, $user_id]);
            echo "✅ Utilisateur ID $user_id : rôle mis à jour vers '$new_role'<br>";
        }
    }
    
    echo "<br><strong>✅ Correction terminée!</strong><br>";
    echo "<a href='logout.php'>Se déconnecter et se reconnecter</a> pour appliquer les changements<br>";
    echo "<a href='fix_roles.php'>Rafraîchir cette page</a><br>";
} else {
    ?>
    <h3>Modifier les rôles :</h3>
    <form method="POST">
        <table border='1' cellpadding='5'>
            <tr>
                <th>Utilisateur</th>
                <th>Rôle actuel</th>
                <th>Nouveau rôle</th>
            </tr>
            <?php foreach ($users as $user): ?>
            <tr>
                <td><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></td>
                <td><?php echo htmlspecialchars($user['role']); ?></td>
                <td>
                    <select name="user_role[<?php echo $user['id']; ?>]">
                        <option value="administrateur" <?php echo $user['role'] === 'administrateur' ? 'selected' : ''; ?>>Administrateur</option>
                        <option value="responsable" <?php echo $user['role'] === 'responsable' ? 'selected' : ''; ?>>Responsable</option>
                        <option value="employe" <?php echo $user['role'] === 'employe' ? 'selected' : ''; ?>>Employé</option>
                    </select>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <br>
        <button type="submit" name="fix_roles" style="padding: 10px 20px; background: #7AC143; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 16px;">
            Appliquer les corrections
        </button>
    </form>
    <?php
}

echo "<hr>";
echo "<h3>Instructions :</h3>";
echo "<ol>";
echo "<li>Vérifiez que chaque utilisateur a le bon rôle (administrateur, responsable, ou employe)</li>";
echo "<li>Modifiez les rôles si nécessaire</li>";
echo "<li>Cliquez sur 'Appliquer les corrections'</li>";
echo "<li><strong>IMPORTANT :</strong> Déconnectez-vous et reconnectez-vous pour que les changements prennent effet</li>";
echo "</ol>";

echo "<hr>";
echo "<a href='debug_session.php'>Voir les informations de session</a> | ";
echo "<a href='index.php'>Retour à l'accueil</a>";
?>
