<?php
require_once 'config/config.php';
requireLogin();

$page_title = 'Gestion des absences et retards';
$db = new Database();
$user_id = $_SESSION['user_id'];
$is_admin = hasRole('administrateur');

if (!$is_admin) {
    setFlashMessage('Accès non autorisé. Seuls les administrateurs peuvent gérer les absences et retards.', 'error');
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'create_absence' && $is_admin) {
        $absence_user_id = (int)$_POST['user_id'];
        $type = sanitize($_POST['type']);
        $date_debut = sanitize($_POST['date_debut']);
        $date_fin = sanitize($_POST['date_fin']);
        $motif = sanitize($_POST['motif']);
        
        $db->query(
            "INSERT INTO absences (user_id, type, date_debut, date_fin, motif, statut, approuve_par, date_approbation) VALUES (?, ?, ?, ?, ?, 'approuve', ?, NOW())",
            [$absence_user_id, $type, $date_debut, $date_fin, $motif, $user_id]
        );
        
        $db->query(
            "INSERT INTO notifications (user_id, type, titre, message, lien) VALUES (?, 'systeme', ?, ?, ?)",
            [
                $absence_user_id,
                'Absence enregistrée',
                'Une absence a été enregistrée pour vous du ' . date('d/m/Y', strtotime($date_debut)) . ' au ' . date('d/m/Y', strtotime($date_fin)),
                'absences.php'
            ]
        );
        
        setFlashMessage('Absence enregistrée avec succès', 'success');
        redirect('absences.php');
    }
    
    if ($action === 'approve_absence' && $is_admin) {
        $absence_id = (int)$_POST['absence_id'];
        $statut = sanitize($_POST['statut']);
        $commentaire = sanitize($_POST['commentaire'] ?? '');
        
        $absence = $db->query("SELECT user_id, type, date_debut, date_fin FROM absences WHERE id = ?", [$absence_id])->fetch();
        
        $db->query(
            "UPDATE absences SET statut = ?, approuve_par = ?, date_approbation = NOW(), commentaire_approbation = ? WHERE id = ?",
            [$statut, $user_id, $commentaire, $absence_id]
        );
        
        $notif_titre = $statut === 'approuve' ? 'Absence approuvée' : 'Absence refusée';
        $notif_message = 'Votre demande d\'absence du ' . date('d/m/Y', strtotime($absence['date_debut'])) . ' au ' . date('d/m/Y', strtotime($absence['date_fin'])) . ' a été ' . ($statut === 'approuve' ? 'approuvée' : 'refusée');
        if ($commentaire) {
            $notif_message .= '. Commentaire: ' . $commentaire;
        }
        
        $db->query(
            "INSERT INTO notifications (user_id, type, titre, message, lien) VALUES (?, 'systeme', ?, ?, ?)",
            [$absence['user_id'], $notif_titre, $notif_message, 'absences.php']
        );
        
        setFlashMessage('Demande d\'absence traitée', 'success');
        redirect('absences.php');
    }
    
    if ($action === 'create_retard' && $is_admin) {
        $retard_user_id = (int)$_POST['user_id'];
        $date_retard = sanitize($_POST['date_retard']);
        $heure_arrivee = sanitize($_POST['heure_arrivee']);
        $duree_minutes = (int)$_POST['duree_minutes'];
        $motif = sanitize($_POST['motif'] ?? '');
        $justifie = isset($_POST['justifie']) ? 1 : 0;
        
        $db->query(
            "INSERT INTO retards (user_id, date_retard, heure_arrivee, duree_minutes, motif, justifie, enregistre_par) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$retard_user_id, $date_retard, $heure_arrivee, $duree_minutes, $motif, $justifie, $user_id]
        );
        
        $db->query(
            "INSERT INTO notifications (user_id, type, titre, message, lien) VALUES (?, 'systeme', ?, ?, ?)",
            [
                $retard_user_id,
                'Retard enregistré',
                'Un retard de ' . $duree_minutes . ' minutes a été enregistré le ' . date('d/m/Y', strtotime($date_retard)) . ($justifie ? ' (justifié)' : ''),
                'absences.php'
            ]
        );
        
        setFlashMessage('Retard enregistré', 'success');
        redirect('absences.php');
    }
}

$filter_user = $_GET['user'] ?? '';
$filter_statut = $_GET['statut'] ?? '';
$filter_type = $_GET['type'] ?? '';

$where_conditions = [];
$params = [];

if ($filter_user) {
    $where_conditions[] = "a.user_id = ?";
    $params[] = $filter_user;
}

if ($filter_statut) {
    $where_conditions[] = "a.statut = ?";
    $params[] = $filter_statut;
}

if ($filter_type) {
    $where_conditions[] = "a.type = ?";
    $params[] = $filter_type;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$absences = $db->query("
    SELECT a.*, 
           u.nom, u.prenom, u.role,
           approuveur.nom as approuveur_nom, approuveur.prenom as approuveur_prenom
    FROM absences a
    INNER JOIN users u ON a.user_id = u.id
    LEFT JOIN users approuveur ON a.approuve_par = approuveur.id
    $where_clause
    ORDER BY a.date_debut DESC
", $params)->fetchAll();

$retards_where = [];
$retards_params = [];

if ($filter_user) {
    $retards_where[] = "r.user_id = ?";
    $retards_params[] = $filter_user;
}

$retards_where_clause = !empty($retards_where) ? 'WHERE ' . implode(' AND ', $retards_where) : '';

$retards = $db->query("
    SELECT r.*, 
           u.nom, u.prenom, u.role,
           enregistreur.nom as enregistreur_nom, enregistreur.prenom as enregistreur_prenom
    FROM retards r
    INNER JOIN users u ON r.user_id = u.id
    LEFT JOIN users enregistreur ON r.enregistre_par = enregistreur.id
    $retards_where_clause
    ORDER BY r.date_retard DESC
    LIMIT 50
", $retards_params)->fetchAll();

$stats = [];
$stats['absences_en_attente'] = $db->query("SELECT COUNT(*) as count FROM absences WHERE statut = 'en_attente'")->fetch()['count'];
$stats['absences_ce_mois'] = $db->query("SELECT COUNT(*) as count FROM absences WHERE MONTH(date_debut) = MONTH(CURDATE()) AND YEAR(date_debut) = YEAR(CURDATE())")->fetch()['count'];
$stats['retards_ce_mois'] = $db->query("SELECT COUNT(*) as count FROM retards WHERE MONTH(date_retard) = MONTH(CURDATE()) AND YEAR(date_retard) = YEAR(CURDATE())")->fetch()['count'];

$users_list = [];
if ($is_admin) {
    $users_list = $db->query("SELECT id, nom, prenom FROM users WHERE statut = 'actif' ORDER BY nom, prenom")->fetchAll();
}

include 'includes/header.php';
?>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><i class="fas fa-calendar-times"></i> Absences & Retards</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                    <li class="breadcrumb-item active">Absences & Retards</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <div class="row mb-3">
            <?php if ($is_admin): ?>
                <div class="col-md-4">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?php echo $stats['absences_en_attente']; ?></h3>
                            <p>Demandes en attente</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?php echo $stats['absences_ce_mois']; ?></h3>
                            <p>Absences ce mois</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3><?php echo $stats['retards_ce_mois']; ?></h3>
                            <p>Retards ce mois</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="row mb-3">
            <div class="col-md-12">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newAbsenceModal">
                    <i class="fas fa-plus"></i> Nouvelle demande d'absence
                </button>
                <?php if ($is_admin): ?>
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#newRetardModal">
                        <i class="fas fa-clock"></i> Enregistrer un retard
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($is_admin): ?>
        <div class="card mb-3">
            <div class="card-body">
                <form method="GET" id="filterForm" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Utilisateur</label>
                        <select name="user" class="form-control auto-filter">
                            <option value="">Tous</option>
                            <?php foreach ($users_list as $u): ?>
                                <option value="<?php echo $u['id']; ?>" <?php echo $filter_user == $u['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Statut</label>
                        <select name="statut" class="form-control auto-filter">
                            <option value="">Tous</option>
                            <option value="en_attente" <?php echo $filter_statut === 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                            <option value="approuve" <?php echo $filter_statut === 'approuve' ? 'selected' : ''; ?>>Approuvé</option>
                            <option value="refuse" <?php echo $filter_statut === 'refuse' ? 'selected' : ''; ?>>Refusé</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-control auto-filter">
                            <option value="">Tous</option>
                            <option value="conge" <?php echo $filter_type === 'conge' ? 'selected' : ''; ?>>Congé</option>
                            <option value="maladie" <?php echo $filter_type === 'maladie' ? 'selected' : ''; ?>>Maladie</option>
                            <option value="formation" <?php echo $filter_type === 'formation' ? 'selected' : ''; ?>>Formation</option>
                            <option value="autre" <?php echo $filter_type === 'autre' ? 'selected' : ''; ?>>Autre</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <a href="absences.php" class="btn btn-secondary w-100">
                            <i class="fas fa-times"></i> Réinitialiser
                        </a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <ul class="nav nav-tabs" id="absenceTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="absences-tab" data-bs-toggle="tab" data-bs-target="#absences" type="button">
                    <i class="fas fa-calendar-alt"></i> Absences
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="retards-tab" data-bs-toggle="tab" data-bs-target="#retards" type="button">
                    <i class="fas fa-clock"></i> Retards
                </button>
            </li>
        </ul>

        <div class="tab-content" id="absenceTabContent">
            <div class="tab-pane fade show active" id="absences" role="tabpanel">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-calendar-alt"></i> Liste des absences</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <?php if ($is_admin): ?>
                                            <th>Employé</th>
                                        <?php endif; ?>
                                        <th>Type</th>
                                        <th>Date début</th>
                                        <th>Date fin</th>
                                        <th>Durée</th>
                                        <th>Motif</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($absences)): ?>
                                        <tr>
                                            <td colspan="<?php echo $is_admin ? 8 : 7; ?>" class="text-center text-muted">Aucune absence enregistrée</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($absences as $absence): ?>
                                            <tr>
                                                <?php if ($is_admin): ?>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($absence['prenom'] . ' ' . $absence['nom']); ?></strong>
                                                    </td>
                                                <?php endif; ?>
                                                <td>
                                                    <span class="badge badge-<?php 
                                                        echo $absence['type'] === 'conge' ? 'primary' : 
                                                            ($absence['type'] === 'maladie' ? 'danger' : 
                                                            ($absence['type'] === 'formation' ? 'info' : 'secondary')); 
                                                    ?>">
                                                        <?php echo ucfirst($absence['type']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('d/m/Y', strtotime($absence['date_debut'])); ?></td>
                                                <td><?php echo date('d/m/Y', strtotime($absence['date_fin'])); ?></td>
                                                <td>
                                                    <?php 
                                                    $debut = new DateTime($absence['date_debut']);
                                                    $fin = new DateTime($absence['date_fin']);
                                                    $diff = $debut->diff($fin);
                                                    echo ($diff->days + 1) . ' jour' . ($diff->days > 0 ? 's' : '');
                                                    ?>
                                                </td>
                                                <td><?php echo htmlspecialchars(substr($absence['motif'], 0, 50)) . (strlen($absence['motif']) > 50 ? '...' : ''); ?></td>
                                                <td>
                                                    <span class="badge badge-<?php 
                                                        echo $absence['statut'] === 'approuve' ? 'success' : 
                                                            ($absence['statut'] === 'refuse' ? 'danger' : 'warning'); 
                                                    ?>">
                                                        <?php 
                                                        $statuts = ['en_attente' => 'En attente', 'approuve' => 'Approuvé', 'refuse' => 'Refusé'];
                                                        echo $statuts[$absence['statut']];
                                                        ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-info" onclick="viewAbsence(<?php echo $absence['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <?php if ($is_admin && $absence['statut'] === 'en_attente'): ?>
                                                        <button class="btn btn-sm btn-success" onclick="approveAbsence(<?php echo $absence['id']; ?>, 'approuve')">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" onclick="approveAbsence(<?php echo $absence['id']; ?>, 'refuse')">
                                                            <i class="fas fa-times"></i>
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
                </div>
            </div>

            <div class="tab-pane fade" id="retards" role="tabpanel">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-clock"></i> Liste des retards</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <?php if ($is_admin): ?>
                                            <th>Employé</th>
                                        <?php endif; ?>
                                        <th>Date</th>
                                        <th>Heure d'arrivée</th>
                                        <th>Durée</th>
                                        <th>Motif</th>
                                        <th>Justifié</th>
                                        <?php if ($is_admin): ?>
                                            <th>Enregistré par</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($retards)): ?>
                                        <tr>
                                            <td colspan="<?php echo $is_admin ? 7 : 5; ?>" class="text-center text-muted">Aucun retard enregistré</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($retards as $retard): ?>
                                            <tr>
                                                <?php if ($is_admin): ?>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($retard['prenom'] . ' ' . $retard['nom']); ?></strong>
                                                    </td>
                                                <?php endif; ?>
                                                <td><?php echo date('d/m/Y', strtotime($retard['date_retard'])); ?></td>
                                                <td><?php echo date('H:i', strtotime($retard['heure_arrivee'])); ?></td>
                                                <td>
                                                    <span class="badge badge-danger"><?php echo $retard['duree_minutes']; ?> min</span>
                                                </td>
                                                <td><?php echo htmlspecialchars($retard['motif'] ?: '-'); ?></td>
                                                <td>
                                                    <?php if ($retard['justifie']): ?>
                                                        <span class="badge badge-success"><i class="fas fa-check"></i> Oui</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-danger"><i class="fas fa-times"></i> Non</span>
                                                    <?php endif; ?>
                                                </td>
                                                <?php if ($is_admin): ?>
                                                    <td>
                                                        <small><?php echo htmlspecialchars($retard['enregistreur_prenom'] . ' ' . $retard['enregistreur_nom']); ?></small>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="newAbsenceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus"></i> Nouvelle demande d'absence</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create_absence">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Employé *</label>
                        <select name="user_id" class="form-control" required>
                            <option value="">Sélectionner...</option>
                            <?php foreach ($users_list as $u): ?>
                                <option value="<?php echo $u['id']; ?>">
                                    <?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type d'absence *</label>
                        <select name="type" class="form-control" required>
                            <option value="conge">Congé</option>
                            <option value="maladie">Maladie</option>
                            <option value="formation">Formation</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Date de début *</label>
                                <input type="date" name="date_debut" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Date de fin *</label>
                                <input type="date" name="date_fin" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Motif *</label>
                        <textarea name="motif" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer l'absence</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($is_admin): ?>
<div class="modal fade" id="newRetardModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-clock"></i> Enregistrer un retard</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create_retard">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Employé *</label>
                        <select name="user_id" class="form-control" required>
                            <option value="">Sélectionner...</option>
                            <?php foreach ($users_list as $u): ?>
                                <option value="<?php echo $u['id']; ?>">
                                    <?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Date *</label>
                                <input type="date" name="date_retard" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Heure d'arrivée *</label>
                                <input type="time" name="heure_arrivee" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Durée du retard (minutes) *</label>
                        <input type="number" name="duree_minutes" class="form-control" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Motif</label>
                        <textarea name="motif" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="justifie" class="form-check-input" id="justifieCheck">
                            <label class="form-check-label" for="justifieCheck">
                                Retard justifié
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger">Enregistrer le retard</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="approveAbsenceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-check-circle"></i> Traiter la demande</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="approveAbsenceForm">
                <input type="hidden" name="action" value="approve_absence">
                <input type="hidden" name="absence_id" id="approve_absence_id">
                <input type="hidden" name="statut" id="approve_statut">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Commentaire</label>
                        <textarea name="commentaire" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Confirmer</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
document.querySelectorAll('.auto-filter').forEach(element => {
    element.addEventListener('change', function() {
        document.getElementById('filterForm').submit();
    });
});

const absencesData = <?php echo json_encode($absences); ?>;

function viewAbsence(absenceId) {
    const absence = absencesData.find(a => a.id == absenceId);
    if (!absence) return;
    
    alert('Détails de l\'absence:\n\n' +
          'Type: ' + absence.type + '\n' +
          'Du: ' + absence.date_debut + '\n' +
          'Au: ' + absence.date_fin + '\n' +
          'Motif: ' + absence.motif + '\n' +
          'Statut: ' + absence.statut +
          (absence.commentaire_approbation ? '\n\nCommentaire: ' + absence.commentaire_approbation : ''));
}

<?php if ($is_admin): ?>
function approveAbsence(absenceId, statut) {
    document.getElementById('approve_absence_id').value = absenceId;
    document.getElementById('approve_statut').value = statut;
    
    const modal = new bootstrap.Modal(document.getElementById('approveAbsenceModal'));
    modal.show();
}
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>
