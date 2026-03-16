<!DOCTYPE html>
<html lang="fr">
<head>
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
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    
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
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right" style="max-height: 400px; overflow-y: auto;">
                    <span class="dropdown-item dropdown-header">Notifications</span>
                    <div class="dropdown-divider"></div>
                    <div id="notification-list">
                        <a href="#" class="dropdown-item text-center text-muted">Chargement...</a>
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
                        <a href="<?php echo BASE_URL; ?>reunions.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reunions.php' ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-calendar-alt"></i>
                            <p>Réunions</p>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>formations.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'formations.php' ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-graduation-cap"></i>
                            <p>Formations</p>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>discussions.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'discussions.php' ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-comments"></i>
                            <p>Discussions</p>
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>absences.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'absences.php' ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-calendar-times"></i>
                            <p>Absences & Retards</p>
                        </a>
                    </li>
                    
                    <?php if (hasPermission('view_reports')): ?>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>performance.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'performance.php' ? 'active' : ''; ?>">
                            <i class="nav-icon fas fa-chart-line"></i>
                            <p>Performance</p>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if (hasRole('administrateur')): ?>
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
