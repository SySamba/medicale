<?php
require_once 'config/config.php';
requireLogin();

$page_title = 'Notifications';
$db = new Database();
$user_id = $_SESSION['user_id'];

// Marquer une notification comme lue
if (isset($_GET['mark_read'])) {
    $notif_id = (int)$_GET['mark_read'];
    $db->query("UPDATE notifications SET lu = TRUE WHERE id = ? AND user_id = ?", [$notif_id, $user_id]);
    
    // Rediriger vers le lien de la notification si disponible
    $notif = $db->query("SELECT lien FROM notifications WHERE id = ?", [$notif_id])->fetch();
    if ($notif && $notif['lien']) {
        redirect($notif['lien']);
    }
    redirect('notifications.php');
}

// Marquer toutes comme lues
if (isset($_GET['mark_all_read'])) {
    $db->query("UPDATE notifications SET lu = TRUE WHERE user_id = ? AND lu = FALSE", [$user_id]);
    setFlashMessage('Toutes les notifications ont été marquées comme lues', 'success');
    redirect('notifications.php');
}

// Supprimer une notification
if (isset($_GET['delete'])) {
    $notif_id = (int)$_GET['delete'];
    $db->query("DELETE FROM notifications WHERE id = ? AND user_id = ?", [$notif_id, $user_id]);
    setFlashMessage('Notification supprimée', 'success');
    redirect('notifications.php');
}

// Supprimer toutes les notifications lues
if (isset($_GET['delete_read'])) {
    $db->query("DELETE FROM notifications WHERE user_id = ? AND lu = TRUE", [$user_id]);
    setFlashMessage('Notifications lues supprimées', 'success');
    redirect('notifications.php');
}

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Compter le total
$total = $db->query("SELECT COUNT(*) as total FROM notifications WHERE user_id = ?", [$user_id])->fetch()['total'];
$total_pages = ceil($total / $per_page);

// Récupérer les notifications
$notifications = $db->query("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY date_creation DESC 
    LIMIT ? OFFSET ?
", [$user_id, $per_page, $offset])->fetchAll();

// Compter les non lues
$unread_count = $db->query("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND lu = FALSE", [$user_id])->fetch()['count'];

include 'includes/header.php';
?>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><i class="fas fa-bell"></i> Notifications</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                    <li class="breadcrumb-item active">Notifications</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <?php if ($message = getFlashMessage()): ?>
            <div class="alert alert-<?php echo $message['type']; ?> alert-dismissible fade show">
                <?php echo $message['message']; ?>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title">
                    <i class="fas fa-bell mr-2"></i>
                    Toutes les notifications
                    <?php if ($unread_count > 0): ?>
                        <span class="badge badge-primary ml-2"><?php echo $unread_count; ?> non lue(s)</span>
                    <?php endif; ?>
                </h3>
                <div>
                    <?php if ($unread_count > 0): ?>
                        <a href="?mark_all_read=1" class="btn btn-sm btn-success">
                            <i class="fas fa-check-double"></i> Tout marquer comme lu
                        </a>
                    <?php endif; ?>
                    <a href="?delete_read=1" class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer toutes les notifications lues ?')">
                        <i class="fas fa-trash"></i> Supprimer les lues
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($notifications)): ?>
                    <div class="text-center py-5">
                        <i class="far fa-bell-slash fa-4x text-muted mb-3"></i>
                        <p class="text-muted">Aucune notification</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($notifications as $notif): ?>
                            <?php
                            $icon = 'bell';
                            $iconColor = 'text-warning';
                            switch ($notif['type']) {
                                case 'tache':
                                    $icon = 'tasks';
                                    $iconColor = 'text-primary';
                                    break;
                                case 'reunion':
                                    $icon = 'calendar';
                                    $iconColor = 'text-info';
                                    break;
                                case 'formation':
                                    $icon = 'graduation-cap';
                                    $iconColor = 'text-success';
                                    break;
                                case 'message':
                                    $icon = 'comment';
                                    $iconColor = 'text-secondary';
                                    break;
                            }
                            
                            $date = new DateTime($notif['date_creation']);
                            $now = new DateTime();
                            $diff = $now->diff($date);
                            
                            if ($diff->days == 0) {
                                if ($diff->h == 0) {
                                    $time_ago = 'Il y a ' . $diff->i . ' min';
                                } else {
                                    $time_ago = 'Il y a ' . $diff->h . 'h';
                                }
                            } else if ($diff->days == 1) {
                                $time_ago = 'Hier à ' . $date->format('H:i');
                            } else {
                                $time_ago = $date->format('d/m/Y à H:i');
                            }
                            ?>
                            <div class="list-group-item <?php echo !$notif['lu'] ? 'bg-light' : ''; ?>">
                                <div class="d-flex align-items-start">
                                    <div class="mr-3">
                                        <span class="icon-circle bg-white border rounded-circle d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
                                            <i class="fas fa-<?php echo $icon; ?> <?php echo $iconColor; ?> fa-lg"></i>
                                        </span>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1 <?php echo !$notif['lu'] ? 'font-weight-bold' : ''; ?>">
                                                    <?php echo htmlspecialchars($notif['titre']); ?>
                                                    <?php if (!$notif['lu']): ?>
                                                        <span class="badge badge-primary ml-1">Nouveau</span>
                                                    <?php endif; ?>
                                                </h6>
                                                <p class="mb-1 text-muted"><?php echo htmlspecialchars($notif['message']); ?></p>
                                                <small class="text-muted">
                                                    <i class="far fa-clock mr-1"></i><?php echo $time_ago; ?>
                                                </small>
                                            </div>
                                            <div class="btn-group">
                                                <?php if ($notif['lien']): ?>
                                                    <a href="?mark_read=<?php echo $notif['id']; ?>" class="btn btn-sm btn-outline-primary" title="Voir">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (!$notif['lu']): ?>
                                                    <a href="?mark_read=<?php echo $notif['id']; ?>" class="btn btn-sm btn-outline-success" title="Marquer comme lu">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <a href="?delete=<?php echo $notif['id']; ?>" class="btn btn-sm btn-outline-danger" title="Supprimer" onclick="return confirm('Supprimer cette notification ?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if ($total_pages > 1): ?>
            <div class="card-footer">
                <nav>
                    <ul class="pagination justify-content-center mb-0">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
