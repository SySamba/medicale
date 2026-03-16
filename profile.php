<?php
require_once 'config/config.php';
requireLogin();

$page_title = 'Mon profil';
$db = new Database();

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = sanitize($_POST['nom']);
    $prenom = sanitize($_POST['prenom']);
    $email = sanitize($_POST['email']);
    $telephone = sanitize($_POST['telephone']);
    
    $sql = "UPDATE users SET nom = ?, prenom = ?, email = ?, telephone = ? WHERE id = ?";
    $params = [$nom, $prenom, $email, $telephone, $user_id];
    
    if (!empty($_POST['current_password']) && !empty($_POST['new_password'])) {
        $user = $db->query("SELECT password FROM users WHERE id = ?", [$user_id])->fetch();
        
        if (password_verify($_POST['current_password'], $user['password'])) {
            $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            $sql = "UPDATE users SET nom = ?, prenom = ?, email = ?, telephone = ?, password = ? WHERE id = ?";
            $params = [$nom, $prenom, $email, $telephone, $new_password, $user_id];
            setFlashMessage('Profil et mot de passe mis à jour', 'success');
        } else {
            setFlashMessage('Mot de passe actuel incorrect', 'error');
            redirect('profile.php');
        }
    } else {
        setFlashMessage('Profil mis à jour', 'success');
    }
    
    $db->query($sql, $params);
    
    $_SESSION['nom'] = $nom;
    $_SESSION['prenom'] = $prenom;
    $_SESSION['email'] = $email;
    
    redirect('profile.php');
}

$user = $db->query("SELECT * FROM users WHERE id = ?", [$user_id])->fetch();

$stats = [
    'taches_total' => $db->query("SELECT COUNT(*) as count FROM taches WHERE assigne_a = ?", [$user_id])->fetch()['count'],
    'taches_terminees' => $db->query("SELECT COUNT(*) as count FROM taches WHERE assigne_a = ? AND statut = 'termine'", [$user_id])->fetch()['count'],
    'reunions' => $db->query("SELECT COUNT(DISTINCT reunion_id) as count FROM reunion_participants WHERE user_id = ?", [$user_id])->fetch()['count'],
    'formations' => $db->query("SELECT COUNT(*) as count FROM formation_participants WHERE user_id = ?", [$user_id])->fetch()['count']
];

include 'includes/header.php';
?>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Mon profil</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                    <li class="breadcrumb-item active">Profil</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-4">
                <div class="card card-primary card-outline">
                    <div class="card-body box-profile">
                        <div class="text-center">
                            <div class="user-avatar mx-auto mb-3" style="width: 100px; height: 100px; background-color: #7AC143; color: white; display: flex; align-items: center; justify-content: center; border-radius: 50%; font-size: 40px;">
                                <?php echo strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)); ?>
                            </div>
                        </div>

                        <h3 class="profile-username text-center">
                            <?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?>
                        </h3>

                        <p class="text-muted text-center">
                            <span class="badge badge-<?php 
                                echo $user['role'] === 'administrateur' ? 'danger' : 
                                    ($user['role'] === 'responsable' ? 'warning' : 'info'); 
                            ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </p>

                        <ul class="list-group list-group-unbordered mb-3">
                            <li class="list-group-item">
                                <b>Département</b> <a class="float-right"><?php echo htmlspecialchars($user['departement']); ?></a>
                            </li>
                            <li class="list-group-item">
                                <b>Membre depuis</b> 
                                <a class="float-right">
                                    <?php 
                                    $date = new DateTime($user['date_creation']);
                                    echo $date->format('d/m/Y');
                                    ?>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-bar"></i> Mes statistiques</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6 text-center">
                                <div class="stat-item">
                                    <div class="stat-value"><?php echo $stats['taches_total']; ?></div>
                                    <div class="stat-label">Tâches totales</div>
                                </div>
                            </div>
                            <div class="col-6 text-center">
                                <div class="stat-item">
                                    <div class="stat-value"><?php echo $stats['taches_terminees']; ?></div>
                                    <div class="stat-label">Terminées</div>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-6 text-center">
                                <div class="stat-item">
                                    <div class="stat-value"><?php echo $stats['reunions']; ?></div>
                                    <div class="stat-label">Réunions</div>
                                </div>
                            </div>
                            <div class="col-6 text-center">
                                <div class="stat-item">
                                    <div class="stat-value"><?php echo $stats['formations']; ?></div>
                                    <div class="stat-label">Formations</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-user-edit"></i> Modifier mes informations</h3>
                    </div>
                    <form method="POST">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Prénom</label>
                                        <input type="text" name="prenom" class="form-control" value="<?php echo htmlspecialchars($user['prenom']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Nom</label>
                                        <input type="text" name="nom" class="form-control" value="<?php echo htmlspecialchars($user['nom']); ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label>Téléphone</label>
                                <input type="tel" name="telephone" class="form-control" value="<?php echo htmlspecialchars($user['telephone'] ?? ''); ?>">
                            </div>

                            <hr>

                            <h5>Changer le mot de passe</h5>
                            <p class="text-muted">Laissez vide si vous ne souhaitez pas changer votre mot de passe</p>

                            <div class="form-group">
                                <label>Mot de passe actuel</label>
                                <input type="password" name="current_password" class="form-control">
                            </div>

                            <div class="form-group">
                                <label>Nouveau mot de passe</label>
                                <input type="password" name="new_password" class="form-control" minlength="6">
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer les modifications
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
