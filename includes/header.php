<?php
// Désactiver le cache du navigateur - IMPORTANT pour éviter le mélange de sessions
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Vary: Cookie');

// Recharger les données utilisateur depuis la base de données pour éviter les données obsolètes
if (isset($_SESSION['user_id'])) {
    $db_header = new Database();
    $user_data = $db_header->query("SELECT id, nom, prenom, email, role FROM users WHERE id = ?", [$_SESSION['user_id']])->fetch();
    if ($user_data) {
        $_SESSION['nom'] = $user_data['nom'];
        $_SESSION['prenom'] = $user_data['prenom'];
        $_SESSION['email'] = $user_data['email'];
        $_SESSION['role'] = $user_data['role'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#7AC143">
    <meta name="description" content="Medical Distribution - Plateforme de gestion">
    <link rel="manifest" href="<?php echo BASE_URL; ?>manifest.json">
    <link rel="icon" type="image/x-icon" href="<?php echo BASE_URL; ?>favicon.ico">
    <link rel="apple-touch-icon" href="<?php echo BASE_URL; ?>assets/images/icon-192.png">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>Medical Distribution</title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css?v=<?php echo time(); ?>">
    
    <style>
    /* Styles pour les notifications */
    .notification-dropdown {
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        border: none;
        border-radius: 8px;
    }
    .notification-item {
        transition: background-color 0.2s ease;
    }
    .notification-item:hover {
        background-color: #f8f9fa !important;
    }
    .notification-item.bg-light-blue {
        background-color: #e3f2fd !important;
    }
    .notification-title {
        line-height: 1.3;
        word-break: break-word;
    }
    .notification-message {
        line-height: 1.4;
        margin: 0;
        word-break: break-word !important;
        overflow-wrap: break-word !important;
        white-space: normal !important;
        max-width: 100%;
    }
    .notification-content {
        max-width: calc(100% - 50px);
        overflow: hidden;
    }
    .notification-footer a {
        text-decoration: none;
        font-weight: 500;
    }
    .notification-footer a:hover {
        text-decoration: underline;
    }
    .icon-circle {
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    </style>
    
    <?php if (isset($extra_css)): ?>
        <?php foreach ($extra_css as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    
    <?php if (isLoggedIn()): ?>
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
        </ul>

        <ul class="navbar-nav ml-auto">
            <li class="nav-item dropdown">
                <a class="nav-link" data-bs-toggle="dropdown" href="javascript:void(0)">
                    <i class="far fa-bell"></i>
                    <span class="badge badge-warning navbar-badge" id="notif-count">0</span>
                </a>
                <div class="dropdown-menu dropdown-menu-right notification-dropdown" style="width: 320px; max-height: 500px; overflow: hidden; padding: 0;">
                    <div class="notification-header d-flex justify-content-between align-items-center px-3 py-2 bg-light border-bottom">
                        <strong><i class="fas fa-bell mr-2"></i>Notifications</strong>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="markAllNotificationsRead(event)" title="Marquer tout comme lu">
                            <i class="fas fa-check-double"></i>
                        </button>
                    </div>
                    <div id="notification-list" style="max-height: 400px; overflow-y: auto;">
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-spinner fa-spin"></i> Chargement...
                        </div>
                    </div>
                </div>
            </li>
            
            <li class="nav-item dropdown">
                <a class="nav-link" data-bs-toggle="dropdown" href="javascript:void(0)">
                    <i class="far fa-user"></i>
                    <span class="ml-1"><?php echo htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?></span>
                </a>
                <div class="dropdown-menu dropdown-menu-right">
                    <a href="<?php echo BASE_URL; ?>profile.php" class="dropdown-item">
                        <i class="fas fa-user mr-2"></i> Mon profil
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="<?php echo BASE_URL; ?>logout.php" class="dropdown-item">
                        <i class="fas fa-sign-out-alt mr-2"></i> Déconnexion
                    </a>
                </div>
            </li>
        </ul>
    </nav>

    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <a href="<?php echo BASE_URL; ?>index.php" class="brand-link">
            <img src="<?php echo BASE_URL; ?>logo.png" alt="Medical Distribution" class="brand-image img-circle elevation-3" style="opacity: .8">
            <span class="brand-text font-weight-light">Medical Distrib.</span>
        </a>

        <div class="sidebar">
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Tableau de bord</p>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>taches.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'taches.php' ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-tasks"></i>
                            <p>Tâches</p>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>pointage.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'pointage.php' ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-clock"></i>
                            <p>Pointage</p>
                        </a>
                    </li>
                    
                    <?php if (hasPermission('view_all_meetings')): ?>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>reunions.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reunions.php' ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-calendar-alt"></i>
                            <p>Réunions</p>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('view_discussions')): ?>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>discussions.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'discussions.php' ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-comments"></i>
                            <p>Discussions <span class="badge badge-success right" id="sidebar-msg-count" style="display: none;">0</span></p>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('view_all_absences')): ?>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>absences.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'absences.php' ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-calendar-times"></i>
                            <p>Absences & Retards</p>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('view_performance')): ?>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>performance.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'performance.php' ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-chart-line"></i>
                            <p>Performance</p>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasPermission('manage_users')): ?>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>utilisateurs.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'utilisateurs.php' ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-users"></i>
                            <p>Utilisateurs</p>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <li class="nav-item mt-3">
                        <a href="<?php echo BASE_URL; ?>logout.php" class="nav-link bg-danger">
                            <i class="nav-icon fas fa-sign-out-alt"></i>
                            <p>Déconnexion</p>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>
    <?php endif; ?>

    <div class="content-wrapper">
        <?php 
        $flash = getFlashMessage();
        if ($flash): 
        ?>
        <div class="alert alert-<?php echo $flash['type'] == 'error' ? 'danger' : $flash['type']; ?> alert-dismissible fade show m-3" role="alert">
            <?php echo htmlspecialchars($flash['message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
