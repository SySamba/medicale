<?php
require_once 'config/config.php';
requireLogin();

if (!hasRole('administrateur')) {
    setFlashMessage('Accès non autorisé', 'error');
    redirect('index.php');
}

$page_title = 'Gestion des utilisateurs';
$db = new Database();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'create') {
        $nom = sanitize($_POST['nom']);
        $prenom = sanitize($_POST['prenom']);
        $email = sanitize($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = sanitize($_POST['role']);
        $telephone = sanitize($_POST['telephone']);
        
        $existing = $db->query("SELECT id FROM users WHERE email = ?", [$email])->fetch();
        
        if ($existing) {
            setFlashMessage('Cet email est déjà utilisé', 'error');
        } else {
            $db->query(
                "INSERT INTO users (nom, prenom, email, password, role, telephone) VALUES (?, ?, ?, ?, ?, ?)",
                [$nom, $prenom, $email, $password, $role, $telephone]
            );
            
            setFlashMessage('Utilisateur créé avec succès', 'success');
        }
        
        redirect('utilisateurs.php');
    }
    
    if ($action === 'update') {
        $user_id = (int)$_POST['user_id'];
        $nom = sanitize($_POST['nom']);
        $prenom = sanitize($_POST['prenom']);
        $email = sanitize($_POST['email']);
        $role = sanitize($_POST['role']);
        $telephone = sanitize($_POST['telephone']);
        $statut = sanitize($_POST['statut']);
        
        $sql = "UPDATE users SET nom = ?, prenom = ?, email = ?, role = ?, telephone = ?, statut = ? WHERE id = ?";
        $params = [$nom, $prenom, $email, $role, $telephone, $statut, $user_id];
        
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $sql = "UPDATE users SET nom = ?, prenom = ?, email = ?, password = ?, role = ?, telephone = ?, statut = ? WHERE id = ?";
            $params = [$nom, $prenom, $email, $password, $role, $telephone, $statut, $user_id];
        }
        
        $db->query($sql, $params);
        
        setFlashMessage('Utilisateur mis à jour', 'success');
        redirect('utilisateurs.php');
    }
    
    if ($action === 'delete') {
        $user_id = (int)$_POST['user_id'];
        
        if ($user_id == $_SESSION['user_id']) {
            setFlashMessage('Vous ne pouvez pas supprimer votre propre compte', 'error');
        } else {
            $db->query("UPDATE users SET statut = 'inactif' WHERE id = ?", [$user_id]);
            setFlashMessage('Utilisateur désactivé', 'success');
        }
        
        redirect('utilisateurs.php');
    }
}

$search = $_GET['search'] ?? '';
$filter_role = $_GET['role'] ?? '';
$filter_statut = $_GET['statut'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

$user_detail = null;
if (isset($_GET['id'])) {
    $user_id = (int)$_GET['id'];
    $user_detail = $db->query("SELECT * FROM users WHERE id = ?", [$user_id])->fetch();
    
    if ($user_detail) {
        $user_stats = [
            'taches_total' => $db->query("SELECT COUNT(*) as count FROM taches WHERE assigne_a = ?", [$user_id])->fetch()['count'],
            'taches_terminees' => $db->query("SELECT COUNT(*) as count FROM taches WHERE assigne_a = ? AND statut = 'termine'", [$user_id])->fetch()['count'],
            'taches_en_cours' => $db->query("SELECT COUNT(*) as count FROM taches WHERE assigne_a = ? AND statut = 'en_cours'", [$user_id])->fetch()['count'],
            'reunions' => $db->query("SELECT COUNT(DISTINCT reunion_id) as count FROM reunion_participants WHERE user_id = ?", [$user_id])->fetch()['count'],
            'formations' => $db->query("SELECT COUNT(*) as count FROM formation_participants WHERE user_id = ?", [$user_id])->fetch()['count']
        ];
        
        $competences = $db->query("
            SELECT c.nom, c.categorie, uc.niveau, uc.date_acquisition
            FROM user_competences uc
            INNER JOIN competences c ON uc.competence_id = c.id
            WHERE uc.user_id = ?
            ORDER BY c.categorie, c.nom
        ", [$user_id])->fetchAll();
        
        $historique_connexions = $db->query("
            SELECT * FROM connexion_historique 
            WHERE user_id = ? 
            ORDER BY date_connexion DESC 
            LIMIT 10
        ", [$user_id])->fetchAll();
    }
}

$where_conditions = [];
$params = [];
$count_params = [];

if ($search) {
    $where_conditions[] = "(u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $count_params[] = $search_term;
    $count_params[] = $search_term;
    $count_params[] = $search_term;
}

if ($filter_role) {
    $where_conditions[] = "u.role = ?";
    $params[] = $filter_role;
    $count_params[] = $filter_role;
}

if ($filter_statut) {
    $where_conditions[] = "u.statut = ?";
    $params[] = $filter_statut;
    $count_params[] = $filter_statut;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$total_result = $db->query("SELECT COUNT(*) as total FROM users u $where_clause", $count_params)->fetch();
$total_users = $total_result['total'];
$total_pages = ceil($total_users / $per_page);

$users = $db->query("
    SELECT u.*,
           (SELECT COUNT(*) FROM taches WHERE assigne_a = u.id) as nb_taches,
           (SELECT COUNT(*) FROM taches WHERE assigne_a = u.id AND statut = 'termine') as nb_taches_terminees
    FROM users u
    $where_clause
    ORDER BY u.nom, u.prenom
    LIMIT $per_page OFFSET $offset
", $params)->fetchAll();

include 'includes/header.php';
?>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Gestion des utilisateurs</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                    <li class="breadcrumb-item active">Utilisateurs</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <?php if (!$user_detail): ?>
            <div class="row mb-3">
                <div class="col-md-12">
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createUserModal">
                        <i class="fas fa-plus"></i> Nouvel utilisateur
                    </button>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <form method="GET" id="filterForm" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Recherche</label>
                            <input type="text" name="search" class="form-control auto-filter" placeholder="Nom, email..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Rôle</label>
                            <select name="role" class="form-control auto-filter">
                                <option value="">Tous</option>
                                <option value="administrateur" <?php echo $filter_role === 'administrateur' ? 'selected' : ''; ?>>Administrateur</option>
                                <option value="responsable" <?php echo $filter_role === 'responsable' ? 'selected' : ''; ?>>Responsable</option>
                                <option value="employe" <?php echo $filter_role === 'employe' ? 'selected' : ''; ?>>Employé</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Statut</label>
                            <select name="statut" class="form-control auto-filter">
                                <option value="">Tous</option>
                                <option value="actif" <?php echo $filter_statut === 'actif' ? 'selected' : ''; ?>>Actif</option>
                                <option value="inactif" <?php echo $filter_statut === 'inactif' ? 'selected' : ''; ?>>Inactif</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <a href="utilisateurs.php" class="btn btn-secondary w-100">
                                <i class="fas fa-times"></i> Réinitialiser
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-users"></i> Liste des utilisateurs (<?php echo $total_users; ?>)</h3>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Nom</th>
                                            <th>Email</th>
                                            <th>Rôle</th>
                                            <th>Téléphone</th>
                                            <th>Tâches</th>
                                            <th>Statut</th>
                                            <th>Dernière connexion</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></strong>
                                                </td>
                                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                <td>
                                                    <span class="badge badge-<?php 
                                                        echo $user['role'] === 'administrateur' ? 'danger' : 
                                                            ($user['role'] === 'responsable' ? 'warning' : 'info'); 
                                                    ?>">
                                                        <?php echo ucfirst($user['role']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($user['telephone']); ?></td>
                                                <td>
                                                    <span class="badge badge-primary"><?php echo $user['nb_taches']; ?></span>
                                                    <small class="text-muted">(<?php echo $user['nb_taches_terminees']; ?> terminées)</small>
                                                </td>
                                                <td>
                                                    <span class="status-indicator <?php echo $user['statut'] === 'actif' ? 'active' : 'inactive'; ?>"></span>
                                                    <?php echo ucfirst($user['statut']); ?>
                                                </td>
                                                <td>
                                                    <?php 
                                                    if ($user['derniere_connexion']) {
                                                        $date = new DateTime($user['derniere_connexion']);
                                                        echo $date->format('d/m/Y H:i');
                                                    } else {
                                                        echo '-';
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <a href="?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-info">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <button class="btn btn-sm btn-primary" onclick="editUser(<?php echo $user['id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                        <button class="btn btn-sm btn-danger" onclick="deleteUser(<?php echo $user['id']; ?>)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($total_pages > 1): ?>
                    <nav>
                        <ul class="pagination justify-content-center mt-3">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo $search; ?>&role=<?php echo $filter_role; ?>&statut=<?php echo $filter_statut; ?>">Précédent</a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo $search; ?>&role=<?php echo $filter_role; ?>&statut=<?php echo $filter_statut; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo $search; ?>&role=<?php echo $filter_role; ?>&statut=<?php echo $filter_statut; ?>">Suivant</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="row mb-3">
                <div class="col-md-12">
                    <a href="utilisateurs.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour à la liste
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="card card-primary card-outline">
                        <div class="card-body box-profile">
                            <div class="text-center">
                                <div class="user-avatar mx-auto mb-3" style="width: 100px; height: 100px; background-color: #7AC143; color: white; display: flex; align-items: center; justify-content: center; border-radius: 50%; font-size: 40px;">
                                    <?php echo strtoupper(substr($user_detail['prenom'], 0, 1) . substr($user_detail['nom'], 0, 1)); ?>
                                </div>
                            </div>

                            <h3 class="profile-username text-center">
                                <?php echo htmlspecialchars($user_detail['prenom'] . ' ' . $user_detail['nom']); ?>
                            </h3>

                            <p class="text-muted text-center">
                                <span class="badge badge-<?php 
                                    echo $user_detail['role'] === 'administrateur' ? 'danger' : 
                                        ($user_detail['role'] === 'responsable' ? 'warning' : 'info'); 
                                ?>">
                                    <?php echo ucfirst($user_detail['role']); ?>
                                </span>
                            </p>

                            <ul class="list-group list-group-unbordered mb-3">
                                <li class="list-group-item">
                                    <b>Email</b> <a class="float-right"><?php echo htmlspecialchars($user_detail['email']); ?></a>
                                </li>
                                <li class="list-group-item">
                                    <b>Téléphone</b> <a class="float-right"><?php echo htmlspecialchars($user_detail['telephone']); ?></a>
                                </li>
                                <?php if ($user_detail['telephone']): ?>
                                <li class="list-group-item">
                                    <b>Téléphone</b> <a class="float-right"><?php echo htmlspecialchars($user_detail['telephone']); ?></a>
                                </li>
                                <?php endif; ?>
                                <li class="list-group-item">
                                    <b>Statut</b> 
                                    <a class="float-right">
                                        <span class="status-indicator <?php echo $user_detail['statut'] === 'actif' ? 'active' : 'inactive'; ?>"></span>
                                        <?php echo ucfirst($user_detail['statut']); ?>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-chart-bar"></i> Statistiques</h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-6 text-center">
                                    <div class="stat-item">
                                        <div class="stat-value"><?php echo $user_stats['taches_total']; ?></div>
                                        <div class="stat-label">Tâches totales</div>
                                    </div>
                                </div>
                                <div class="col-6 text-center">
                                    <div class="stat-item">
                                        <div class="stat-value"><?php echo $user_stats['taches_terminees']; ?></div>
                                        <div class="stat-label">Terminées</div>
                                    </div>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-6 text-center">
                                    <div class="stat-item">
                                        <div class="stat-value"><?php echo $user_stats['reunions']; ?></div>
                                        <div class="stat-label">Réunions</div>
                                    </div>
                                </div>
                                <div class="col-6 text-center">
                                    <div class="stat-item">
                                        <div class="stat-value"><?php echo $user_stats['formations']; ?></div>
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
                            <h3 class="card-title"><i class="fas fa-star"></i> Compétences</h3>
                        </div>
                        <div class="card-body">
                            <?php if (empty($competences)): ?>
                                <p class="text-muted text-center">Aucune compétence enregistrée</p>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($competences as $comp): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="border rounded p-3">
                                                <h6><?php echo htmlspecialchars($comp['nom']); ?></h6>
                                                <p class="mb-1">
                                                    <span class="badge badge-secondary"><?php echo ucfirst($comp['categorie']); ?></span>
                                                    <span class="badge badge-<?php 
                                                        echo $comp['niveau'] === 'expert' ? 'success' : 
                                                            ($comp['niveau'] === 'avance' ? 'primary' : 
                                                            ($comp['niveau'] === 'intermediaire' ? 'info' : 'secondary')); 
                                                    ?>">
                                                        <?php echo ucfirst($comp['niveau']); ?>
                                                    </span>
                                                </p>
                                                <?php if ($comp['date_acquisition']): ?>
                                                    <small class="text-muted">
                                                        Acquis le <?php echo date('d/m/Y', strtotime($comp['date_acquisition'])); ?>
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-history"></i> Historique des connexions</h3>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Adresse IP</th>
                                        <th>Navigateur</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($historique_connexions)): ?>
                                        <tr>
                                            <td colspan="3" class="text-center text-muted">Aucune connexion enregistrée</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($historique_connexions as $connexion): ?>
                                            <tr>
                                                <td>
                                                    <?php 
                                                    $date = new DateTime($connexion['date_connexion']);
                                                    echo $date->format('d/m/Y H:i:s');
                                                    ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($connexion['ip_address']); ?></td>
                                                <td>
                                                    <small><?php echo htmlspecialchars(substr($connexion['user_agent'], 0, 50)) . '...'; ?></small>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus"></i> Nouvel utilisateur</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Prénom *</label>
                                <input type="text" name="prenom" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nom *</label>
                                <input type="text" name="nom" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Mot de passe *</label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Rôle *</label>
                                <select name="role" class="form-control" required>
                                    <option value="employe">Employé</option>
                                    <option value="responsable">Responsable</option>
                                    <option value="administrateur">Administrateur</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Téléphone</label>
                                <input type="tel" name="telephone" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer l'utilisateur</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit"></i> Modifier l'utilisateur</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="editUserForm">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Prénom *</label>
                                <input type="text" name="prenom" id="edit_prenom" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nom *</label>
                                <input type="text" name="nom" id="edit_nom" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Nouveau mot de passe (laisser vide pour ne pas changer)</label>
                        <input type="password" name="password" class="form-control" minlength="6">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Rôle *</label>
                                <select name="role" id="edit_role" class="form-control" required>
                                    <option value="employe">Employé</option>
                                    <option value="responsable">Responsable</option>
                                    <option value="administrateur">Administrateur</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Téléphone</label>
                                <input type="tel" name="telephone" id="edit_telephone" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Statut *</label>
                                <select name="statut" id="edit_statut" class="form-control" required>
                                    <option value="actif">Actif</option>
                                    <option value="inactif">Inactif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.auto-filter').forEach(element => {
    element.addEventListener('change', function() {
        document.getElementById('filterForm').submit();
    });
});

let searchTimeout;
document.querySelector('input[name="search"]').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        document.getElementById('filterForm').submit();
    }, 500);
});

const usersData = <?php echo json_encode($users); ?>;

function editUser(userId) {
    const user = usersData.find(u => u.id == userId);
    if (!user) return;
    
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_prenom').value = user.prenom;
    document.getElementById('edit_nom').value = user.nom;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_role').value = user.role;
    document.getElementById('edit_telephone').value = user.telephone || '';
    document.getElementById('edit_statut').value = user.statut;
    
    const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
    editModal.show();
}

function deleteUser(userId) {
    if (confirm('Êtes-vous sûr de vouloir désactiver cet utilisateur ?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="user_id" value="${userId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Actualisation automatique toutes les 10 secondes
setInterval(function() {
    fetch('api/check_updates.php?type=users')
        .then(response => response.json())
        .then(data => {
            if (data.hasUpdates) {
                location.reload();
            }
        })
        .catch(err => console.log('Auto-refresh error:', err));
}, 10000);
</script>

<?php include 'includes/footer.php'; ?>
