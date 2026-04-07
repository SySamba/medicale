<?php
require_once 'config/config.php';
requireLogin();

$page_title = 'Tableau de bord';
$db = new Database();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$stats = [];

if ($role === 'administrateur' || $role === 'responsable') {
    $stmt = $db->query("SELECT COUNT(*) as total FROM taches WHERE statut != 'termine'");
    $stats['taches_actives'] = $stmt->fetch()['total'];
    
    $stmt = $db->query("SELECT COUNT(*) as total FROM taches WHERE statut = 'termine' AND DATE(date_completion) = CURDATE()");
    $stats['taches_terminees_aujourdhui'] = $stmt->fetch()['total'];
    
    $stmt = $db->query("SELECT COUNT(*) as total FROM taches WHERE date_limite < CURDATE() AND statut != 'termine'");
    $stats['taches_retard'] = $stmt->fetch()['total'];
    
    $stmt = $db->query("SELECT COUNT(*) as total FROM reunions WHERE date_reunion >= NOW()");
    $stats['reunions_a_venir'] = $stmt->fetch()['total'];
    
    $stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE statut = 'actif'");
    $stats['total_utilisateurs'] = $stmt->fetch()['total'];
} else {
    $stmt = $db->query("SELECT COUNT(*) as total FROM taches WHERE assigne_a = ? AND statut != 'termine'", [$user_id]);
    $stats['taches_actives'] = $stmt->fetch()['total'];
    
    $stmt = $db->query("SELECT COUNT(*) as total FROM taches WHERE assigne_a = ? AND statut = 'termine' AND DATE(date_completion) = CURDATE()", [$user_id]);
    $stats['taches_terminees_aujourdhui'] = $stmt->fetch()['total'];
    
    $stmt = $db->query("SELECT COUNT(*) as total FROM taches WHERE assigne_a = ? AND date_limite < CURDATE() AND statut != 'termine'", [$user_id]);
    $stats['taches_retard'] = $stmt->fetch()['total'];
    
    $stmt = $db->query("SELECT COUNT(*) as total FROM taches WHERE assigne_a = ?", [$user_id]);
    $stats['total_mes_taches'] = $stmt->fetch()['total'];
}

if ($role === 'administrateur' || $role === 'responsable') {
    $taches_recentes = $db->query("
        SELECT t.*, u.nom, u.prenom 
        FROM taches t 
        LEFT JOIN users u ON t.assigne_a = u.id 
        ORDER BY t.date_creation DESC 
        LIMIT 5
    ")->fetchAll();
} else {
    $taches_recentes = $db->query("
        SELECT t.*, u.nom, u.prenom 
        FROM taches t 
        LEFT JOIN users u ON t.assigne_a = u.id 
        WHERE t.assigne_a = ? 
        ORDER BY t.date_creation DESC 
        LIMIT 5
    ", [$user_id])->fetchAll();
}

if (hasPermission('view_all_meetings')) {
    $reunions_prochaines = $db->query("
        SELECT r.* 
        FROM reunions r
        WHERE r.date_reunion >= NOW() 
        ORDER BY r.date_reunion ASC 
        LIMIT 5
    ")->fetchAll();
} else {
    $reunions_prochaines = [];
}

$taches_par_statut = $db->query("
    SELECT statut, COUNT(*) as count 
    FROM taches 
    " . ($role !== 'administrateur' && $role !== 'responsable' ? "WHERE assigne_a = $user_id" : "") . "
    GROUP BY statut
")->fetchAll();

$taches_par_priorite = $db->query("
    SELECT priorite, COUNT(*) as count 
    FROM taches 
    WHERE statut != 'termine'
    " . ($role !== 'administrateur' && $role !== 'responsable' ? "AND assigne_a = $user_id" : "") . "
    GROUP BY priorite
")->fetchAll();

include 'includes/header.php';
?>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Tableau de bord</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item active">Accueil</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h3><?php echo $stats['taches_actives']; ?></h3>
                        <p>Tâches actives</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-tasks"></i>
                    </div>
                    <a href="taches.php" class="small-box-footer">
                        Voir plus <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg-3 col-6">
                <div class="small-box bg-success">
                    <div class="inner">
                        <h3><?php echo $stats['taches_terminees_aujourdhui']; ?></h3>
                        <p>Terminées aujourd'hui</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <a href="taches.php?statut=termine" class="small-box-footer">
                        Voir plus <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg-3 col-6">
                <div class="small-box bg-warning">
                    <div class="inner">
                        <h3><?php echo $stats['taches_retard']; ?></h3>
                        <p>Tâches en retard</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <a href="taches.php?retard=1" class="small-box-footer">
                        Voir plus <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>

            <?php if (hasPermission('view_all_meetings')): ?>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-purple">
                    <div class="inner">
                        <h3><?php echo $stats['taches_terminees_aujourdhui']; ?></h3>
                        <p>Terminées aujourd'hui</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-clipboard-check"></i>
                    </div>
                    <a href="taches.php?statut=termine" class="small-box-footer">
                        Voir plus <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-lg-3 col-6">
                <div class="small-box bg-primary">
                    <div class="inner">
                        <h3><?php echo $stats['reunions_a_venir']; ?></h3>
                        <p>Réunions à venir</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <a href="reunions.php" class="small-box-footer">
                        Voir plus <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            
            <?php if (hasPermission('manage_users')): ?>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-secondary">
                    <div class="inner">
                        <h3><?php echo $stats['total_utilisateurs']; ?></h3>
                        <p>Utilisateurs actifs</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <a href="utilisateurs.php" class="small-box-footer">
                        Voir plus <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            <?php endif; ?>
            <?php else: ?>
            <div class="col-lg-3 col-6">
                <div class="small-box bg-primary">
                    <div class="inner">
                        <h3><?php echo $stats['total_mes_taches']; ?></h3>
                        <p>Total de mes tâches</p>
                    </div>
                    <div class="icon">
                        <i class="fas fa-list-check"></i>
                    </div>
                    <a href="taches.php" class="small-box-footer">
                        Voir plus <i class="fas fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="row">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-pie"></i> Répartition des tâches par statut</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="statutChart" style="height: 250px;"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-chart-bar"></i> Tâches par priorité</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="prioriteChart" style="height: 250px;"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-list"></i> Tâches récentes</h3>
                        <div class="card-tools">
                            <a href="taches.php" class="btn btn-sm btn-primary">
                                <i class="fas fa-eye"></i> Voir tout
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Tâche</th>
                                        <th>Assigné à</th>
                                        <th>Priorité</th>
                                        <th>Statut</th>
                                        <th>Échéance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($taches_recentes)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                                Aucune tâche
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($taches_recentes as $tache): ?>
                                            <tr>
                                                <td>
                                                    <a href="taches.php?id=<?php echo $tache['id']; ?>">
                                                        <?php echo htmlspecialchars($tache['titre']); ?>
                                                    </a>
                                                </td>
                                                <td><?php echo htmlspecialchars($tache['prenom'] . ' ' . $tache['nom']); ?></td>
                                                <td>
                                                    <span class="badge badge-priority-<?php echo $tache['priorite']; ?>">
                                                        <?php echo ucfirst($tache['priorite']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-status-<?php echo $tache['statut']; ?>">
                                                        <?php echo str_replace('_', ' ', ucfirst($tache['statut'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php 
                                                    if ($tache['date_limite']) {
                                                        $date = new DateTime($tache['date_limite']);
                                                        echo $date->format('d/m/Y');
                                                        if ($tache['date_limite'] < date('Y-m-d') && $tache['statut'] != 'termine') {
                                                            echo ' <i class="fas fa-exclamation-circle text-danger"></i>';
                                                        }
                                                    } else {
                                                        echo '-';
                                                    }
                                                    ?>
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

            <?php if (hasPermission('view_all_meetings')): ?>
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-calendar"></i> Prochaines réunions</h3>
                        <div class="card-tools">
                            <a href="reunions.php" class="btn btn-sm btn-primary">
                                <i class="fas fa-eye"></i> Voir tout
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($reunions_prochaines)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-calendar-times fa-2x mb-2"></i><br>
                                Aucune réunion planifiée
                            </div>
                        <?php else: ?>
                            <div class="timeline">
                                <?php foreach ($reunions_prochaines as $reunion): ?>
                                    <div class="timeline-item">
                                        <div class="timeline-marker"></div>
                                        <div class="timeline-content">
                                            <h6 class="mb-1">
                                                <a href="reunions.php?id=<?php echo $reunion['id']; ?>">
                                                    <?php echo htmlspecialchars($reunion['titre']); ?>
                                                </a>
                                            </h6>
                                            <p class="text-muted mb-1">
                                                <i class="fas fa-clock"></i>
                                                <?php 
                                                $date = new DateTime($reunion['date_reunion']);
                                                echo $date->format('d/m/Y à H:i');
                                                ?>
                                            </p>
                                            <?php if ($reunion['lieu']): ?>
                                                <p class="text-muted mb-0">
                                                    <i class="fas fa-map-marker-alt"></i>
                                                    <?php echo htmlspecialchars($reunion['lieu']); ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-graduation-cap"></i> Mes formations</h3>
                        <div class="card-tools">
                            <a href="formations.php" class="btn btn-sm btn-primary">
                                <i class="fas fa-eye"></i> Voir tout
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-book-reader fa-3x mb-3"></i><br>
                            <p>Consultez vos formations disponibles</p>
                            <a href="formations.php" class="btn btn-primary btn-sm">
                                <i class="fas fa-arrow-right"></i> Accéder aux formations
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const statutData = <?php echo json_encode($taches_par_statut); ?>;
    const prioriteData = <?php echo json_encode($taches_par_priorite); ?>;
    
    const statutLabels = {
        'a_faire': 'À faire',
        'en_cours': 'En cours',
        'termine': 'Terminé'
    };
    
    const prioriteLabels = {
        'haute': 'Haute',
        'moyenne': 'Moyenne',
        'faible': 'Faible'
    };
    
    const statutCtx = document.getElementById('statutChart').getContext('2d');
    new Chart(statutCtx, {
        type: 'doughnut',
        data: {
            labels: statutData.map(item => statutLabels[item.statut] || item.statut),
            datasets: [{
                data: statutData.map(item => item.count),
                backgroundColor: ['#6c757d', '#17a2b8', '#28a745'],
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
    
    const prioriteCtx = document.getElementById('prioriteChart').getContext('2d');
    new Chart(prioriteCtx, {
        type: 'bar',
        data: {
            labels: prioriteData.map(item => prioriteLabels[item.priorite] || item.priorite),
            datasets: [{
                label: 'Nombre de tâches',
                data: prioriteData.map(item => item.count),
                backgroundColor: ['#dc3545', '#ffc107', '#17a2b8'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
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
});
</script>

<?php include 'includes/footer.php'; ?>
