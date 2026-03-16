<?php
require_once 'config/config.php';
requireLogin();

if (!hasPermission('view_reports')) {
    setFlashMessage('Accès non autorisé', 'error');
    redirect('index.php');
}

$page_title = 'Suivi de la performance';
$db = new Database();

$periode = $_GET['periode'] ?? '30';
$user_filter = $_GET['user'] ?? '';

$date_debut = date('Y-m-d', strtotime("-$periode days"));

$stats_globales = [];

$stmt = $db->query("
    SELECT COUNT(*) as total 
    FROM taches 
    WHERE date_creation >= ?
    " . ($user_filter ? "AND assigne_a = $user_filter" : ""),
    [$date_debut]
);
$stats_globales['taches_creees'] = $stmt->fetch()['total'];

$stmt = $db->query("
    SELECT COUNT(*) as total 
    FROM taches 
    WHERE statut = 'termine' AND date_completion >= ?
    " . ($user_filter ? "AND assigne_a = $user_filter" : ""),
    [$date_debut]
);
$stats_globales['taches_terminees'] = $stmt->fetch()['total'];

$stmt = $db->query("
    SELECT COUNT(*) as total 
    FROM taches 
    WHERE statut = 'termine' AND date_limite >= date_completion AND date_completion >= ?
    " . ($user_filter ? "AND assigne_a = $user_filter" : ""),
    [$date_debut]
);
$stats_globales['taches_dans_delais'] = $stmt->fetch()['total'];

$taux_completion = $stats_globales['taches_creees'] > 0 
    ? round(($stats_globales['taches_terminees'] / $stats_globales['taches_creees']) * 100, 1) 
    : 0;

$taux_respect_delais = $stats_globales['taches_terminees'] > 0 
    ? round(($stats_globales['taches_dans_delais'] / $stats_globales['taches_terminees']) * 100, 1) 
    : 0;

$performance_users = $db->query("
    SELECT 
        u.id, u.nom, u.prenom, u.role,
        COUNT(t.id) as total_taches,
        SUM(CASE WHEN t.statut = 'termine' THEN 1 ELSE 0 END) as taches_terminees,
        SUM(CASE WHEN t.statut = 'termine' AND t.date_limite >= t.date_completion THEN 1 ELSE 0 END) as taches_dans_delais,
        AVG(CASE WHEN t.statut = 'termine' THEN t.pourcentage_avancement ELSE NULL END) as avg_completion
    FROM users u
    LEFT JOIN taches t ON u.id = t.assigne_a AND t.date_creation >= ?
    WHERE u.statut = 'actif'
    " . ($user_filter ? "AND u.id = $user_filter" : "") . "
    GROUP BY u.id
    ORDER BY taches_terminees DESC
", [$date_debut])->fetchAll();

$taches_par_jour = $db->query("
    SELECT 
        DATE(date_creation) as jour,
        COUNT(*) as creees,
        SUM(CASE WHEN statut = 'termine' THEN 1 ELSE 0 END) as terminees
    FROM taches
    WHERE date_creation >= ?
    " . ($user_filter ? "AND assigne_a = $user_filter" : "") . "
    GROUP BY DATE(date_creation)
    ORDER BY jour ASC
", [$date_debut])->fetchAll();

$taches_par_priorite = $db->query("
    SELECT priorite, COUNT(*) as count
    FROM taches
    WHERE date_creation >= ?
    " . ($user_filter ? "AND assigne_a = $user_filter" : "") . "
    GROUP BY priorite
", [$date_debut])->fetchAll();

$users = $db->query("SELECT id, nom, prenom FROM users WHERE statut = 'actif' ORDER BY nom, prenom")->fetchAll();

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
                <form method="GET" id="filterForm" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Période</label>
                        <select name="periode" class="form-control auto-filter">
                            <option value="7" <?php echo $periode === '7' ? 'selected' : ''; ?>>7 derniers jours</option>
                            <option value="30" <?php echo $periode === '30' ? 'selected' : ''; ?>>30 derniers jours</option>
                            <option value="90" <?php echo $periode === '90' ? 'selected' : ''; ?>>90 derniers jours</option>
                            <option value="365" <?php echo $periode === '365' ? 'selected' : ''; ?>>1 an</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4">
                        <label class="form-label">Utilisateur</label>
                        <select name="user" class="form-control auto-filter">
                            <option value="">Tous</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?php echo $u['id']; ?>" <?php echo $user_filter == $u['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4 d-flex align-items-end">
                        <a href="performance.php" class="btn btn-secondary w-100">
                            <i class="fas fa-times"></i> Réinitialiser
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?php echo $stats_globales['taches_creees']; ?></h3>
                        <p>Tâches créées</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-plus-circle"></i>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?php echo $stats_globales['taches_terminees']; ?></h3>
                        <p>Tâches terminées</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-6">
                <div class="small-box bg-primary">
                    <div class="inner">
                        <h3><?php echo $taux_completion; ?>%</h3>
                        <p>Taux de complétion</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-percentage"></i>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3><?php echo $taux_respect_delais; ?>%</h3>
                        <p>Respect des délais</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-line"></i> Évolution des tâches</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="evolutionChart" style="height: 300px;"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-pie"></i> Répartition par priorité</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="prioriteChart" style="height: 300px;"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-users"></i> Performance par collaborateur</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Collaborateur</th>
                                        <th>Rôle</th>
                                        <th>Tâches assignées</th>
                                        <th>Tâches terminées</th>
                                        <th>Taux de complétion</th>
                                        <th>Respect des délais</th>
                                        <th>Performance</th>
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
                                        $performance_score = round(($user_taux_completion + $user_taux_delais) / 2, 1);
                                        ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></strong></td>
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
                                                <span class="badge badge-<?php echo $performance_score >= 80 ? 'success' : ($performance_score >= 50 ? 'warning' : 'danger'); ?> badge-lg">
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
            plugins: {
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
    
    const prioriteLabels = {
        'haute': 'Haute',
        'moyenne': 'Moyenne',
        'faible': 'Faible'
    };
    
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
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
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
