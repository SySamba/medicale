<?php
require_once 'config/config.php';
requireLogin();

$page_title = 'Gestion des formations';
$db = new Database();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$view = $_GET['view'] ?? 'list';
$filter_categorie = $_GET['categorie'] ?? '';
$filter_statut = $_GET['statut'] ?? '';
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'create' && hasPermission('manage_team')) {
        $titre = sanitize($_POST['titre']);
        $description = sanitize($_POST['description']);
        $categorie = sanitize($_POST['categorie']);
        $date_debut = sanitize($_POST['date_debut']);
        $date_fin = sanitize($_POST['date_fin']);
        $lieu = sanitize($_POST['lieu']);
        $formateur = sanitize($_POST['formateur']);
        $nombre_places = (int)$_POST['nombre_places'];
        
        $db->query(
            "INSERT INTO formations (titre, description, categorie, date_debut, date_fin, lieu, formateur, nombre_places, cree_par) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$titre, $description, $categorie, $date_debut, $date_fin, $lieu, $formateur, $nombre_places, $user_id]
        );
        
        setFlashMessage('Formation créée avec succès', 'success');
        redirect('formations.php');
    }
    
    if ($action === 'update' && hasPermission('manage_team')) {
        $formation_id = (int)$_POST['formation_id'];
        $titre = sanitize($_POST['titre']);
        $description = sanitize($_POST['description']);
        $categorie = sanitize($_POST['categorie']);
        $date_debut = sanitize($_POST['date_debut']);
        $date_fin = sanitize($_POST['date_fin']);
        $lieu = sanitize($_POST['lieu']);
        $formateur = sanitize($_POST['formateur']);
        $nombre_places = (int)$_POST['nombre_places'];
        $statut = sanitize($_POST['statut']);
        
        $db->query(
            "UPDATE formations SET titre = ?, description = ?, categorie = ?, date_debut = ?, date_fin = ?, lieu = ?, formateur = ?, nombre_places = ?, statut = ? WHERE id = ?",
            [$titre, $description, $categorie, $date_debut, $date_fin, $lieu, $formateur, $nombre_places, $statut, $formation_id]
        );
        
        setFlashMessage('Formation modifiée avec succès', 'success');
        redirect('formations.php');
    }
    
    if ($action === 'delete' && hasPermission('manage_team')) {
        $formation_id = (int)$_POST['formation_id'];
        $db->query("DELETE FROM formations WHERE id = ?", [$formation_id]);
        echo json_encode(['success' => true]);
        exit;
    }
    
    if ($action === 'inscription') {
        $formation_id = (int)$_POST['formation_id'];
        
        $formation = $db->query("SELECT * FROM formations WHERE id = ?", [$formation_id])->fetch();
        $nb_inscrits = $db->query("SELECT COUNT(*) as count FROM formation_participants WHERE formation_id = ?", [$formation_id])->fetch()['count'];
        
        if ($nb_inscrits < $formation['nombre_places']) {
            $existing = $db->query(
                "SELECT * FROM formation_participants WHERE formation_id = ? AND user_id = ?",
                [$formation_id, $user_id]
            )->fetch();
            
            if (!$existing) {
                $db->query(
                    "INSERT INTO formation_participants (formation_id, user_id) VALUES (?, ?)",
                    [$formation_id, $user_id]
                );
                
                setFlashMessage('Inscription réussie', 'success');
            } else {
                setFlashMessage('Vous êtes déjà inscrit à cette formation', 'warning');
            }
        } else {
            setFlashMessage('Formation complète', 'error');
        }
        
        redirect('formations.php');
    }
    
    if ($action === 'desinscription') {
        $formation_id = (int)$_POST['formation_id'];
        
        $db->query(
            "DELETE FROM formation_participants WHERE formation_id = ? AND user_id = ?",
            [$formation_id, $user_id]
        );
        
        setFlashMessage('Désinscription effectuée', 'success');
        redirect('formations.php');
    }
}

$where_conditions = [];
$params = [];
$count_params = [];

if ($filter_categorie) {
    $where_conditions[] = "f.categorie = ?";
    $params[] = $filter_categorie;
    $count_params[] = $filter_categorie;
}

if ($filter_statut) {
    $where_conditions[] = "f.statut = ?";
    $params[] = $filter_statut;
    $count_params[] = $filter_statut;
}

if ($search) {
    $where_conditions[] = "(f.titre LIKE ? OR f.description LIKE ? OR f.formateur LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $count_params[] = $search_term;
    $count_params[] = $search_term;
    $count_params[] = $search_term;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$total_result = $db->query("SELECT COUNT(*) as total FROM formations f $where_clause", $count_params)->fetch();
$total_formations = $total_result['total'];
$total_pages = ceil($total_formations / $per_page);

if ($view === 'list') {
    $formations = $db->query("
        SELECT f.*, 
               (SELECT COUNT(*) FROM formation_participants WHERE formation_id = f.id) as nb_inscrits,
               (SELECT COUNT(*) FROM formation_participants WHERE formation_id = f.id AND user_id = ?) as is_inscrit
        FROM formations f
        $where_clause
        ORDER BY f.date_debut DESC
        LIMIT $per_page OFFSET $offset
    ", array_merge([$user_id], $params))->fetchAll();
} else {
    $formations = $db->query("
        SELECT f.*, 
               (SELECT COUNT(*) FROM formation_participants WHERE formation_id = f.id) as nb_inscrits,
               (SELECT COUNT(*) FROM formation_participants WHERE formation_id = f.id AND user_id = ?) as is_inscrit
        FROM formations f
        $where_clause
        ORDER BY f.date_debut DESC
    ", array_merge([$user_id], $params))->fetchAll();
}

include 'includes/header.php';
?>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Gestion des formations</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                    <li class="breadcrumb-item active">Formations</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="btn-group" role="group">
                    <a href="?view=list" class="btn btn-<?php echo $view === 'list' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-list"></i> Liste
                    </a>
                    <a href="?view=calendar" class="btn btn-<?php echo $view === 'calendar' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-calendar"></i> Calendrier
                    </a>
                    <a href="?view=cards" class="btn btn-<?php echo $view === 'cards' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-th"></i> Cartes
                    </a>
                </div>
                
                <?php if (hasPermission('manage_team')): ?>
                <button type="button" class="btn btn-success float-right" data-bs-toggle="modal" data-bs-target="#createFormationModal">
                    <i class="fas fa-plus"></i> Nouvelle formation
                </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <form method="GET" id="filterForm" class="row g-3">
                    <input type="hidden" name="view" value="<?php echo htmlspecialchars($view); ?>">
                    
                    <div class="col-md-3">
                        <label class="form-label">Recherche</label>
                        <input type="text" name="search" class="form-control auto-filter" placeholder="Rechercher..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Catégorie</label>
                        <select name="categorie" class="form-control auto-filter">
                            <option value="">Toutes</option>
                            <option value="vente" <?php echo $filter_categorie === 'vente' ? 'selected' : ''; ?>>Vente</option>
                            <option value="management" <?php echo $filter_categorie === 'management' ? 'selected' : ''; ?>>Management</option>
                            <option value="logistique" <?php echo $filter_categorie === 'logistique' ? 'selected' : ''; ?>>Logistique</option>
                            <option value="numerique" <?php echo $filter_categorie === 'numerique' ? 'selected' : ''; ?>>Numérique</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Statut</label>
                        <select name="statut" class="form-control auto-filter">
                            <option value="">Tous</option>
                            <option value="planifie" <?php echo $filter_statut === 'planifie' ? 'selected' : ''; ?>>Planifié</option>
                            <option value="en_cours" <?php echo $filter_statut === 'en_cours' ? 'selected' : ''; ?>>En cours</option>
                            <option value="termine" <?php echo $filter_statut === 'termine' ? 'selected' : ''; ?>>Terminé</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3 d-flex align-items-end">
                        <a href="formations.php?view=<?php echo htmlspecialchars($view); ?>" class="btn btn-secondary w-100">
                            <i class="fas fa-times"></i> Réinitialiser
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($view === 'list'): ?>
            <div class="card">
                <div class="card-body p-0">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Formation</th>
                                <th>Catégorie</th>
                                <th>Dates</th>
                                <th>Formateur</th>
                                <th>Places</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($formations)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <div class="empty-state">
                                            <i class="fas fa-graduation-cap fa-3x text-muted mb-3"></i>
                                            <p>Aucune formation trouvée</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($formations as $formation): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($formation['titre']); ?></strong>
                                            <?php if ($formation['description']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($formation['description'], 0, 50)) . '...'; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge badge-info"><?php echo ucfirst($formation['categorie']); ?></span></td>
                                        <td>
                                            <?php 
                                            echo date('d/m/Y', strtotime($formation['date_debut']));
                                            echo ' - ';
                                            echo date('d/m/Y', strtotime($formation['date_fin']));
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($formation['formateur']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $formation['nb_inscrits'] >= $formation['nombre_places'] ? 'danger' : 'success'; ?>">
                                                <?php echo $formation['nb_inscrits']; ?>/<?php echo $formation['nombre_places']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php 
                                                echo $formation['statut'] === 'termine' ? 'secondary' : 
                                                    ($formation['statut'] === 'en_cours' ? 'warning' : 'primary'); 
                                            ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $formation['statut'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewFormation(<?php echo $formation['id']; ?>)" title="Voir détails">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            
                                            <?php if ($formation['is_inscrit']): ?>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="action" value="desinscription">
                                                    <input type="hidden" name="formation_id" value="<?php echo $formation['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Se désinscrire">
                                                        <i class="fas fa-user-minus"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <?php if ($formation['nb_inscrits'] < $formation['nombre_places'] && $formation['statut'] === 'planifie'): ?>
                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="action" value="inscription">
                                                        <input type="hidden" name="formation_id" value="<?php echo $formation['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-success" title="S'inscrire">
                                                            <i class="fas fa-user-plus"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            
                                            <?php if (hasPermission('manage_team')): ?>
                                                <button class="btn btn-sm btn-warning" onclick="editFormation(<?php echo $formation['id']; ?>)" title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger" onclick="deleteFormation(<?php echo $formation['id']; ?>)" title="Supprimer">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <?php if ($total_pages > 1): ?>
            <nav>
                <ul class="pagination justify-content-center mt-3">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?view=list&page=<?php echo $page-1; ?>&categorie=<?php echo $filter_categorie; ?>&statut=<?php echo $filter_statut; ?>&search=<?php echo $search; ?>">Précédent</a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?view=list&page=<?php echo $i; ?>&categorie=<?php echo $filter_categorie; ?>&statut=<?php echo $filter_statut; ?>&search=<?php echo $search; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?view=list&page=<?php echo $page+1; ?>&categorie=<?php echo $filter_categorie; ?>&statut=<?php echo $filter_statut; ?>&search=<?php echo $search; ?>">Suivant</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
            
        <?php elseif ($view === 'cards'): ?>
            <div class="row">
                <?php foreach ($formations as $formation): ?>
                    <div class="col-md-4 mb-3">
                        <div class="card h-100">
                            <div class="card-header" style="background: #7AC143; color: white;">
                                <h5 class="mb-0"><?php echo htmlspecialchars($formation['titre']); ?></h5>
                            </div>
                            <div class="card-body">
                                <p class="text-muted"><?php echo htmlspecialchars(substr($formation['description'], 0, 100)) . '...'; ?></p>
                                <p><strong>Catégorie:</strong> <?php echo ucfirst($formation['categorie']); ?></p>
                                <p><strong>Formateur:</strong> <?php echo htmlspecialchars($formation['formateur']); ?></p>
                                <p><strong>Dates:</strong> <?php echo date('d/m/Y', strtotime($formation['date_debut'])); ?> - <?php echo date('d/m/Y', strtotime($formation['date_fin'])); ?></p>
                                <p><strong>Places:</strong> <?php echo $formation['nb_inscrits']; ?>/<?php echo $formation['nombre_places']; ?></p>
                            </div>
                            <div class="card-footer">
                                <button class="btn btn-sm btn-info" onclick="viewFormation(<?php echo $formation['id']; ?>)">
                                    <i class="fas fa-eye"></i> Détails
                                </button>
                                
                                <?php if ($formation['is_inscrit']): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="desinscription">
                                        <input type="hidden" name="formation_id" value="<?php echo $formation['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-user-minus"></i> Se désinscrire
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <?php if ($formation['nb_inscrits'] < $formation['nombre_places'] && $formation['statut'] === 'planifie'): ?>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="inscription">
                                            <input type="hidden" name="formation_id" value="<?php echo $formation['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="fas fa-user-plus"></i> S'inscrire
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body">
                    <div id="calendar"></div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if (hasPermission('manage_team')): ?>
<div class="modal fade" id="createFormationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus"></i> Nouvelle formation</h5>
                <button type="button" class="close" data-bs-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Titre *</label>
                        <input type="text" name="titre" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Catégorie *</label>
                                <select name="categorie" class="form-control" required>
                                    <option value="vente">Vente</option>
                                    <option value="management">Management</option>
                                    <option value="logistique">Logistique</option>
                                    <option value="numerique">Numérique</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Formateur *</label>
                                <input type="text" name="formateur" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Date début *</label>
                                <input type="date" name="date_debut" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Date fin *</label>
                                <input type="date" name="date_fin" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Lieu *</label>
                                <input type="text" name="lieu" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nombre de places *</label>
                                <input type="number" name="nombre_places" class="form-control" min="1" required>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer la formation</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editFormationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit"></i> Modifier la formation</h5>
                <button type="button" class="close" data-bs-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="formation_id" id="edit_formation_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Titre *</label>
                        <input type="text" name="titre" id="edit_titre" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Catégorie *</label>
                                <select name="categorie" id="edit_categorie" class="form-control" required>
                                    <option value="vente">Vente</option>
                                    <option value="management">Management</option>
                                    <option value="logistique">Logistique</option>
                                    <option value="numerique">Numérique</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Formateur *</label>
                                <input type="text" name="formateur" id="edit_formateur" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Date début *</label>
                                <input type="date" name="date_debut" id="edit_date_debut" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Date fin *</label>
                                <input type="date" name="date_fin" id="edit_date_fin" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Lieu *</label>
                                <input type="text" name="lieu" id="edit_lieu" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Nombre de places *</label>
                                <input type="number" name="nombre_places" id="edit_nombre_places" class="form-control" min="1" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Statut *</label>
                                <select name="statut" id="edit_statut" class="form-control" required>
                                    <option value="planifie">Planifié</option>
                                    <option value="en_cours">En cours</option>
                                    <option value="termine">Terminé</option>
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
<?php endif; ?>

<div class="modal fade" id="viewFormationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-info-circle"></i> Détails de la formation</h5>
                <button type="button" class="close" data-bs-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="formationDetails"></div>
        </div>
    </div>
</div>

<?php if ($view === 'calendar'): ?>
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/fr.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'fr',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listWeek'
        },
        events: [
            <?php foreach ($formations as $f): ?>
            {
                title: '<?php echo addslashes($f["titre"]); ?>',
                start: '<?php echo $f["date_debut"]; ?>',
                end: '<?php echo $f["date_fin"]; ?>',
                color: '#7AC143',
                url: 'javascript:viewFormation(<?php echo $f["id"]; ?>)'
            },
            <?php endforeach; ?>
        ]
    });
    calendar.render();
});
</script>
<?php endif; ?>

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

function viewFormation(id) {
    fetch('api/get_formation.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const f = data.formation;
                const participants = data.participants;
                let participantsList = participants.map(p => `<li>${p.prenom} ${p.nom}</li>`).join('');
                
                document.getElementById('formationDetails').innerHTML = `
                    <h4>${f.titre}</h4>
                    <p>${f.description || 'Aucune description'}</p>
                    <hr>
                    <p><strong>Catégorie:</strong> ${f.categorie}</p>
                    <p><strong>Formateur:</strong> ${f.formateur}</p>
                    <p><strong>Dates:</strong> ${new Date(f.date_debut).toLocaleDateString('fr-FR')} - ${new Date(f.date_fin).toLocaleDateString('fr-FR')}</p>
                    <p><strong>Lieu:</strong> ${f.lieu}</p>
                    <p><strong>Places:</strong> ${f.nb_inscrits}/${f.nombre_places}</p>
                    <p><strong>Statut:</strong> ${f.statut}</p>
                    <p><strong>Participants inscrits:</strong></p>
                    <ul>${participantsList || '<li>Aucun participant</li>'}</ul>
                `;
                const modal = new bootstrap.Modal(document.getElementById('viewFormationModal'));
                modal.show();
            }
        });
}

function editFormation(id) {
    fetch('api/get_formation.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const f = data.formation;
                
                document.getElementById('edit_formation_id').value = f.id;
                document.getElementById('edit_titre').value = f.titre;
                document.getElementById('edit_description').value = f.description || '';
                document.getElementById('edit_categorie').value = f.categorie;
                document.getElementById('edit_formateur').value = f.formateur;
                document.getElementById('edit_date_debut').value = f.date_debut;
                document.getElementById('edit_date_fin').value = f.date_fin;
                document.getElementById('edit_lieu').value = f.lieu;
                document.getElementById('edit_nombre_places').value = f.nombre_places;
                document.getElementById('edit_statut').value = f.statut;
                
                const editModal = new bootstrap.Modal(document.getElementById('editFormationModal'));
                editModal.show();
            }
        });
}

function deleteFormation(id) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette formation ?')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('formation_id', id);
        
        fetch('formations.php', {
            method: 'POST',
            body: formData
        }).then(() => location.reload());
    }
}
</script>

<?php include 'includes/footer.php'; ?>
