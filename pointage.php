<?php
require_once 'config/config.php';
requireLogin();

$page_title = 'Pointage';
$db = new Database();
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$is_admin = hasPermission('manage_absences');

// Configuration des horaires
$heure_debut_travail = '08:30:00';
$heure_fin_travail = '17:30:00';
$tolerance_retard = 15; // minutes de tolérance

$today = date('Y-m-d');
$now = date('H:i:s');

// Récupérer le pointage du jour pour l'utilisateur
$pointage_jour = $db->query(
    "SELECT * FROM pointages WHERE user_id = ? AND date_pointage = ?",
    [$user_id, $today]
)->fetch();

// Actions de pointage
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    // Pointage d'arrivée
    if ($action === 'pointer_arrivee') {
        $heure_arrivee = date('H:i:s');
        
        // Calculer le retard
        $retard_minutes = 0;
        $statut = 'present';
        
        $debut = new DateTime($heure_debut_travail);
        $arrivee = new DateTime($heure_arrivee);
        
        if ($arrivee > $debut) {
            $diff = $debut->diff($arrivee);
            $retard_minutes = ($diff->h * 60) + $diff->i;
            
            if ($retard_minutes > $tolerance_retard) {
                $statut = 'retard';
                
                // Enregistrer automatiquement le retard dans la table retards
                $db->query(
                    "INSERT INTO retards (user_id, date_retard, heure_arrivee, duree_minutes, motif, justifie, enregistre_par) VALUES (?, ?, ?, ?, 'Retard automatique via pointage', 0, ?)",
                    [$user_id, $today, $heure_arrivee, $retard_minutes, $user_id]
                );
            }
        }
        
        if ($pointage_jour) {
            $db->query(
                "UPDATE pointages SET heure_arrivee = ?, statut = ?, retard_minutes = ? WHERE id = ?",
                [$heure_arrivee, $statut, $retard_minutes, $pointage_jour['id']]
            );
        } else {
            $db->query(
                "INSERT INTO pointages (user_id, date_pointage, heure_arrivee, statut, retard_minutes) VALUES (?, ?, ?, ?, ?)",
                [$user_id, $today, $heure_arrivee, $statut, $retard_minutes]
            );
        }
        
        if ($statut === 'retard') {
            setFlashMessage("Pointage enregistré à $heure_arrivee. Retard de $retard_minutes minutes.", 'warning');
        } else {
            setFlashMessage("Pointage d'arrivée enregistré à $heure_arrivee", 'success');
        }
        redirect('pointage.php');
    }
    
    // Pointage de départ
    if ($action === 'pointer_depart') {
        $heure_depart = date('H:i:s');
        
        if ($pointage_jour) {
            $db->query(
                "UPDATE pointages SET heure_depart = ? WHERE id = ?",
                [$heure_depart, $pointage_jour['id']]
            );
            setFlashMessage("Pointage de départ enregistré à $heure_depart", 'success');
        } else {
            setFlashMessage("Vous devez d'abord pointer votre arrivée", 'error');
        }
        redirect('pointage.php');
    }
    
    // Marquer absent (admin)
    if ($action === 'marquer_absent' && $is_admin) {
        $absence_user_id = (int)$_POST['user_id'];
        $date_absence = sanitize($_POST['date_absence']);
        $motif = sanitize($_POST['motif'] ?? 'Absence non justifiée');
        
        // Vérifier si un pointage existe déjà
        $existing = $db->query(
            "SELECT id FROM pointages WHERE user_id = ? AND date_pointage = ?",
            [$absence_user_id, $date_absence]
        )->fetch();
        
        if ($existing) {
            $db->query(
                "UPDATE pointages SET statut = 'absent', notes = ? WHERE id = ?",
                [$motif, $existing['id']]
            );
        } else {
            $db->query(
                "INSERT INTO pointages (user_id, date_pointage, statut, notes) VALUES (?, ?, 'absent', ?)",
                [$absence_user_id, $date_absence, $motif]
            );
        }
        
        // Enregistrer dans la table absences
        $db->query(
            "INSERT INTO absences (user_id, type, date_debut, date_fin, motif, statut, approuve_par, date_approbation) VALUES (?, 'autre', ?, ?, ?, 'approuve', ?, NOW())",
            [$absence_user_id, $date_absence, $date_absence, $motif, $user_id]
        );
        
        // Notifier l'employé
        $db->query(
            "INSERT INTO notifications (user_id, type, titre, message, lien) VALUES (?, 'systeme', ?, ?, ?)",
            [$absence_user_id, 'Absence enregistrée', "Une absence a été enregistrée pour le " . date('d/m/Y', strtotime($date_absence)), 'pointage.php']
        );
        
        setFlashMessage('Absence enregistrée', 'success');
        redirect('pointage.php');
    }
}

// Recharger le pointage du jour après les actions
$pointage_jour = $db->query(
    "SELECT * FROM pointages WHERE user_id = ? AND date_pointage = ?",
    [$user_id, $today]
)->fetch();

// Récupérer l'historique des pointages de l'utilisateur
$mes_pointages = $db->query("
    SELECT * FROM pointages 
    WHERE user_id = ? 
    ORDER BY date_pointage DESC 
    LIMIT 30
", [$user_id])->fetchAll();

// Pour les admins: récupérer tous les pointages du jour
$pointages_jour = [];
$users_sans_pointage = [];
if ($is_admin) {
    $pointages_jour = $db->query("
        SELECT p.*, u.nom, u.prenom, u.role
        FROM pointages p
        INNER JOIN users u ON p.user_id = u.id
        WHERE p.date_pointage = ?
        ORDER BY p.heure_arrivee ASC
    ", [$today])->fetchAll();
    
    // Utilisateurs actifs sans pointage aujourd'hui
    $users_sans_pointage = $db->query("
        SELECT u.id, u.nom, u.prenom, u.role
        FROM users u
        WHERE u.statut = 'actif'
        AND u.id NOT IN (SELECT user_id FROM pointages WHERE date_pointage = ?)
        ORDER BY u.nom, u.prenom
    ", [$today])->fetchAll();
    
    // Liste de tous les utilisateurs pour le formulaire
    $all_users = $db->query("SELECT id, nom, prenom FROM users WHERE statut = 'actif' ORDER BY nom, prenom")->fetchAll();
}

// Stats du mois
$debut_mois = date('Y-m-01');
$fin_mois = date('Y-m-t');
$stats_mois = $db->query("
    SELECT 
        COUNT(CASE WHEN statut = 'present' THEN 1 END) as presents,
        COUNT(CASE WHEN statut = 'retard' THEN 1 END) as retards,
        COUNT(CASE WHEN statut = 'absent' THEN 1 END) as absents,
        SUM(retard_minutes) as total_retard_minutes
    FROM pointages 
    WHERE user_id = ? AND date_pointage BETWEEN ? AND ?
", [$user_id, $debut_mois, $fin_mois])->fetch();

include 'includes/header.php';
?>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><i class="fas fa-clock"></i> Pointage</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                    <li class="breadcrumb-item active">Pointage</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <!-- Horloge et boutons de pointage -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h3 class="card-title"><i class="fas fa-clock"></i> Pointage du jour - <?php echo date('d/m/Y'); ?></h3>
                    </div>
                    <div class="card-body text-center">
                        <div id="horloge" style="font-size: 3rem; font-weight: bold; color: #7AC143; margin-bottom: 20px;">
                            <?php echo date('H:i:s'); ?>
                        </div>
                        
                        <div class="mb-3">
                            <small class="text-muted">Horaires de travail: <?php echo substr($heure_debut_travail, 0, 5); ?> - <?php echo substr($heure_fin_travail, 0, 5); ?></small>
                        </div>
                        
                        <?php if (!$pointage_jour || !$pointage_jour['heure_arrivee']): ?>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="pointer_arrivee">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="fas fa-sign-in-alt"></i> Pointer mon arrivée
                                </button>
                            </form>
                        <?php elseif (!$pointage_jour['heure_depart']): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> Arrivée pointée à <strong><?php echo substr($pointage_jour['heure_arrivee'], 0, 5); ?></strong>
                                <?php if ($pointage_jour['statut'] === 'retard'): ?>
                                    <br><span class="text-warning"><i class="fas fa-exclamation-triangle"></i> Retard de <?php echo $pointage_jour['retard_minutes']; ?> minutes</span>
                                <?php endif; ?>
                            </div>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="pointer_depart">
                                <button type="submit" class="btn btn-danger btn-lg">
                                    <i class="fas fa-sign-out-alt"></i> Pointer mon départ
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-check-double"></i> Journée complète
                                <br>Arrivée: <strong><?php echo substr($pointage_jour['heure_arrivee'], 0, 5); ?></strong>
                                - Départ: <strong><?php echo substr($pointage_jour['heure_depart'], 0, 5); ?></strong>
                                <?php if ($pointage_jour['statut'] === 'retard'): ?>
                                    <br><span class="text-warning"><i class="fas fa-exclamation-triangle"></i> Retard de <?php echo $pointage_jour['retard_minutes']; ?> minutes</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-bar"></i> Mes statistiques du mois</h3>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="info-box bg-success mb-0">
                                    <div class="inner">
                                        <h3><?php echo $stats_mois['presents'] ?? 0; ?></h3>
                                        <p>Présences</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="info-box bg-warning mb-0">
                                    <div class="inner">
                                        <h3><?php echo $stats_mois['retards'] ?? 0; ?></h3>
                                        <p>Retards</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="info-box bg-danger mb-0">
                                    <div class="inner">
                                        <h3><?php echo $stats_mois['absents'] ?? 0; ?></h3>
                                        <p>Absences</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php if (($stats_mois['total_retard_minutes'] ?? 0) > 0): ?>
                            <div class="mt-3 text-center">
                                <small class="text-muted">
                                    Total retard ce mois: <strong><?php echo floor($stats_mois['total_retard_minutes'] / 60); ?>h <?php echo $stats_mois['total_retard_minutes'] % 60; ?>min</strong>
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($is_admin): ?>
        <!-- Section Admin: Pointages du jour -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title"><i class="fas fa-users"></i> Pointages du jour</h3>
                        <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#marquerAbsentModal">
                            <i class="fas fa-user-times"></i> Marquer absent
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Employé</th>
                                        <th>Arrivée</th>
                                        <th>Départ</th>
                                        <th>Statut</th>
                                        <th>Retard</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pointages_jour as $p): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($p['prenom'] . ' ' . $p['nom']); ?></strong></td>
                                            <td>
                                                <?php if ($p['heure_arrivee']): ?>
                                                    <span class="text-success"><?php echo substr($p['heure_arrivee'], 0, 5); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($p['heure_depart']): ?>
                                                    <span class="text-danger"><?php echo substr($p['heure_depart'], 0, 5); ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $badge_class = $p['statut'] === 'present' ? 'success' : ($p['statut'] === 'retard' ? 'warning' : 'danger');
                                                $statut_label = $p['statut'] === 'present' ? 'Présent' : ($p['statut'] === 'retard' ? 'Retard' : 'Absent');
                                                ?>
                                                <span class="badge badge-<?php echo $badge_class; ?>"><?php echo $statut_label; ?></span>
                                            </td>
                                            <td>
                                                <?php if ($p['retard_minutes'] > 0): ?>
                                                    <span class="text-warning"><?php echo $p['retard_minutes']; ?> min</span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php foreach ($users_sans_pointage as $u): ?>
                                        <tr class="table-danger">
                                            <td><strong><?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?></strong></td>
                                            <td colspan="2" class="text-center text-muted">Pas encore pointé</td>
                                            <td><span class="badge badge-secondary">En attente</span></td>
                                            <td>-</td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (empty($pointages_jour) && empty($users_sans_pointage)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">Aucun pointage aujourd'hui</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Historique personnel -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-history"></i> Mon historique de pointage</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Arrivée</th>
                                <th>Départ</th>
                                <th>Statut</th>
                                <th>Retard</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($mes_pointages)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">Aucun historique de pointage</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($mes_pointages as $p): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($p['date_pointage'])); ?></td>
                                        <td>
                                            <?php if ($p['heure_arrivee']): ?>
                                                <?php echo substr($p['heure_arrivee'], 0, 5); ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($p['heure_depart']): ?>
                                                <?php echo substr($p['heure_depart'], 0, 5); ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $badge_class = $p['statut'] === 'present' ? 'success' : ($p['statut'] === 'retard' ? 'warning' : ($p['statut'] === 'absent' ? 'danger' : 'info'));
                                            $statut_label = ['present' => 'Présent', 'retard' => 'Retard', 'absent' => 'Absent', 'conge' => 'Congé'][$p['statut']] ?? $p['statut'];
                                            ?>
                                            <span class="badge badge-<?php echo $badge_class; ?>"><?php echo $statut_label; ?></span>
                                        </td>
                                        <td>
                                            <?php if ($p['retard_minutes'] > 0): ?>
                                                <span class="text-warning"><?php echo $p['retard_minutes']; ?> min</span>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($p['notes'] ?? '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if ($is_admin): ?>
<div class="modal fade" id="marquerAbsentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-user-times"></i> Marquer un employé absent</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="marquer_absent">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Employé *</label>
                        <select name="user_id" class="form-control" required>
                            <option value="">Sélectionner...</option>
                            <?php foreach ($all_users as $u): ?>
                                <option value="<?php echo $u['id']; ?>">
                                    <?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date *</label>
                        <input type="date" name="date_absence" class="form-control" value="<?php echo $today; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Motif</label>
                        <textarea name="motif" class="form-control" rows="2" placeholder="Absence non justifiée"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger">Marquer absent</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
// Horloge en temps réel
function updateClock() {
    const now = new Date();
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const seconds = String(now.getSeconds()).padStart(2, '0');
    document.getElementById('horloge').textContent = `${hours}:${minutes}:${seconds}`;
}
setInterval(updateClock, 1000);
</script>

<?php include 'includes/footer.php'; ?>
