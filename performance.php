<?php
require_once 'config/config.php';
requireLogin();

if (!hasPermission('view_reports')) {
    setFlashMessage('Accès non autorisé', 'error');
    redirect('index.php');
}

$page_title = 'Suivi de la performance';
$db = new Database();

$filter_mois = $_GET['mois'] ?? date('m');
$filter_annee = $_GET['annee'] ?? date('Y');
$user_filter = $_GET['user'] ?? '';
$view_mode = $_GET['vue'] ?? 'equipe';

$date_debut = "$filter_annee-$filter_mois-01";
$date_fin = date('Y-m-t', strtotime($date_debut));

$user_condition = $user_filter ? "AND assigne_a = ?" : "";
$user_params_1 = $user_filter ? [$date_debut, (int)$user_filter] : [$date_debut];
$user_params_2 = $user_filter ? [$date_debut, (int)$user_filter] : [$date_debut];

$stats_globales = [];

$stmt = $db->query("
    SELECT COUNT(*) as total 
    FROM taches 
    WHERE date_creation >= ? AND date_creation <= '$date_fin 23:59:59'
    $user_condition",
    $user_params_1
);
$stats_globales['taches_creees'] = $stmt->fetch()['total'];

$stmt = $db->query("
    SELECT COUNT(*) as total 
    FROM taches 
    WHERE statut = 'termine' AND date_completion >= ? AND date_completion <= '$date_fin 23:59:59'
    $user_condition",
    $user_params_2
);
$stats_globales['taches_terminees'] = $stmt->fetch()['total'];

$stmt = $db->query("
    SELECT COUNT(*) as total 
    FROM taches 
    WHERE statut = 'termine' AND date_limite >= date_completion AND date_completion >= ? AND date_completion <= '$date_fin 23:59:59'
    $user_condition",
    $user_params_2
);
$stats_globales['taches_dans_delais'] = $stmt->fetch()['total'];

$taux_completion = $stats_globales['taches_creees'] > 0 
    ? round(($stats_globales['taches_terminees'] / $stats_globales['taches_creees']) * 100, 1) 
    : 0;

$taux_respect_delais = $stats_globales['taches_terminees'] > 0 
    ? round(($stats_globales['taches_dans_delais'] / $stats_globales['taches_terminees']) * 100, 1) 
    : 0;

// Absences & retards pour la période
$abs_condition = $user_filter ? "AND a.user_id = ?" : "";
$abs_params = $user_filter ? [$date_debut, $date_fin, (int)$user_filter] : [$date_debut, $date_fin];

$stats_globales['total_absences'] = $db->query("
    SELECT COUNT(*) as total FROM absences a
    WHERE a.statut = 'approuve' AND a.date_debut >= ? AND a.date_debut <= ?
    $abs_condition
", $abs_params)->fetch()['total'];

$ret_condition = $user_filter ? "AND r.user_id = ?" : "";
$ret_params = $user_filter ? [$date_debut, $date_fin, (int)$user_filter] : [$date_debut, $date_fin];

$stats_globales['total_retards'] = $db->query("
    SELECT COUNT(*) as total FROM retards r
    WHERE r.date_retard >= ? AND r.date_retard <= ?
    $ret_condition
", $ret_params)->fetch()['total'];

// Jours d'absence totaux
$stats_globales['jours_absence'] = $db->query("
    SELECT COALESCE(SUM(DATEDIFF(LEAST(a.date_fin, '$date_fin'), GREATEST(a.date_debut, '$date_debut')) + 1), 0) as total
    FROM absences a
    WHERE a.statut = 'approuve' AND a.date_fin >= ? AND a.date_debut <= ?
    $abs_condition
", $abs_params)->fetch()['total'];

$performance_users = $db->query("
    SELECT 
        u.id, u.nom, u.prenom, u.role,
        COUNT(t.id) as total_taches,
        SUM(CASE WHEN t.statut = 'termine' THEN 1 ELSE 0 END) as taches_terminees,
        SUM(CASE WHEN t.statut = 'termine' AND t.date_limite >= t.date_completion THEN 1 ELSE 0 END) as taches_dans_delais,
        AVG(CASE WHEN t.statut = 'termine' THEN t.pourcentage_avancement ELSE NULL END) as avg_completion,
        (SELECT COUNT(*) FROM absences WHERE user_id = u.id AND statut = 'approuve' AND date_debut >= '$date_debut' AND date_debut <= '$date_fin') as nb_absences,
        (SELECT COUNT(*) FROM retards WHERE user_id = u.id AND date_retard >= '$date_debut' AND date_retard <= '$date_fin') as nb_retards
    FROM users u
    LEFT JOIN taches t ON u.id = t.assigne_a AND t.date_creation >= '$date_debut' AND t.date_creation <= '$date_fin 23:59:59'
    WHERE u.statut = 'actif'
    " . ($user_filter ? "AND u.id = ?" : "") . "
    GROUP BY u.id
    ORDER BY taches_terminees DESC
", $user_filter ? [(int)$user_filter] : [])->fetchAll();

$taches_par_jour = $db->query("
    SELECT 
        DATE(date_creation) as jour,
        COUNT(*) as creees,
        SUM(CASE WHEN statut = 'termine' THEN 1 ELSE 0 END) as terminees
    FROM taches
    WHERE date_creation >= ? AND date_creation <= '$date_fin 23:59:59'
    " . ($user_filter ? "AND assigne_a = ?" : "") . "
    GROUP BY DATE(date_creation)
    ORDER BY jour ASC
", $user_filter ? [$date_debut, (int)$user_filter] : [$date_debut])->fetchAll();

$taches_par_priorite = $db->query("
    SELECT priorite, COUNT(*) as count
    FROM taches
    WHERE date_creation >= ? AND date_creation <= '$date_fin 23:59:59'
    " . ($user_filter ? "AND assigne_a = ?" : "") . "
    GROUP BY priorite
", $user_filter ? [$date_debut, (int)$user_filter] : [$date_debut])->fetchAll();

// Performance par statut pour le graphique d'ensemble
$taches_par_statut = $db->query("
    SELECT statut, COUNT(*) as count
    FROM taches
    WHERE date_creation >= ? AND date_creation <= '$date_fin 23:59:59'
    " . ($user_filter ? "AND assigne_a = ?" : "") . "
    GROUP BY statut
", $user_filter ? [$date_debut, (int)$user_filter] : [$date_debut])->fetchAll();

$users = $db->query("SELECT id, nom, prenom FROM users WHERE statut = 'actif' ORDER BY nom, prenom")->fetchAll();

$mois_labels = [
    '01' => 'Janvier', '02' => 'Février', '03' => 'Mars', '04' => 'Avril',
    '05' => 'Mai', '06' => 'Juin', '07' => 'Juillet', '08' => 'Août',
    '09' => 'Septembre', '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre'
];

include 'includes/header.php';
?>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Suivi de la performance</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                    <li class="breadcrumb-item active">Performance</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" id="filterForm" class="row g-3 align-items-end">
                    <div class="col-md-2">
                        <label class="form-label">Mois</label>
                        <select name="mois" class="form-control auto-filter">
                            <?php foreach ($mois_labels as $num => $label): ?>
                                <option value="<?php echo $num; ?>" <?php echo $filter_mois === $num ? 'selected' : ''; ?>>
                                    <?php echo $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Année</label>
                        <select name="annee" class="form-control auto-filter">
                            <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                                <option value="<?php echo $y; ?>" <?php echo $filter_annee == $y ? 'selected' : ''; ?>>
                                    <?php echo $y; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Collaborateur</label>
                        <select name="user" class="form-control auto-filter">
                            <option value="">Toute l'équipe</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?php echo $u['id']; ?>" <?php echo $user_filter == $u['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Vue</label>
                        <select name="vue" class="form-control auto-filter">
                            <option value="equipe" <?php echo $view_mode === 'equipe' ? 'selected' : ''; ?>>Vue équipe</option>
                            <option value="individuel" <?php echo $view_mode === 'individuel' ? 'selected' : ''; ?>>Vue individuelle</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <a href="performance.php" class="btn btn-secondary w-100">
                            <i class="fas fa-times"></i> Réinitialiser
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <div class="alert alert-info">
            <i class="fas fa-calendar"></i> <strong>Période :</strong> 
            <?php echo $mois_labels[$filter_mois] . ' ' . $filter_annee; ?>
            <?php if ($user_filter): ?>
                &mdash; <?php 
                    $filtered_user = array_filter($users, fn($u) => $u['id'] == $user_filter);
                    $fu = reset($filtered_user);
                    if ($fu) echo htmlspecialchars($fu['prenom'] . ' ' . $fu['nom']);
                ?>
            <?php else: ?>
                &mdash; Toute l'équipe
            <?php endif; ?>
        </div>

        <div class="row">
            <div class="col-lg-2 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?php echo $stats_globales['taches_creees']; ?></h3>
                        <p>Tâches créées</p>
                    </div>
                    <div class="icon"><i class="fas fa-plus-circle"></i></div>
                </div>
            </div>
            <div class="col-lg-2 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?php echo $stats_globales['taches_terminees']; ?></h3>
                        <p>Terminées</p>
                    </div>
                    <div class="icon"><i class="fas fa-check-circle"></i></div>
                </div>
            </div>
            <div class="col-lg-2 col-6">
                <div class="small-box bg-primary">
                    <div class="inner">
                        <h3><?php echo $taux_completion; ?>%</h3>
                        <p>Complétion</p>
                    </div>
                    <div class="icon"><i class="fas fa-percentage"></i></div>
                </div>
            </div>
            <div class="col-lg-2 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3><?php echo $taux_respect_delais; ?>%</h3>
                        <p>Respect délais</p>
                    </div>
                    <div class="icon"><i class="fas fa-clock"></i></div>
                </div>
            </div>
            <div class="col-lg-2 col-6">
                <div class="small-box bg-danger">
                    <div class="inner">
                        <h3><?php echo $stats_globales['total_absences']; ?></h3>
                        <p>Absences</p>
                    </div>
                    <div class="icon"><i class="fas fa-user-times"></i></div>
                </div>
            </div>
            <div class="col-lg-2 col-6">
                <div class="small-box bg-secondary">
                    <div class="inner">
                        <h3><?php echo $stats_globales['total_retards']; ?></h3>
                        <p>Retards</p>
                    </div>
                    <div class="icon"><i class="fas fa-clock"></i></div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-pie"></i> Statut des tâches</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="statutChart" style="height: 250px;"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-pie"></i> Par priorité</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="prioriteChart" style="height: 250px;"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-bar"></i> Absences & Retards</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="absencesChart" style="height: 250px;"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-line"></i> Évolution des tâches - <?php echo $mois_labels[$filter_mois] . ' ' . $filter_annee; ?></h3>
                    </div>
                    <div class="card-body">
                        <canvas id="evolutionChart" style="height: 300px;"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-users"></i> Performance par collaborateur - <?php echo $mois_labels[$filter_mois] . ' ' . $filter_annee; ?></h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Collaborateur</th>
                                        <th>Rôle</th>
                                        <th>Tâches</th>
                                        <th>Terminées</th>
                                        <th>Complétion</th>
                                        <th>Délais</th>
                                        <th>Absences</th>
                                        <th>Retards</th>
                                        <th>Score</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($performance_users as $user): ?>
                                        <?php
                                        $user_taux_completion = $user['total_taches'] > 0 
                                            ? round(($user['taches_terminees'] / $user['total_taches']) * 100, 1) 
                                            : 0;
                                        $user_taux_delais = $user['taches_terminees'] > 0 
                                            ? round(($user['taches_dans_delais'] / $user['taches_terminees']) * 100, 1) 
                                            : 0;
                                        // Score intègre absences/retards comme pénalités
                                        $penalite = min(30, ($user['nb_absences'] * 5) + ($user['nb_retards'] * 2));
                                        $performance_score = max(0, round((($user_taux_completion + $user_taux_delais) / 2) - $penalite, 1));
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="performance.php?mois=<?php echo $filter_mois; ?>&annee=<?php echo $filter_annee; ?>&user=<?php echo $user['id']; ?>&vue=individuel" class="text-dark">
                                                    <strong><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></strong>
                                                </a>
                                            </td>
                                            <td><span class="badge badge-info"><?php echo ucfirst($user['role']); ?></span></td>
                                            <td><?php echo $user['total_taches']; ?></td>
                                            <td><?php echo $user['taches_terminees']; ?></td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar bg-<?php echo $user_taux_completion >= 80 ? 'success' : ($user_taux_completion >= 50 ? 'warning' : 'danger'); ?>" 
                                                         style="width: <?php echo $user_taux_completion; ?>%">
                                                        <?php echo $user_taux_completion; ?>%
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar bg-<?php echo $user_taux_delais >= 80 ? 'success' : ($user_taux_delais >= 50 ? 'warning' : 'danger'); ?>" 
                                                         style="width: <?php echo $user_taux_delais; ?>%">
                                                        <?php echo $user_taux_delais; ?>%
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($user['nb_absences'] > 0): ?>
                                                    <span class="badge badge-danger"><?php echo $user['nb_absences']; ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">0</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($user['nb_retards'] > 0): ?>
                                                    <span class="badge badge-warning"><?php echo $user['nb_retards']; ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">0</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge badge-<?php echo $performance_score >= 80 ? 'success' : ($performance_score >= 50 ? 'warning' : 'danger'); ?> badge-lg" style="font-size: 1em;">
                                                    <?php echo $performance_score; ?>%
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tachesParJour = <?php echo json_encode($taches_par_jour); ?>;
    const prioriteData = <?php echo json_encode($taches_par_priorite); ?>;
    const statutData = <?php echo json_encode($taches_par_statut); ?>;
    
    // Graphique évolution
    const evolutionCtx = document.getElementById('evolutionChart').getContext('2d');
    new Chart(evolutionCtx, {
        type: 'line',
        data: {
            labels: tachesParJour.map(item => {
                const date = new Date(item.jour);
                return date.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit' });
            }),
            datasets: [
                {
                    label: 'Tâches créées',
                    data: tachesParJour.map(item => item.creees),
                    borderColor: '#0066cc',
                    backgroundColor: 'rgba(0, 102, 204, 0.1)',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Tâches terminées',
                    data: tachesParJour.map(item => item.terminees),
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.4,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });
    
    // Graphique statut des tâches
    const statutLabels = { 'a_faire': 'À faire', 'en_cours': 'En cours', 'termine': 'Terminé' };
    const statutColors = { 'a_faire': '#6c757d', 'en_cours': '#17a2b8', 'termine': '#28a745' };
    
    const statutCtx = document.getElementById('statutChart').getContext('2d');
    new Chart(statutCtx, {
        type: 'doughnut',
        data: {
            labels: statutData.map(item => statutLabels[item.statut] || item.statut),
            datasets: [{
                data: statutData.map(item => item.count),
                backgroundColor: statutData.map(item => statutColors[item.statut] || '#999'),
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });
    
    // Graphique priorité
    const prioriteLabels = { 'haute': 'Haute', 'moyenne': 'Moyenne', 'faible': 'Faible' };
    const prioriteCtx = document.getElementById('prioriteChart').getContext('2d');
    new Chart(prioriteCtx, {
        type: 'doughnut',
        data: {
            labels: prioriteData.map(item => prioriteLabels[item.priorite] || item.priorite),
            datasets: [{
                data: prioriteData.map(item => item.count),
                backgroundColor: ['#dc3545', '#ffc107', '#17a2b8'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });
    
    // Graphique absences & retards
    const absencesCtx = document.getElementById('absencesChart').getContext('2d');
    new Chart(absencesCtx, {
        type: 'bar',
        data: {
            labels: ['Absences', 'Retards', 'Jours perdus'],
            datasets: [{
                label: 'Ce mois',
                data: [
                    <?php echo $stats_globales['total_absences']; ?>,
                    <?php echo $stats_globales['total_retards']; ?>,
                    <?php echo $stats_globales['jours_absence']; ?>
                ],
                backgroundColor: ['#dc3545', '#ffc107', '#6c757d'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });
    
    document.querySelectorAll('.auto-filter').forEach(element => {
        element.addEventListener('change', function() {
            document.getElementById('filterForm').submit();
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>
