<?php
require_once 'config/config.php';
requireLogin();

$page_title = 'Gestion des tâches';
$db = new Database();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$view = $_GET['view'] ?? 'kanban';
$filter_statut = $_GET['statut'] ?? '';
$filter_priorite = $_GET['priorite'] ?? '';
$filter_user = $_GET['user'] ?? '';
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'create') {
        $titre = sanitize($_POST['titre']);
        $description = sanitize($_POST['description']);
        $priorite = sanitize($_POST['priorite']);
        $date_limite = sanitize($_POST['date_limite']);
        $assigne_a = sanitize($_POST['assigne_a']);
        
        $db->query(
            "INSERT INTO taches (titre, description, priorite, date_limite, assigne_a, cree_par) VALUES (?, ?, ?, ?, ?, ?)",
            [$titre, $description, $priorite, $date_limite, $assigne_a, $user_id]
        );
        
        $tache_id = $db->lastInsertId();
        
        $db->query(
            "INSERT INTO notifications (user_id, type, titre, message, lien) VALUES (?, 'tache', ?, ?, ?)",
            [$assigne_a, 'Nouvelle tâche assignée', "Une nouvelle tâche vous a été assignée : $titre", "taches.php?id=$tache_id"]
        );
        
        setFlashMessage('Tâche créée avec succès', 'success');
        redirect('taches.php');
    }
    
    if ($action === 'update') {
        $tache_id = (int)$_POST['tache_id'];
        $titre = sanitize($_POST['titre']);
        $description = sanitize($_POST['description']);
        $priorite = sanitize($_POST['priorite']);
        $date_limite = sanitize($_POST['date_limite']);
        $assigne_a = sanitize($_POST['assigne_a']);
        $pourcentage = (int)$_POST['pourcentage'];
        
        $db->query(
            "UPDATE taches SET titre = ?, description = ?, priorite = ?, date_limite = ?, assigne_a = ?, pourcentage_avancement = ? WHERE id = ?",
            [$titre, $description, $priorite, $date_limite, $assigne_a, $pourcentage, $tache_id]
        );
        
        setFlashMessage('Tâche modifiée avec succès', 'success');
        redirect('taches.php');
    }
    
    if ($action === 'update_status') {
        $tache_id = (int)$_POST['tache_id'];
        $nouveau_statut = sanitize($_POST['statut']);
        
        $sql = "UPDATE taches SET statut = ?";
        $params = [$nouveau_statut];
        
        if ($nouveau_statut === 'termine') {
            $sql .= ", pourcentage_avancement = 100, date_completion = NOW()";
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $tache_id;
        
        if ($role === 'employe') {
            $sql .= " AND assigne_a = ?";
            $params[] = $user_id;
        }
        
        $db->query($sql, $params);
        
        echo json_encode(['success' => true]);
        exit;
    }
    
    if ($action === 'delete' && hasPermission('all')) {
        $tache_id = (int)$_POST['tache_id'];
        $db->query("DELETE FROM taches WHERE id = ?", [$tache_id]);
        
        echo json_encode(['success' => true]);
        exit;
    }
}

$where_conditions = [];
$params = [];
$count_params = [];

if ($role === 'employe' && !hasPermission('view_all')) {
    $where_conditions[] = "t.assigne_a = ?";
    $params[] = $user_id;
    $count_params[] = $user_id;
}

if ($filter_statut) {
    $where_conditions[] = "t.statut = ?";
    $params[] = $filter_statut;
    $count_params[] = $filter_statut;
}

if ($filter_priorite) {
    $where_conditions[] = "t.priorite = ?";
    $params[] = $filter_priorite;
    $count_params[] = $filter_priorite;
}

if ($filter_user && hasPermission('view_all')) {
    $where_conditions[] = "t.assigne_a = ?";
    $params[] = $filter_user;
    $count_params[] = $filter_user;
}

if ($search) {
    $where_conditions[] = "(t.titre LIKE ? OR t.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $count_params[] = $search_term;
    $count_params[] = $search_term;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$total_result = $db->query("SELECT COUNT(*) as total FROM taches t $where_clause", $count_params)->fetch();
$total_taches = $total_result['total'];
$total_pages = ceil($total_taches / $per_page);

if ($view === 'list') {
    $taches = $db->query("
        SELECT t.*, 
               u.nom, u.prenom,
               c.nom as createur_nom, c.prenom as createur_prenom
        FROM taches t
        LEFT JOIN users u ON t.assigne_a = u.id
        LEFT JOIN users c ON t.cree_par = c.id
        $where_clause
        ORDER BY 
            CASE t.priorite 
                WHEN 'haute' THEN 1 
                WHEN 'moyenne' THEN 2 
                WHEN 'faible' THEN 3 
            END,
            t.date_limite ASC
        LIMIT $per_page OFFSET $offset
    ", $params)->fetchAll();
} else {
    $taches = $db->query("
        SELECT t.*, 
               u.nom, u.prenom,
               c.nom as createur_nom, c.prenom as createur_prenom
        FROM taches t
        LEFT JOIN users u ON t.assigne_a = u.id
        LEFT JOIN users c ON t.cree_par = c.id
        $where_clause
        ORDER BY 
            CASE t.priorite 
                WHEN 'haute' THEN 1 
                WHEN 'moyenne' THEN 2 
                WHEN 'faible' THEN 3 
            END,
            t.date_limite ASC
    ", $params)->fetchAll();
}

$users = [];
if (hasPermission('view_all')) {
    $users = $db->query("SELECT id, nom, prenom FROM users WHERE statut = 'actif' ORDER BY nom, prenom")->fetchAll();
}

include 'includes/header.php';
?>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Gestion des tâches</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                    <li class="breadcrumb-item active">Tâches</li>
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
                    <a href="?view=kanban" class="btn btn-<?php echo $view === 'kanban' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-columns"></i> Kanban
                    </a>
                    <a href="?view=list" class="btn btn-<?php echo $view === 'list' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-list"></i> Liste
                    </a>
                    <a href="?view=calendar" class="btn btn-<?php echo $view === 'calendar' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-calendar"></i> Calendrier
                    </a>
                </div>
                
                <button type="button" class="btn btn-success float-right" data-bs-toggle="modal" data-bs-target="#createTaskModal">
                    <i class="fas fa-plus"></i> Nouvelle tâche
                </button>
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
                    
                    <div class="col-md-2">
                        <label class="form-label">Statut</label>
                        <select name="statut" class="form-control auto-filter">
                            <option value="">Tous</option>
                            <option value="a_faire" <?php echo $filter_statut === 'a_faire' ? 'selected' : ''; ?>>À faire</option>
                            <option value="en_cours" <?php echo $filter_statut === 'en_cours' ? 'selected' : ''; ?>>En cours</option>
                            <option value="termine" <?php echo $filter_statut === 'termine' ? 'selected' : ''; ?>>Terminé</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Priorité</label>
                        <select name="priorite" class="form-control auto-filter">
                            <option value="">Toutes</option>
                            <option value="haute" <?php echo $filter_priorite === 'haute' ? 'selected' : ''; ?>>Haute</option>
                            <option value="moyenne" <?php echo $filter_priorite === 'moyenne' ? 'selected' : ''; ?>>Moyenne</option>
                            <option value="faible" <?php echo $filter_priorite === 'faible' ? 'selected' : ''; ?>>Faible</option>
                        </select>
                    </div>
                    
                    <?php if (hasPermission('view_all')): ?>
                    <div class="col-md-3">
                        <label class="form-label">Utilisateur</label>
                        <select name="user" class="form-control auto-filter">
                            <option value="">Tous</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?php echo $u['id']; ?>" <?php echo $filter_user == $u['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <a href="taches.php?view=<?php echo htmlspecialchars($view); ?>" class="btn btn-secondary w-100">
                            <i class="fas fa-times"></i> Réinitialiser
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($view === 'kanban'): ?>
            <div class="kanban-board">
                <div class="kanban-column">
                    <div class="kanban-column-header">
                        <i class="fas fa-circle text-secondary"></i> À faire
                        <span class="badge badge-secondary float-right">
                            <?php echo count(array_filter($taches, fn($t) => $t['statut'] === 'a_faire')); ?>
                        </span>
                    </div>
                    <?php foreach ($taches as $tache): ?>
                        <?php if ($tache['statut'] === 'a_faire'): ?>
                            <?php include 'includes/task_card.php'; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                
                <div class="kanban-column">
                    <div class="kanban-column-header">
                        <i class="fas fa-circle text-info"></i> En cours
                        <span class="badge badge-info float-right">
                            <?php echo count(array_filter($taches, fn($t) => $t['statut'] === 'en_cours')); ?>
                        </span>
                    </div>
                    <?php foreach ($taches as $tache): ?>
                        <?php if ($tache['statut'] === 'en_cours'): ?>
                            <?php include 'includes/task_card.php'; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                
                <div class="kanban-column">
                    <div class="kanban-column-header">
                        <i class="fas fa-circle text-success"></i> Terminé
                        <span class="badge badge-success float-right">
                            <?php echo count(array_filter($taches, fn($t) => $t['statut'] === 'termine')); ?>
                        </span>
                    </div>
                    <?php foreach ($taches as $tache): ?>
                        <?php if ($tache['statut'] === 'termine'): ?>
                            <?php include 'includes/task_card.php'; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php elseif ($view === 'list'): ?>
            <div class="card">
                <div class="card-body p-0">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Tâche</th>
                                <th>Assigné à</th>
                                <th>Priorité</th>
                                <th>Statut</th>
                                <th>Progression</th>
                                <th>Échéance</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($taches)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <div class="empty-state">
                                            <i class="fas fa-tasks"></i>
                                            <p>Aucune tâche trouvée</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($taches as $tache): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($tache['titre']); ?></strong>
                                            <?php if ($tache['description']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($tache['description'], 0, 50)) . '...'; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($tache['prenom'] . ' ' . $tache['nom']); ?></td>
                                        <td>
                                            <span class="badge badge-priority-<?php echo $tache['priorite']; ?>">
                                                <?php echo ucfirst($tache['priorite']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <select class="form-control form-control-sm status-select" data-tache-id="<?php echo $tache['id']; ?>">
                                                <option value="a_faire" <?php echo $tache['statut'] === 'a_faire' ? 'selected' : ''; ?>>À faire</option>
                                                <option value="en_cours" <?php echo $tache['statut'] === 'en_cours' ? 'selected' : ''; ?>>En cours</option>
                                                <option value="termine" <?php echo $tache['statut'] === 'termine' ? 'selected' : ''; ?>>Terminé</option>
                                            </select>
                                        </td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar" role="progressbar" 
                                                     style="width: <?php echo $tache['pourcentage_avancement']; ?>%"
                                                     aria-valuenow="<?php echo $tache['pourcentage_avancement']; ?>" 
                                                     aria-valuemin="0" aria-valuemax="100">
                                                    <?php echo $tache['pourcentage_avancement']; ?>%
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php 
                                            if ($tache['date_limite']) {
                                                $date = new DateTime($tache['date_limite']);
                                                echo $date->format('d/m/Y');
                                                if ($tache['date_limite'] < date('Y-m-d') && $tache['statut'] != 'termine') {
                                                    echo ' <i class="fas fa-exclamation-circle text-danger" title="En retard"></i>';
                                                }
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewTask(<?php echo $tache['id']; ?>)" title="Voir détails">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-warning" onclick="editTask(<?php echo $tache['id']; ?>)" title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if (hasPermission('all')): ?>
                                                <button class="btn btn-sm btn-danger" onclick="deleteTask(<?php echo $tache['id']; ?>)" title="Supprimer">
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
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?view=list&page=<?php echo $page-1; ?>&statut=<?php echo $filter_statut; ?>&priorite=<?php echo $filter_priorite; ?>&user=<?php echo $filter_user; ?>&search=<?php echo $search; ?>">
                                Précédent
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?view=list&page=<?php echo $i; ?>&statut=<?php echo $filter_statut; ?>&priorite=<?php echo $filter_priorite; ?>&user=<?php echo $filter_user; ?>&search=<?php echo $search; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?view=list&page=<?php echo $page+1; ?>&statut=<?php echo $filter_statut; ?>&priorite=<?php echo $filter_priorite; ?>&user=<?php echo $filter_user; ?>&search=<?php echo $search; ?>">
                                Suivant
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="card">
                <div class="card-body">
                    <div id="calendar"></div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="modal fade" id="createTaskModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus"></i> Nouvelle tâche</h5>
                <button type="button" class="close" data-bs-dismiss="modal">
                    <span>&times;</span>
                </button>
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
                                <label>Priorité *</label>
                                <select name="priorite" class="form-control" required>
                                    <option value="moyenne">Moyenne</option>
                                    <option value="haute">Haute</option>
                                    <option value="faible">Faible</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Date limite</label>
                                <input type="date" name="date_limite" class="form-control">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Assigner à *</label>
                        <select name="assigne_a" class="form-control" required>
                            <?php if (hasPermission('view_all')): ?>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?php echo $u['id']; ?>">
                                        <?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="<?php echo $user_id; ?>">Moi-même</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer la tâche</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="viewTaskModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-info-circle"></i> Détails de la tâche</h5>
                <button type="button" class="close" data-bs-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="taskDetails"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="editTaskModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit"></i> Modifier la tâche</h5>
                <button type="button" class="close" data-bs-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="POST" id="editTaskForm">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="tache_id" id="edit_tache_id">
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
                                <label>Priorité *</label>
                                <select name="priorite" id="edit_priorite" class="form-control" required>
                                    <option value="haute">Haute</option>
                                    <option value="moyenne">Moyenne</option>
                                    <option value="faible">Faible</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Date limite</label>
                                <input type="date" name="date_limite" id="edit_date_limite" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Assigner à *</label>
                                <select name="assigne_a" id="edit_assigne_a" class="form-control" required>
                                    <?php foreach ($users as $u): ?>
                                        <option value="<?php echo $u['id']; ?>">
                                            <?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Progression (%)</label>
                                <input type="number" name="pourcentage" id="edit_pourcentage" class="form-control" min="0" max="100" value="0">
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
            <?php foreach ($taches as $t): ?>
            {
                title: '<?php echo addslashes($t["titre"]); ?>',
                start: '<?php echo $t["date_limite"]; ?>',
                color: '<?php echo $t["priorite"] === "haute" ? "#dc3545" : ($t["priorite"] === "moyenne" ? "#ffc107" : "#7AC143"); ?>',
                url: 'javascript:viewTask(<?php echo $t["id"]; ?>)'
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

document.querySelectorAll('.status-select').forEach(select => {
    select.addEventListener('change', function() {
        const tacheId = this.dataset.tacheId;
        const statut = this.value;
        
        const formData = new FormData();
        formData.append('action', 'update_status');
        formData.append('tache_id', tacheId);
        formData.append('statut', statut);
        
        fetch('taches.php', {
            method: 'POST',
            body: formData
        }).then(() => location.reload());
    });
});

function viewTask(id) {
    fetch('api/get_tache.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const t = data.tache;
                document.getElementById('taskDetails').innerHTML = `
                    <div class="row">
                        <div class="col-md-12">
                            <h4>${t.titre}</h4>
                            <p>${t.description || 'Aucune description'}</p>
                            <hr>
                            <p><strong>Priorité:</strong> <span class="badge badge-priority-${t.priorite}">${t.priorite}</span></p>
                            <p><strong>Statut:</strong> ${t.statut.replace('_', ' ')}</p>
                            <p><strong>Assigné à:</strong> ${t.prenom} ${t.nom}</p>
                            <p><strong>Date limite:</strong> ${t.date_limite || 'Non définie'}</p>
                            <p><strong>Progression:</strong> ${t.pourcentage_avancement}%</p>
                            <div class="progress">
                                <div class="progress-bar" style="width: ${t.pourcentage_avancement}%"></div>
                            </div>
                        </div>
                    </div>
                `;
                const modal = new bootstrap.Modal(document.getElementById('viewTaskModal'));
                modal.show();
            }
        });
}

function editTask(id) {
    fetch('api/get_tache.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const t = data.tache;
                document.getElementById('edit_tache_id').value = t.id;
                document.getElementById('edit_titre').value = t.titre;
                document.getElementById('edit_description').value = t.description || '';
                document.getElementById('edit_priorite').value = t.priorite;
                document.getElementById('edit_date_limite').value = t.date_limite || '';
                document.getElementById('edit_assigne_a').value = t.assigne_a;
                document.getElementById('edit_pourcentage').value = t.pourcentage_avancement;
                const editModal = new bootstrap.Modal(document.getElementById('editTaskModal'));
                editModal.show();
            }
        });
}

function deleteTask(id) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette tâche ?')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('tache_id', id);
        
        fetch('taches.php', {
            method: 'POST',
            body: formData
        }).then(() => location.reload());
    }
}
</script>

<?php include 'includes/footer.php'; ?>
