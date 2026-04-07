<?php
require_once 'config/config.php';
requireLogin();

if (!hasPermission('view_all_meetings')) {
    setFlashMessage('Accès non autorisé', 'error');
    redirect('index.php');
}

$page_title = 'Gestion des réunions';
$db = new Database();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$view = $_GET['view'] ?? 'list';
$filter_date = $_GET['date'] ?? '';
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'create') {
        $titre = sanitize($_POST['titre']);
        $description = sanitize($_POST['description']);
        $date_reunion = sanitize($_POST['date_reunion']);
        $duree = (int)$_POST['duree'];
        $lieu = sanitize($_POST['lieu']);
        $ordre_du_jour = sanitize($_POST['ordre_du_jour']);
        $participants = $_POST['participants'] ?? [];
        
        $db->query(
            "INSERT INTO reunions (titre, description, date_reunion, duree, lieu, ordre_du_jour, cree_par) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$titre, $description, $date_reunion, $duree, $lieu, $ordre_du_jour, $user_id]
        );
        
        $reunion_id = $db->lastInsertId();
        
        foreach ($participants as $participant_id) {
            $db->query(
                "INSERT INTO reunion_participants (reunion_id, user_id) VALUES (?, ?)",
                [$reunion_id, $participant_id]
            );
            
            $db->query(
                "INSERT INTO notifications (user_id, type, titre, message, lien) VALUES (?, 'reunion', ?, ?, ?)",
                [$participant_id, 'Nouvelle réunion planifiée', "Vous êtes invité à la réunion : $titre", "reunions.php?id=$reunion_id"]
            );
        }
        
        setFlashMessage('Réunion créée avec succès', 'success');
        redirect('reunions.php');
    }
    
    if ($action === 'update') {
        $reunion_id = (int)$_POST['reunion_id'];
        $titre = sanitize($_POST['titre']);
        $description = sanitize($_POST['description']);
        $date_reunion = sanitize($_POST['date_reunion']);
        $duree = (int)$_POST['duree'];
        $lieu = sanitize($_POST['lieu']);
        $ordre_du_jour = sanitize($_POST['ordre_du_jour']);
        $participants = $_POST['participants'] ?? [];
        
        $db->query(
            "UPDATE reunions SET titre = ?, description = ?, date_reunion = ?, duree = ?, lieu = ?, ordre_du_jour = ? WHERE id = ?",
            [$titre, $description, $date_reunion, $duree, $lieu, $ordre_du_jour, $reunion_id]
        );
        
        $db->query("DELETE FROM reunion_participants WHERE reunion_id = ?", [$reunion_id]);
        
        foreach ($participants as $participant_id) {
            $db->query(
                "INSERT INTO reunion_participants (reunion_id, user_id) VALUES (?, ?)",
                [$reunion_id, $participant_id]
            );
        }
        
        setFlashMessage('Réunion modifiée avec succès', 'success');
        redirect('reunions.php');
    }
    
    if ($action === 'delete' && hasPermission('all')) {
        $reunion_id = (int)$_POST['reunion_id'];
        $db->query("DELETE FROM reunions WHERE id = ?", [$reunion_id]);
        echo json_encode(['success' => true]);
        exit;
    }
    
    if ($action === 'update_presence') {
        $participant_id = (int)$_POST['participant_id'];
        $presence = sanitize($_POST['presence']);
        
        $db->query(
            "UPDATE reunion_participants SET presence = ? WHERE id = ?",
            [$presence, $participant_id]
        );
        
        echo json_encode(['success' => true]);
        exit;
    }
    
    // Ajouter/modifier un compte rendu (admin et responsable uniquement)
    if ($action === 'save_compte_rendu' && (hasPermission('view_all_meetings'))) {
        $reunion_id = (int)$_POST['reunion_id'];
        $compte_rendu = sanitize($_POST['compte_rendu']);
        $decisions = sanitize($_POST['decisions'] ?? '');
        $actions_suivre = sanitize($_POST['actions_suivre'] ?? '');
        
        $db->query(
            "UPDATE reunions SET compte_rendu = ?, decisions = ?, actions_suivre = ?, compte_rendu_par = ?, compte_rendu_date = NOW() WHERE id = ?",
            [$compte_rendu, $decisions, $actions_suivre, $user_id, $reunion_id]
        );
        
        setFlashMessage('Compte rendu enregistré avec succès', 'success');
        redirect('reunions.php');
    }
}

$where_conditions = [];
$params = [];
$count_params = [];

if ($filter_date) {
    $where_conditions[] = "DATE(r.date_reunion) = ?";
    $params[] = $filter_date;
    $count_params[] = $filter_date;
}

if ($search) {
    $where_conditions[] = "(r.titre LIKE ? OR r.description LIKE ? OR r.lieu LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $count_params[] = $search_term;
    $count_params[] = $search_term;
    $count_params[] = $search_term;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$total_result = $db->query("SELECT COUNT(*) as total FROM reunions r $where_clause", $count_params)->fetch();
$total_reunions = $total_result['total'];
$total_pages = ceil($total_reunions / $per_page);

if ($view === 'list') {
    $reunions = $db->query("
        SELECT r.*, 
               u.nom as createur_nom, u.prenom as createur_prenom,
               COUNT(DISTINCT rp.id) as nb_participants
        FROM reunions r
        LEFT JOIN users u ON r.cree_par = u.id
        LEFT JOIN reunion_participants rp ON r.id = rp.reunion_id
        $where_clause
        GROUP BY r.id
        ORDER BY r.date_reunion DESC
        LIMIT $per_page OFFSET $offset
    ", $params)->fetchAll();
} else {
    $reunions = $db->query("
        SELECT r.*, 
               u.nom as createur_nom, u.prenom as createur_prenom,
               COUNT(DISTINCT rp.id) as nb_participants
        FROM reunions r
        LEFT JOIN users u ON r.cree_par = u.id
        LEFT JOIN reunion_participants rp ON r.id = rp.reunion_id
        $where_clause
        GROUP BY r.id
        ORDER BY r.date_reunion DESC
    ", $params)->fetchAll();
}

$users = $db->query("SELECT id, nom, prenom FROM users WHERE statut = 'actif' ORDER BY nom, prenom")->fetchAll();

include 'includes/header.php';
?>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Gestion des réunions</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                    <li class="breadcrumb-item active">Réunions</li>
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
                    <a href="?view=kanban" class="btn btn-<?php echo $view === 'kanban' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-columns"></i> Kanban
                    </a>
                </div>
                
                <button type="button" class="btn btn-success float-right" data-bs-toggle="modal" data-bs-target="#createReunionModal">
                    <i class="fas fa-plus"></i> Nouvelle réunion
                </button>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <form method="GET" id="filterForm" class="row g-3">
                    <input type="hidden" name="view" value="<?php echo htmlspecialchars($view); ?>">
                    
                    <div class="col-md-4">
                        <label class="form-label">Recherche</label>
                        <input type="text" name="search" class="form-control auto-filter" placeholder="Rechercher..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" class="form-control auto-filter" value="<?php echo htmlspecialchars($filter_date); ?>">
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <a href="reunions.php?view=<?php echo htmlspecialchars($view); ?>" class="btn btn-secondary w-100">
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
                                <th>Titre</th>
                                <th>Date & Heure</th>
                                <th>Lieu</th>
                                <th>Durée</th>
                                <th>Participants</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($reunions)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="empty-state">
                                            <i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i>
                                            <p>Aucune réunion trouvée</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reunions as $reunion): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($reunion['titre']); ?></strong>
                                            <?php if ($reunion['description']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($reunion['description'], 0, 50)) . '...'; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $date = new DateTime($reunion['date_reunion']);
                                            echo $date->format('d/m/Y H:i');
                                            ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($reunion['lieu']); ?></td>
                                        <td><?php echo $reunion['duree']; ?> min</td>
                                        <td>
                                            <span class="badge badge-info"><?php echo $reunion['nb_participants']; ?> participants</span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewReunion(<?php echo $reunion['id']; ?>)" title="Voir détails">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if (hasPermission('view_all_meetings')): ?>
                                                <button class="btn btn-sm btn-success" onclick="openCompteRendu(<?php echo $reunion['id']; ?>)" title="Compte rendu">
                                                    <i class="fas fa-file-alt"></i>
                                                </button>
                                            <?php endif; ?>
                                            <button class="btn btn-sm btn-warning" onclick="editReunion(<?php echo $reunion['id']; ?>)" title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if (hasPermission('all')): ?>
                                                <button class="btn btn-sm btn-danger" onclick="deleteReunion(<?php echo $reunion['id']; ?>)" title="Supprimer">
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
                            <a class="page-link" href="?view=list&page=<?php echo $page-1; ?>&date=<?php echo $filter_date; ?>&search=<?php echo $search; ?>">Précédent</a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?view=list&page=<?php echo $i; ?>&date=<?php echo $filter_date; ?>&search=<?php echo $search; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?view=list&page=<?php echo $page+1; ?>&date=<?php echo $filter_date; ?>&search=<?php echo $search; ?>">Suivant</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
            
        <?php elseif ($view === 'kanban'): ?>
            <div class="row">
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header" style="background: #7AC143; color: white;">
                            <h5 class="mb-0"><i class="fas fa-clock"></i> À venir</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($reunions as $r): ?>
                                <?php if (strtotime($r['date_reunion']) > time()): ?>
                                    <div class="card mb-2">
                                        <div class="card-body p-2">
                                            <h6><?php echo htmlspecialchars($r['titre']); ?></h6>
                                            <small><i class="fas fa-calendar"></i> <?php echo date('d/m/Y H:i', strtotime($r['date_reunion'])); ?></small><br>
                                            <small><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($r['lieu']); ?></small>
                                            <div class="mt-2">
                                                <button class="btn btn-xs btn-info" onclick="viewReunion(<?php echo $r['id']; ?>)"><i class="fas fa-eye"></i></button>
                                                <button class="btn btn-xs btn-warning" onclick="editReunion(<?php echo $r['id']; ?>)"><i class="fas fa-edit"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header" style="background: #ffc107; color: white;">
                            <h5 class="mb-0"><i class="fas fa-spinner"></i> Aujourd'hui</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($reunions as $r): ?>
                                <?php if (date('Y-m-d', strtotime($r['date_reunion'])) === date('Y-m-d')): ?>
                                    <div class="card mb-2">
                                        <div class="card-body p-2">
                                            <h6><?php echo htmlspecialchars($r['titre']); ?></h6>
                                            <small><i class="fas fa-calendar"></i> <?php echo date('H:i', strtotime($r['date_reunion'])); ?></small><br>
                                            <small><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($r['lieu']); ?></small>
                                            <div class="mt-2">
                                                <button class="btn btn-xs btn-info" onclick="viewReunion(<?php echo $r['id']; ?>)"><i class="fas fa-eye"></i></button>
                                                <button class="btn btn-xs btn-warning" onclick="editReunion(<?php echo $r['id']; ?>)"><i class="fas fa-edit"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header" style="background: #6c757d; color: white;">
                            <h5 class="mb-0"><i class="fas fa-check"></i> Passées</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($reunions as $r): ?>
                                <?php if (strtotime($r['date_reunion']) < strtotime('today')): ?>
                                    <div class="card mb-2">
                                        <div class="card-body p-2">
                                            <h6><?php echo htmlspecialchars($r['titre']); ?></h6>
                                            <small><i class="fas fa-calendar"></i> <?php echo date('d/m/Y H:i', strtotime($r['date_reunion'])); ?></small><br>
                                            <small><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($r['lieu']); ?></small>
                                            <div class="mt-2">
                                                <button class="btn btn-xs btn-info" onclick="viewReunion(<?php echo $r['id']; ?>)"><i class="fas fa-eye"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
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

<div class="modal fade" id="createReunionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus"></i> Nouvelle réunion</h5>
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
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Date et heure *</label>
                                <input type="datetime-local" name="date_reunion" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Durée (minutes) *</label>
                                <input type="number" name="duree" class="form-control" value="60" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Lieu *</label>
                        <input type="text" name="lieu" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Ordre du jour</label>
                        <textarea name="ordre_du_jour" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Participants *</label>
                        <select name="participants[]" class="form-control" multiple size="5" required>
                            <?php foreach ($users as $u): ?>
                                <option value="<?php echo $u['id']; ?>">
                                    <?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Maintenez Ctrl pour sélectionner plusieurs participants</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer la réunion</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="viewReunionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-info-circle"></i> Détails de la réunion</h5>
                <button type="button" class="close" data-bs-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="reunionDetails"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="editReunionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit"></i> Modifier la réunion</h5>
                <button type="button" class="close" data-bs-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="POST" id="editReunionForm">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="reunion_id" id="edit_reunion_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Titre *</label>
                        <input type="text" name="titre" id="edit_titre" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Date et heure *</label>
                                <input type="datetime-local" name="date_reunion" id="edit_date_reunion" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Durée (minutes) *</label>
                                <input type="number" name="duree" id="edit_duree" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Lieu *</label>
                        <input type="text" name="lieu" id="edit_lieu" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Ordre du jour</label>
                        <textarea name="ordre_du_jour" id="edit_ordre_du_jour" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Participants *</label>
                        <select name="participants[]" id="edit_participants" class="form-control" multiple size="5" required>
                            <?php foreach ($users as $u): ?>
                                <option value="<?php echo $u['id']; ?>">
                                    <?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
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
            <?php foreach ($reunions as $r): ?>
            {
                title: '<?php echo addslashes($r["titre"]); ?>',
                start: '<?php echo $r["date_reunion"]; ?>',
                color: '#7AC143',
                url: 'javascript:viewReunion(<?php echo $r["id"]; ?>)'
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

function viewReunion(id) {
    fetch('api/get_reunion.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const r = data.reunion;
                const participants = data.participants;
                let participantsList = participants.map(p => `<li>${p.prenom} ${p.nom}</li>`).join('');
                
                let compteRenduHtml = '';
                if (r.compte_rendu) {
                    compteRenduHtml = `
                        <hr>
                        <div class="alert alert-success">
                            <h5><i class="fas fa-file-alt"></i> Compte Rendu</h5>
                            <p>${r.compte_rendu.replace(/\n/g, '<br>')}</p>
                            ${r.decisions ? `<h6><i class="fas fa-gavel"></i> Décisions:</h6><p>${r.decisions.replace(/\n/g, '<br>')}</p>` : ''}
                            ${r.actions_suivre ? `<h6><i class="fas fa-tasks"></i> Actions à suivre:</h6><p>${r.actions_suivre.replace(/\n/g, '<br>')}</p>` : ''}
                        </div>
                    `;
                }
                
                document.getElementById('reunionDetails').innerHTML = `
                    <h4>${r.titre}</h4>
                    <p>${r.description || 'Aucune description'}</p>
                    <hr>
                    <p><strong>Date:</strong> ${new Date(r.date_reunion).toLocaleString('fr-FR')}</p>
                    <p><strong>Durée:</strong> ${r.duree} minutes</p>
                    <p><strong>Lieu:</strong> ${r.lieu}</p>
                    <p><strong>Ordre du jour:</strong></p>
                    <pre>${r.ordre_du_jour || 'Non défini'}</pre>
                    <p><strong>Participants:</strong></p>
                    <ul>${participantsList}</ul>
                    ${compteRenduHtml}
                `;
                const modal = new bootstrap.Modal(document.getElementById('viewReunionModal'));
                modal.show();
            }
        });
}

function editReunion(id) {
    fetch('api/get_reunion.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const r = data.reunion;
                const participants = data.participants;
                
                document.getElementById('edit_reunion_id').value = r.id;
                document.getElementById('edit_titre').value = r.titre;
                document.getElementById('edit_description').value = r.description || '';
                document.getElementById('edit_date_reunion').value = r.date_reunion.replace(' ', 'T').substring(0, 16);
                document.getElementById('edit_duree').value = r.duree;
                document.getElementById('edit_lieu').value = r.lieu;
                document.getElementById('edit_ordre_du_jour').value = r.ordre_du_jour || '';
                
                const select = document.getElementById('edit_participants');
                Array.from(select.options).forEach(option => {
                    option.selected = participants.some(p => p.user_id == option.value);
                });
                
                const editModal = new bootstrap.Modal(document.getElementById('editReunionModal'));
                editModal.show();
            }
        });
}

function deleteReunion(id) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette réunion ?')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('reunion_id', id);
        
        fetch('reunions.php', {
            method: 'POST',
            body: formData
        }).then(() => location.reload());
    }
}

function openCompteRendu(id) {
    fetch('api/get_reunion.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const r = data.reunion;
                document.getElementById('cr_reunion_id').value = r.id;
                document.getElementById('cr_titre').textContent = r.titre;
                document.getElementById('cr_compte_rendu').value = r.compte_rendu || '';
                document.getElementById('cr_decisions').value = r.decisions || '';
                document.getElementById('cr_actions_suivre').value = r.actions_suivre || '';
                
                const modal = new bootstrap.Modal(document.getElementById('compteRenduModal'));
                modal.show();
            }
        });
}

// Actualisation automatique toutes les 10 secondes
setInterval(function() {
    // Vérifier s'il y a des mises à jour
    fetch('api/check_updates.php?type=reunions')
        .then(response => response.json())
        .then(data => {
            if (data.hasUpdates) {
                location.reload();
            }
        })
        .catch(err => console.log('Auto-refresh error:', err));
}, 10000);
</script>

<!-- Modal Compte Rendu -->
<div class="modal fade" id="compteRenduModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-file-alt"></i> Compte Rendu - <span id="cr_titre"></span></h5>
                <button type="button" class="close text-white" data-bs-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="save_compte_rendu">
                <input type="hidden" name="reunion_id" id="cr_reunion_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label><i class="fas fa-clipboard"></i> Compte rendu de la réunion *</label>
                        <textarea name="compte_rendu" id="cr_compte_rendu" class="form-control" rows="6" required placeholder="Résumé des discussions, points abordés..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-gavel"></i> Décisions prises</label>
                        <textarea name="decisions" id="cr_decisions" class="form-control" rows="4" placeholder="Liste des décisions prises lors de la réunion..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-tasks"></i> Actions à suivre</label>
                        <textarea name="actions_suivre" id="cr_actions_suivre" class="form-control" rows="4" placeholder="Actions à entreprendre, responsables, délais..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Enregistrer le compte rendu</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
