<?php
require_once 'config/config.php';
requireLogin();

if (!hasPermission('view_all_absences')) {
    setFlashMessage('Accès non autorisé', 'error');
    redirect('index.php');
}

$page_title = 'Gestion des absences et retards';
$db = new Database();
$user_id = $_SESSION['user_id'];
$is_admin = hasPermission('manage_absences');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'create_absence' && hasPermission('manage_absences')) {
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
    
    if ($action === 'approve_absence' && hasPermission('manage_absences')) {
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
    
    if ($action === 'create_retard' && hasPermission('manage_absences')) {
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

// === AUTO-DETECTION DES PRESENCES DU JOUR ===
$today = date('Y-m-d');
$presences_jour = [];

if ($is_admin) {
    // Tous les utilisateurs actifs
    $all_active_users = $db->query("
        SELECT id, nom, prenom, role 
        FROM users 
        WHERE statut = 'actif' 
        ORDER BY nom, prenom
    ")->fetchAll();
    
    foreach ($all_active_users as $u) {
        $user_status = [
            'id' => $u['id'],
            'nom' => $u['nom'],
            'prenom' => $u['prenom'],
            'role' => $u['role'],
            'statut' => 'absent',
            'detail' => 'Non présent',
            'badge_class' => 'danger'
        ];
        
        // Vérifier si l'utilisateur a une absence approuvée aujourd'hui
        $absence_today = $db->query("
            SELECT type FROM absences 
            WHERE user_id = ? AND statut = 'approuve' 
            AND date_debut <= ? AND date_fin >= ?
        ", [$u['id'], $today, $today])->fetch();
        
        if ($absence_today) {
            $type_labels = ['conge' => 'En congé', 'maladie' => 'Maladie', 'formation' => 'En formation', 'autre' => 'Autre absence'];
            $user_status['statut'] = 'en_conge';
            $user_status['detail'] = $type_labels[$absence_today['type']] ?? 'Absent (justifié)';
            $user_status['badge_class'] = 'info';
        } else {
            // Vérifier si l'utilisateur a un retard aujourd'hui (= il est venu mais en retard)
            $retard_today = $db->query("
                SELECT duree_minutes, heure_arrivee FROM retards 
                WHERE user_id = ? AND date_retard = ?
            ", [$u['id'], $today])->fetch();
            
            if ($retard_today) {
                $user_status['statut'] = 'en_retard';
                $user_status['detail'] = 'Arrivé à ' . date('H:i', strtotime($retard_today['heure_arrivee'])) . ' (+' . $retard_today['duree_minutes'] . ' min)';
                $user_status['badge_class'] = 'warning';
            } else {
                // Vérifier si l'utilisateur a complété des tâches ou envoyé des messages aujourd'hui
                $activity = $db->query("
                    SELECT 
                        (SELECT COUNT(*) FROM taches WHERE assigne_a = ? AND DATE(date_modification) = ?) +
                        (SELECT COUNT(*) FROM chat_messages WHERE user_id = ? AND DATE(date_creation) = ?) as total_activity
                ", [$u['id'], $today, $u['id'], $today])->fetch();
                
                if ($activity && $activity['total_activity'] > 0) {
                    $user_status['statut'] = 'present';
                    $user_status['detail'] = 'Présent (actif)';
                    $user_status['badge_class'] = 'success';
                }
                // Sinon reste 'absent' par défaut
            }
        }
        
        $presences_jour[] = $user_status;
    }
    
    // Compter les stats du jour
    $stats['presents_aujourdhui'] = count(array_filter($presences_jour, fn($p) => $p['statut'] === 'present'));
    $stats['absents_aujourdhui'] = count(array_filter($presences_jour, fn($p) => $p['statut'] === 'absent'));
    $stats['en_retard_aujourdhui'] = count(array_filter($presences_jour, fn($p) => $p['statut'] === 'en_retard'));
    $stats['en_conge_aujourdhui'] = count(array_filter($presences_jour, fn($p) => $p['statut'] === 'en_conge'));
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
        <?php if ($is_admin): ?>
        <div class="row mb-3">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?php echo $stats['presents_aujourdhui'] ?? 0; ?></h3>
                        <p>Présents aujourd'hui</p>
                    </div>
                    <div class="icon"><i class="fas fa-user-check"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3><?php echo $stats['absents_aujourdhui'] ?? 0; ?></h3>
                        <p>Absents aujourd'hui</p>
                    </div>
                    <div class="icon"><i class="fas fa-user-times"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3><?php echo $stats['en_retard_aujourdhui'] ?? 0; ?></h3>
                        <p>En retard aujourd'hui</p>
                    </div>
                    <div class="icon"><i class="fas fa-clock"></i></div>
                </div>
            </div>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?php echo $stats['en_conge_aujourdhui'] ?? 0; ?></h3>
                        <p>En congé/formation</p>
                    </div>
                    <div class="icon"><i class="fas fa-plane"></i></div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="row mb-3">
            <div class="col-md-12">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newAbsenceModal">
                    <i class="fas fa-plus"></i> Nouvelle demande d'absence
                </button>
                <?php if (hasPermission('manage_absences')): ?>
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#newRetardModal">
                        <i class="fas fa-clock"></i> Enregistrer un retard
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <?php if (hasPermission('manage_absences')): ?>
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
            <?php if ($is_admin): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="presences-tab" data-bs-toggle="tab" data-bs-target="#presences" type="button">
                    <i class="fas fa-users"></i> Présences du jour
                    <?php if (($stats['absents_aujourdhui'] ?? 0) > 0): ?>
                        <span class="badge bg-danger"><?php echo $stats['absents_aujourdhui']; ?></span>
                    <?php endif; ?>
                </button>
            </li>
            <?php endif; ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?php echo !$is_admin ? 'active' : ''; ?>" id="absences-tab" data-bs-toggle="tab" data-bs-target="#absences" type="button">
                    <i class="fas fa-calendar-alt"></i> Absences
                    <?php if (($stats['absences_en_attente'] ?? 0) > 0): ?>
                        <span class="badge bg-warning"><?php echo $stats['absences_en_attente']; ?></span>
                    <?php endif; ?>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="retards-tab" data-bs-toggle="tab" data-bs-target="#retards" type="button">
                    <i class="fas fa-clock"></i> Retards
                </button>
            </li>
        </ul>

        <div class="tab-content" id="absenceTabContent">
            <?php if ($is_admin): ?>
            <div class="tab-pane fade show active" id="presences" role="tabpanel">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title"><i class="fas fa-users"></i> Suivi des présences - <?php echo date('d/m/Y'); ?></h3>
                        <small class="text-muted">Détection automatique basée sur l'activité</small>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Collaborateur</th>
                                        <th>Rôle</th>
                                        <th>Statut</th>
                                        <th>Détail</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($presences_jour as $presence): ?>
                                        <tr class="<?php echo $presence['statut'] === 'absent' ? 'table-danger' : ($presence['statut'] === 'en_retard' ? 'table-warning' : ''); ?>">
                                            <td><strong><?php echo htmlspecialchars($presence['prenom'] . ' ' . $presence['nom']); ?></strong></td>
                                            <td><span class="badge badge-secondary"><?php echo ucfirst($presence['role']); ?></span></td>
                                            <td>
                                                <span class="badge badge-<?php echo $presence['badge_class']; ?>">
                                                    <?php 
                                                    $statut_icons = ['present' => 'fa-check-circle', 'absent' => 'fa-times-circle', 'en_retard' => 'fa-clock', 'en_conge' => 'fa-plane'];
                                                    $statut_labels = ['present' => 'Présent', 'absent' => 'Absent', 'en_retard' => 'En retard', 'en_conge' => 'En congé'];
                                                    ?>
                                                    <i class="fas <?php echo $statut_icons[$presence['statut']]; ?>"></i>
                                                    <?php echo $statut_labels[$presence['statut']]; ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($presence['detail']); ?></td>
                                            <td>
                                                <?php if ($presence['statut'] === 'absent'): ?>
                                                    <button class="btn btn-sm btn-outline-primary" onclick="quickAbsence(<?php echo $presence['id']; ?>, '<?php echo addslashes($presence['prenom'] . ' ' . $presence['nom']); ?>')" title="Enregistrer une absence">
                                                        <i class="fas fa-calendar-plus"></i> Justifier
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
            </div>
            <?php endif; ?>

            <div class="tab-pane fade <?php echo !$is_admin ? 'show active' : ''; ?>" id="absences" role="tabpanel">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-calendar-alt"></i> Liste des absences</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <?php if (hasPermission('manage_absences')): ?>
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
                                            <td colspan="<?php echo hasPermission('manage_absences') ? 8 : 7; ?>" class="text-center text-muted">Aucune absence enregistrée</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($absences as $absence): ?>
                                            <tr>
                                                <?php if (hasPermission('manage_absences')): ?>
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
                                        <?php if (hasPermission('manage_absences')): ?>
                                            <th>Employé</th>
                                        <?php endif; ?>
                                        <th>Date</th>
                                        <th>Heure d'arrivée</th>
                                        <th>Durée</th>
                                        <th>Motif</th>
                                        <th>Justifié</th>
                                        <?php if (hasPermission('manage_absences')): ?>
                                            <th>Enregistré par</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($retards)): ?>
                                        <tr>
                                            <td colspan="<?php echo hasPermission('manage_absences') ? 7 : 5; ?>" class="text-center text-muted">Aucun retard enregistré</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($retards as $retard): ?>
                                            <tr>
                                                <?php if (hasPermission('manage_absences')): ?>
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
                                                <?php if (hasPermission('manage_absences')): ?>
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

function quickAbsence(userId, userName) {
    const today = new Date().toISOString().split('T')[0];
    const absenceModal = document.querySelector('#newAbsenceModal');
    const userSelect = absenceModal.querySelector('select[name="user_id"]');
    const dateDebut = absenceModal.querySelector('input[name="date_debut"]');
    const dateFin = absenceModal.querySelector('input[name="date_fin"]');
    
    if (userSelect) userSelect.value = userId;
    if (dateDebut) dateDebut.value = today;
    if (dateFin) dateFin.value = today;
    
    const modal = new bootstrap.Modal(absenceModal);
    modal.show();
}
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>
