<?php
require_once 'config/config.php';
requireLogin();

$page_title = 'Gestion des tâches';
$db = new Database();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$view = $_GET['view'] ?? 'kanban';
$filter_statut = $_GET['statut'] ?? '';
$filter_priorite = $_GET['priorite'] ?? '';
$filter_user = $_GET['user'] ?? '';
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'create') {
        $titre = sanitize($_POST['titre']);
        $description = sanitize($_POST['description']);
        $priorite = sanitize($_POST['priorite']);
        $date_limite = sanitize($_POST['date_limite']);
        $assigne_a = sanitize($_POST['assigne_a']);
        
        $db->query(
            "INSERT INTO taches (titre, description, priorite, date_limite, assigne_a, cree_par, statut) VALUES (?, ?, ?, ?, ?, ?, 'a_faire')",
            [$titre, $description, $priorite, $date_limite, $assigne_a, $user_id]
        );
        
        $tache_id = $db->lastInsertId();
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = UPLOAD_PATH . 'taches/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = 'tache_' . $tache_id . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $file_path)) {
                $db->query(
                    "UPDATE taches SET image = ? WHERE id = ?",
                    [$file_name, $tache_id]
                );
            }
        }
        
        // Gestion des pièces jointes
        if (isset($_FILES['pieces_jointes']) && !empty($_FILES['pieces_jointes']['name'][0])) {
            $upload_dir = UPLOAD_PATH . 'taches/pieces_jointes/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $allowed_extensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'rar'];
            $max_size = 10 * 1024 * 1024; // 10MB
            
            foreach ($_FILES['pieces_jointes']['name'] as $key => $filename) {
                if ($_FILES['pieces_jointes']['error'][$key] === UPLOAD_ERR_OK) {
                    $file_extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    $file_size = $_FILES['pieces_jointes']['size'][$key];
                    
                    if (in_array($file_extension, $allowed_extensions) && $file_size <= $max_size) {
                        $new_filename = 'pj_' . $tache_id . '_' . time() . '_' . $key . '.' . $file_extension;
                        $file_path = $upload_dir . $new_filename;
                        
                        if (move_uploaded_file($_FILES['pieces_jointes']['tmp_name'][$key], $file_path)) {
                            $db->query(
                                "INSERT INTO taches_pieces_jointes (tache_id, nom_fichier, nom_original, taille, type_mime, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)",
                                [$tache_id, $new_filename, $filename, $file_size, $_FILES['pieces_jointes']['type'][$key], $user_id]
                            );
                        }
                    }
                }
            }
        }
        
        $db->query(
            "INSERT INTO notifications (user_id, type, titre, message, lien) VALUES (?, 'tache', ?, ?, ?)",
            [$assigne_a, 'Nouvelle tâche assignée', "Une nouvelle tâche vous a été assignée : $titre", "taches.php?id=$tache_id"]
        );
        
        setFlashMessage('Tâche créée avec succès', 'success');
        redirect('taches.php');
    }
    
    if ($action === 'update') {
        $tache_id = (int)$_POST['tache_id'];
        $titre = sanitize($_POST['titre']);
        $description = sanitize($_POST['description']);
        $priorite = sanitize($_POST['priorite']);
        $date_limite = sanitize($_POST['date_limite']);
        $assigne_a = sanitize($_POST['assigne_a']);
        $pourcentage = (int)$_POST['pourcentage'];
        
        $tache = $db->query("SELECT * FROM taches WHERE id = ?", [$tache_id])->fetch();
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = UPLOAD_PATH . 'taches/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            if ($tache['image'] && file_exists($upload_dir . $tache['image'])) {
                unlink($upload_dir . $tache['image']);
            }
            
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = 'tache_' . $tache_id . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $file_path)) {
                $db->query(
                    "UPDATE taches SET image = ? WHERE id = ?",
                    [$file_name, $tache_id]
                );
            }
        }
        
        // Gestion des pièces jointes lors de la modification
        if (isset($_FILES['pieces_jointes']) && !empty($_FILES['pieces_jointes']['name'][0])) {
            $upload_dir = UPLOAD_PATH . 'taches/pieces_jointes/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $allowed_extensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'rar'];
            $max_size = 10 * 1024 * 1024; // 10MB
            
            foreach ($_FILES['pieces_jointes']['name'] as $key => $filename) {
                if ($_FILES['pieces_jointes']['error'][$key] === UPLOAD_ERR_OK) {
                    $file_extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    $file_size = $_FILES['pieces_jointes']['size'][$key];
                    
                    if (in_array($file_extension, $allowed_extensions) && $file_size <= $max_size) {
                        $new_filename = 'pj_' . $tache_id . '_' . time() . '_' . $key . '.' . $file_extension;
                        $file_path = $upload_dir . $new_filename;
                        
                        if (move_uploaded_file($_FILES['pieces_jointes']['tmp_name'][$key], $file_path)) {
                            $db->query(
                                "INSERT INTO taches_pieces_jointes (tache_id, nom_fichier, nom_original, taille, type_mime, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)",
                                [$tache_id, $new_filename, $filename, $file_size, $_FILES['pieces_jointes']['type'][$key], $user_id]
                            );
                        }
                    }
                }
            }
        }
        
        // Si progression = 100%, marquer automatiquement comme terminé
        $statut_update = "";
        if ($pourcentage >= 100) {
            $statut_update = ", statut = 'termine', date_completion = NOW()";
        }
        
        $db->query(
            "UPDATE taches SET titre = ?, description = ?, priorite = ?, date_limite = ?, assigne_a = ?, pourcentage_avancement = ? $statut_update WHERE id = ?",
            [$titre, $description, $priorite, $date_limite, $assigne_a, $pourcentage, $tache_id]
        );
        
        // Notifier l'employé si la tâche lui est réassignée ou modifiée
        if ($assigne_a != $tache['assigne_a']) {
            // Notifier le nouvel assigné
            $db->query(
                "INSERT INTO notifications (user_id, type, titre, message, lien) VALUES (?, 'tache', ?, ?, ?)",
                [$assigne_a, 'Nouvelle tâche assignée', "La tâche '$titre' vous a été assignée", "taches.php?id=$tache_id"]
            );
            // Notifier l'ancien assigné
            if ($tache['assigne_a']) {
                $db->query(
                    "INSERT INTO notifications (user_id, type, titre, message, lien) VALUES (?, 'tache', ?, ?, ?)",
                    [$tache['assigne_a'], 'Tâche réassignée', "La tâche '{$tache['titre']}' a été réassignée à quelqu'un d'autre", "taches.php"]
                );
            }
        } else {
            // Notifier l'assigné de la modification
            $db->query(
                "INSERT INTO notifications (user_id, type, titre, message, lien) VALUES (?, 'tache', ?, ?, ?)",
                [$assigne_a, 'Tâche modifiée', "La tâche '$titre' a été modifiée", "taches.php?id=$tache_id"]
            );
        }
        
        setFlashMessage('Tâche modifiée avec succès', 'success');
        redirect('taches.php');
    }
    
    if ($action === 'update_status') {
        $tache_id = (int)$_POST['tache_id'];
        $nouveau_statut = sanitize($_POST['statut']);
        
        $tache = $db->query("SELECT * FROM taches WHERE id = ?", [$tache_id])->fetch();
        
        // Calculer la progression en fonction du statut
        $progression = $tache['pourcentage_avancement'];
        if ($nouveau_statut === 'a_faire') {
            $progression = 0;
        } elseif ($nouveau_statut === 'en_cours' && $progression == 0) {
            $progression = 25;
        } elseif ($nouveau_statut === 'termine') {
            $progression = 100;
        }
        
        $sql = "UPDATE taches SET statut = ?, pourcentage_avancement = ?";
        $params = [$nouveau_statut, $progression];
        
        if ($nouveau_statut === 'termine') {
            $sql .= ", date_completion = NOW()";
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $tache_id;
        
        if ($role === 'employe') {
            $sql .= " AND assigne_a = ?";
            $params[] = $user_id;
        }
        
        $db->query($sql, $params);
        
        echo json_encode(['success' => true]);
        exit;
    }
    
    // Action pour que l'employé mette à jour uniquement la progression
    if ($action === 'update_progression') {
        $tache_id = (int)$_POST['tache_id'];
        $pourcentage = (int)$_POST['pourcentage'];
        
        // Vérifier que l'employé est bien assigné à cette tâche
        $tache = $db->query("SELECT * FROM taches WHERE id = ?", [$tache_id])->fetch();
        
        if ($role === 'employe' && $tache['assigne_a'] != $user_id) {
            echo json_encode(['success' => false, 'message' => 'Vous n\'êtes pas assigné à cette tâche']);
            exit;
        }
        
        // Limiter à 100%
        $pourcentage = min(100, max(0, $pourcentage));
        
        if ($pourcentage >= 100) {
            $db->query(
                "UPDATE taches SET pourcentage_avancement = 100, statut = 'termine', date_completion = NOW() WHERE id = ?",
                [$tache_id]
            );
            
            setFlashMessage('Tâche terminée avec succès !', 'success');
        } else {
            // Mise à jour normale de la progression
            $statut = $tache['statut'];
            if ($pourcentage > 0 && $statut === 'a_faire') {
                $statut = 'en_cours';
            }
            
            $db->query(
                "UPDATE taches SET pourcentage_avancement = ?, statut = ? WHERE id = ?",
                [$pourcentage, $statut, $tache_id]
            );
            
            setFlashMessage('Progression mise à jour', 'success');
        }
        
        redirect('taches.php');
    }
    
    if ($action === 'delete' && hasPermission('all')) {
        $tache_id = (int)$_POST['tache_id'];
        
        // Récupérer la tâche avant suppression pour notifier l'assigné
        $tache = $db->query("SELECT * FROM taches WHERE id = ?", [$tache_id])->fetch();
        
        if ($tache && $tache['assigne_a']) {
            $db->query(
                "INSERT INTO notifications (user_id, type, titre, message, lien) VALUES (?, 'tache', ?, ?, ?)",
                [$tache['assigne_a'], 'Tâche supprimée', "La tâche '{$tache['titre']}' qui vous était assignée a été supprimée", "taches.php"]
            );
        }
        
        $db->query("DELETE FROM taches WHERE id = ?", [$tache_id]);
        
        echo json_encode(['success' => true]);
        exit;
    }
}

$where_conditions = [];
$params = [];
$count_params = [];

if ($role === 'employe') {
    $where_conditions[] = "t.assigne_a = ?";
    $params[] = $user_id;
    $count_params[] = $user_id;
}

if ($filter_statut) {
    $where_conditions[] = "t.statut = ?";
    $params[] = $filter_statut;
    $count_params[] = $filter_statut;
}

if ($filter_priorite) {
    $where_conditions[] = "t.priorite = ?";
    $params[] = $filter_priorite;
    $count_params[] = $filter_priorite;
}

if ($filter_user && hasPermission('view_all_tasks')) {
    $where_conditions[] = "t.assigne_a = ?";
    $params[] = $filter_user;
    $count_params[] = $filter_user;
}

if ($search) {
    $where_conditions[] = "(t.titre LIKE ? OR t.description LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $count_params[] = $search_term;
    $count_params[] = $search_term;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$total_result = $db->query("SELECT COUNT(*) as total FROM taches t $where_clause", $count_params)->fetch();
$total_taches = $total_result['total'];
$total_pages = ceil($total_taches / $per_page);

if ($view === 'list') {
    $taches = $db->query("
        SELECT t.*, 
               u.nom, u.prenom,
               c.nom as createur_nom, c.prenom as createur_prenom
        FROM taches t
        LEFT JOIN users u ON t.assigne_a = u.id
        LEFT JOIN users c ON t.cree_par = c.id
        $where_clause
        ORDER BY 
            CASE t.priorite 
                WHEN 'haute' THEN 1 
                WHEN 'moyenne' THEN 2 
                WHEN 'faible' THEN 3 
            END,
            t.date_limite ASC
        LIMIT $per_page OFFSET $offset
    ", $params)->fetchAll();
} else {
    $taches = $db->query("
        SELECT t.*, 
               u.nom, u.prenom,
               c.nom as createur_nom, c.prenom as createur_prenom
        FROM taches t
        LEFT JOIN users u ON t.assigne_a = u.id
        LEFT JOIN users c ON t.cree_par = c.id
        $where_clause
        ORDER BY 
            CASE t.priorite 
                WHEN 'haute' THEN 1 
                WHEN 'moyenne' THEN 2 
                WHEN 'faible' THEN 3 
            END,
            t.date_limite ASC
    ", $params)->fetchAll();
}

$users = [];
if (hasPermission('view_all_tasks')) {
    $users = $db->query("SELECT id, nom, prenom FROM users WHERE statut = 'actif' ORDER BY nom, prenom")->fetchAll();
}

include 'includes/header.php';
?>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Gestion des tâches</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                    <li class="breadcrumb-item active">Tâches</li>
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
                    <a href="?view=kanban" class="btn btn-<?php echo $view === 'kanban' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-columns"></i> Kanban
                    </a>
                    <a href="?view=list" class="btn btn-<?php echo $view === 'list' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-list"></i> Liste
                    </a>
                    <a href="?view=calendar" class="btn btn-<?php echo $view === 'calendar' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-calendar"></i> Calendrier
                    </a>
                </div>
                
                <?php if (hasPermission('create_tasks')): ?>
                <button type="button" class="btn btn-success float-right" data-bs-toggle="modal" data-bs-target="#createTaskModal">
                    <i class="fas fa-plus"></i> Nouvelle tâche
                </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <form method="GET" id="filterForm" class="row g-3">
                    <input type="hidden" name="view" value="<?php echo htmlspecialchars($view); ?>">
                    
                    <div class="col-md-3">
                        <label class="form-label">Recherche</label>
                        <input type="text" name="search" class="form-control auto-filter" placeholder="Rechercher..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Statut</label>
                        <select name="statut" class="form-control auto-filter">
                            <option value="">Tous</option>
                            <option value="a_faire" <?php echo $filter_statut === 'a_faire' ? 'selected' : ''; ?>>À faire</option>
                            <option value="en_cours" <?php echo $filter_statut === 'en_cours' ? 'selected' : ''; ?>>En cours</option>
                            <option value="termine" <?php echo $filter_statut === 'termine' ? 'selected' : ''; ?>>Terminé</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Priorité</label>
                        <select name="priorite" class="form-control auto-filter">
                            <option value="">Toutes</option>
                            <option value="haute" <?php echo $filter_priorite === 'haute' ? 'selected' : ''; ?>>Haute</option>
                            <option value="moyenne" <?php echo $filter_priorite === 'moyenne' ? 'selected' : ''; ?>>Moyenne</option>
                            <option value="faible" <?php echo $filter_priorite === 'faible' ? 'selected' : ''; ?>>Faible</option>
                        </select>
                    </div>
                    
                    <?php if (hasPermission('view_all_tasks')): ?>
                    <div class="col-md-3">
                        <label class="form-label">Utilisateur</label>
                        <select name="user" class="form-control auto-filter">
                            <option value="">Tous</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?php echo $u['id']; ?>" <?php echo $filter_user == $u['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <a href="taches.php?view=<?php echo htmlspecialchars($view); ?>" class="btn btn-secondary w-100">
                            <i class="fas fa-times"></i> Réinitialiser
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($view === 'kanban'): ?>
            <div class="kanban-board">
                <div class="kanban-column">
                    <div class="kanban-column-header">
                        <i class="fas fa-circle text-secondary"></i> À faire
                        <span class="badge badge-secondary float-right">
                            <?php echo count(array_filter($taches, fn($t) => $t['statut'] === 'a_faire')); ?>
                        </span>
                    </div>
                    <?php foreach ($taches as $tache): ?>
                        <?php if ($tache['statut'] === 'a_faire'): ?>
                            <?php include 'includes/task_card.php'; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                
                <div class="kanban-column">
                    <div class="kanban-column-header">
                        <i class="fas fa-circle text-info"></i> En cours
                        <span class="badge badge-info float-right">
                            <?php echo count(array_filter($taches, fn($t) => $t['statut'] === 'en_cours')); ?>
                        </span>
                    </div>
                    <?php foreach ($taches as $tache): ?>
                        <?php if ($tache['statut'] === 'en_cours'): ?>
                            <?php include 'includes/task_card.php'; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                
                <div class="kanban-column">
                    <div class="kanban-column-header">
                        <i class="fas fa-circle text-success"></i> Terminé
                        <span class="badge badge-success float-right">
                            <?php echo count(array_filter($taches, fn($t) => $t['statut'] === 'termine')); ?>
                        </span>
                    </div>
                    <?php foreach ($taches as $tache): ?>
                        <?php if ($tache['statut'] === 'termine'): ?>
                            <?php include 'includes/task_card.php'; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php elseif ($view === 'list'): ?>
            <div class="card">
                <div class="card-body p-0">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Tâche</th>
                                <th>Assigné à</th>
                                <th>Priorité</th>
                                <th>Statut</th>
                                <th>Progression</th>
                                <th>Échéance</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($taches)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <div class="empty-state">
                                            <i class="fas fa-tasks"></i>
                                            <p>Aucune tâche trouvée</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($taches as $tache): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($tache['titre']); ?></strong>
                                            <?php if ($tache['description']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($tache['description'], 0, 50)) . '...'; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($tache['prenom'] . ' ' . $tache['nom']); ?></td>
                                        <td>
                                            <span class="badge badge-priority-<?php echo $tache['priorite']; ?>">
                                                <?php echo ucfirst($tache['priorite']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (hasPermission('edit_all_tasks')): ?>
                                                <select class="form-control form-control-sm status-select" data-tache-id="<?php echo $tache['id']; ?>">
                                                    <option value="a_faire" <?php echo $tache['statut'] === 'a_faire' ? 'selected' : ''; ?>>À faire</option>
                                                    <option value="en_cours" <?php echo $tache['statut'] === 'en_cours' ? 'selected' : ''; ?>>En cours</option>
                                                    <option value="termine" <?php echo $tache['statut'] === 'termine' ? 'selected' : ''; ?>>Terminé</option>
                                                </select>
                                            <?php else: ?>
                                                <?php 
                                                $statut_labels = [
                                                    'a_faire' => '<span class="badge badge-secondary">À faire</span>',
                                                    'en_cours' => '<span class="badge badge-info">En cours</span>',
                                                    'termine' => '<span class="badge badge-success">Terminé</span>'
                                                ];
                                                echo $statut_labels[$tache['statut']] ?? $tache['statut'];
                                                ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar" role="progressbar" 
                                                     style="width: <?php echo $tache['pourcentage_avancement']; ?>%"
                                                     aria-valuenow="<?php echo $tache['pourcentage_avancement']; ?>" 
                                                     aria-valuemin="0" aria-valuemax="100">
                                                    <?php echo $tache['pourcentage_avancement']; ?>%
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php 
                                            if ($tache['date_limite']) {
                                                $date = new DateTime($tache['date_limite']);
                                                echo $date->format('d/m/Y');
                                                if ($tache['date_limite'] < date('Y-m-d') && $tache['statut'] != 'termine') {
                                                    echo ' <i class="fas fa-exclamation-circle text-danger" title="En retard"></i>';
                                                }
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewTask(<?php echo $tache['id']; ?>)" title="Voir détails">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if (hasPermission('edit_all_tasks')): ?>
                                                <button class="btn btn-sm btn-warning" onclick="editTask(<?php echo $tache['id']; ?>)" title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            <?php elseif ($role === 'employe' && $tache['assigne_a'] == $user_id && $tache['statut'] !== 'termine'): ?>
                                                <button class="btn btn-sm btn-primary" onclick="updateProgression(<?php echo $tache['id']; ?>, <?php echo $tache['pourcentage_avancement']; ?>)" title="Mettre à jour progression">
                                                    <i class="fas fa-tasks"></i>
                                                </button>
                                            <?php endif; ?>
                                            <?php if (hasPermission('delete_tasks')): ?>
                                                <button class="btn btn-sm btn-danger" onclick="deleteTask(<?php echo $tache['id']; ?>)" title="Supprimer">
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
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?view=list&page=<?php echo $page-1; ?>&statut=<?php echo $filter_statut; ?>&priorite=<?php echo $filter_priorite; ?>&user=<?php echo $filter_user; ?>&search=<?php echo $search; ?>">
                                Précédent
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?view=list&page=<?php echo $i; ?>&statut=<?php echo $filter_statut; ?>&priorite=<?php echo $filter_priorite; ?>&user=<?php echo $filter_user; ?>&search=<?php echo $search; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?view=list&page=<?php echo $page+1; ?>&statut=<?php echo $filter_statut; ?>&priorite=<?php echo $filter_priorite; ?>&user=<?php echo $filter_user; ?>&search=<?php echo $search; ?>">
                                Suivant
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="card">
                <div class="card-body">
                    <div id="calendar"></div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="modal fade" id="createTaskModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus"></i> Nouvelle tâche</h5>
                <button type="button" class="close" data-bs-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Titre *</label>
                        <input type="text" name="titre" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Priorité *</label>
                                <select name="priorite" class="form-control" required>
                                    <option value="moyenne">Moyenne</option>
                                    <option value="haute">Haute</option>
                                    <option value="faible">Faible</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Date limite</label>
                                <input type="date" name="date_limite" class="form-control">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-image"></i> Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <small class="form-text text-muted">Formats acceptés: JPG, PNG, GIF (max 5MB)</small>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-paperclip"></i> Pièces jointes</label>
                        <input type="file" name="pieces_jointes[]" class="form-control" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar">
                        <small class="form-text text-muted">Formats acceptés: PDF, Word, Excel, PowerPoint, TXT, ZIP (max 10MB chacun). Vous pouvez sélectionner plusieurs fichiers.</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Assigner à *</label>
                        <select name="assigne_a" class="form-control" required>
                            <?php if (hasPermission('create_tasks')): ?>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?php echo $u['id']; ?>">
                                        <?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="<?php echo $user_id; ?>">Moi-même</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Créer la tâche</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="viewTaskModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-info-circle"></i> Détails de la tâche</h5>
                <button type="button" class="close" data-bs-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="taskDetails"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="editTaskModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit"></i> Modifier la tâche</h5>
                <button type="button" class="close" data-bs-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="POST" id="editTaskForm" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="tache_id" id="edit_tache_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Titre *</label>
                        <input type="text" name="titre" id="edit_titre" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Priorité *</label>
                                <select name="priorite" id="edit_priorite" class="form-control" required>
                                    <option value="haute">Haute</option>
                                    <option value="moyenne">Moyenne</option>
                                    <option value="faible">Faible</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Date limite</label>
                                <input type="date" name="date_limite" id="edit_date_limite" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-image"></i> Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <small class="form-text text-muted">Formats acceptés: JPG, PNG, GIF (max 5MB)</small>
                        <div id="edit_current_image"></div>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-paperclip"></i> Pièces jointes</label>
                        <input type="file" name="pieces_jointes[]" class="form-control" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip,.rar">
                        <small class="form-text text-muted">Formats acceptés: PDF, Word, Excel, PowerPoint, TXT, ZIP (max 10MB chacun)</small>
                        <div id="edit_current_attachments" class="mt-2"></div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Assigner à *</label>
                                <select name="assigne_a" id="edit_assigne_a" class="form-control" required>
                                    <?php foreach ($users as $u): ?>
                                        <option value="<?php echo $u['id']; ?>">
                                            <?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Progression (%)</label>
                                <input type="number" name="pourcentage" id="edit_pourcentage" class="form-control" min="0" max="100" value="0">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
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
            <?php foreach ($taches as $t): ?>
            {
                title: '<?php echo addslashes($t["titre"]); ?>',
                start: '<?php echo $t["date_limite"]; ?>',
                color: '<?php echo $t["priorite"] === "haute" ? "#dc3545" : ($t["priorite"] === "moyenne" ? "#ffc107" : "#7AC143"); ?>',
                url: 'javascript:viewTask(<?php echo $t["id"]; ?>)'
            },
            <?php endforeach; ?>
        ]
    });
    calendar.render();
});
</script>
<?php endif; ?>

<script>
const BASE_URL = '<?php echo BASE_URL; ?>';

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

document.querySelectorAll('.status-select').forEach(select => {
    select.addEventListener('change', function() {
        const tacheId = this.dataset.tacheId;
        const statut = this.value;
        
        const formData = new FormData();
        formData.append('action', 'update_status');
        formData.append('tache_id', tacheId);
        formData.append('statut', statut);
        
        fetch('taches.php', {
            method: 'POST',
            body: formData
        }).then(() => location.reload());
    });
});

function viewTask(id) {
    fetch('api/get_tache.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const t = data.tache;
                let piecesJointesHtml = '';
                
                if (t.pieces_jointes && t.pieces_jointes.length > 0) {
                    piecesJointesHtml = `
                        <hr>
                        <h5><i class="fas fa-paperclip"></i> Pièces jointes (${t.pieces_jointes.length})</h5>
                        <ul class="list-group">
                    `;
                    t.pieces_jointes.forEach(pj => {
                        const icon = getFileIcon(pj.nom_original);
                        const size = formatFileSize(pj.taille);
                        piecesJointesHtml += `
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="${icon}"></i>
                                    <a href="uploads/taches/pieces_jointes/${pj.nom_fichier}" target="_blank" download="${pj.nom_original}">
                                        ${pj.nom_original}
                                    </a>
                                    <small class="text-muted">(${size})</small>
                                </div>
                                <small class="text-muted">Par ${pj.uploader_prenom} ${pj.uploader_nom}</small>
                            </li>
                        `;
                    });
                    piecesJointesHtml += '</ul>';
                }
                
                let imageHtml = '';
                if (t.image) {
                    imageHtml = `
                        <hr>
                        <h5><i class="fas fa-image"></i> Image</h5>
                        <img src="${BASE_URL}uploads/taches/${t.image}" class="img-fluid rounded" style="max-height: 300px;">
                    `;
                }
                
                document.getElementById('taskDetails').innerHTML = `
                    <div class="row">
                        <div class="col-md-12">
                            <h4>${t.titre}</h4>
                            <p>${t.description || 'Aucune description'}</p>
                            <hr>
                            <p><strong>Priorité:</strong> <span class="badge badge-priority-${t.priorite}">${t.priorite}</span></p>
                            <p><strong>Statut:</strong> ${t.statut.replace('_', ' ')}</p>
                            <p><strong>Assigné à:</strong> ${t.prenom} ${t.nom}</p>
                            <p><strong>Date limite:</strong> ${t.date_limite || 'Non définie'}</p>
                            <p><strong>Progression:</strong> ${t.pourcentage_avancement}%</p>
                            <div class="progress">
                                <div class="progress-bar" style="width: ${t.pourcentage_avancement}%"></div>
                            </div>
                            ${imageHtml}
                            ${piecesJointesHtml}
                        </div>
                    </div>
                `;
                const modal = new bootstrap.Modal(document.getElementById('viewTaskModal'));
                modal.show();
            }
        });
}

function getFileIcon(filename) {
    const ext = filename.split('.').pop().toLowerCase();
    const icons = {
        'pdf': 'fas fa-file-pdf text-danger',
        'doc': 'fas fa-file-word text-primary',
        'docx': 'fas fa-file-word text-primary',
        'xls': 'fas fa-file-excel text-success',
        'xlsx': 'fas fa-file-excel text-success',
        'ppt': 'fas fa-file-powerpoint text-warning',
        'pptx': 'fas fa-file-powerpoint text-warning',
        'txt': 'fas fa-file-alt text-secondary',
        'zip': 'fas fa-file-archive text-info',
        'rar': 'fas fa-file-archive text-info'
    };
    return icons[ext] || 'fas fa-file text-secondary';
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function editTask(id) {
    fetch('api/get_tache.php?id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const t = data.tache;
                document.getElementById('edit_tache_id').value = t.id;
                document.getElementById('edit_titre').value = t.titre;
                document.getElementById('edit_description').value = t.description || '';
                document.getElementById('edit_priorite').value = t.priorite;
                document.getElementById('edit_date_limite').value = t.date_limite || '';
                document.getElementById('edit_assigne_a').value = t.assigne_a;
                document.getElementById('edit_pourcentage').value = t.pourcentage_avancement;
                
                // Afficher l'image actuelle
                let imageHtml = '';
                if (t.image) {
                    imageHtml = `
                        <div class="mt-2">
                            <small class="text-muted">Image actuelle:</small><br>
                            <img src="${BASE_URL}uploads/taches/${t.image}" class="img-thumbnail" style="max-height: 100px;">
                        </div>
                    `;
                }
                document.getElementById('edit_current_image').innerHTML = imageHtml;
                
                // Afficher les pièces jointes existantes
                let pjHtml = '';
                if (t.pieces_jointes && t.pieces_jointes.length > 0) {
                    pjHtml = '<div class="mt-2"><small class="text-muted">Pièces jointes existantes:</small><ul class="list-group list-group-flush">';
                    t.pieces_jointes.forEach(pj => {
                        const icon = getFileIcon(pj.nom_original);
                        pjHtml += `
                            <li class="list-group-item d-flex justify-content-between align-items-center py-1 px-2">
                                <span><i class="${icon}"></i> ${pj.nom_original}</span>
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="deletePieceJointe(${pj.id}, this)">
                                    <i class="fas fa-times"></i>
                                </button>
                            </li>
                        `;
                    });
                    pjHtml += '</ul></div>';
                }
                document.getElementById('edit_current_attachments').innerHTML = pjHtml;
                
                const editModal = new bootstrap.Modal(document.getElementById('editTaskModal'));
                editModal.show();
            }
        });
}

function deletePieceJointe(id, btn) {
    if (confirm('Supprimer cette pièce jointe ?')) {
        const formData = new FormData();
        formData.append('id', id);
        
        fetch('api/delete_piece_jointe.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                btn.closest('li').remove();
            } else {
                alert(data.message || 'Erreur lors de la suppression');
            }
        });
    }
}

function deleteTask(id) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette tâche ?')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('tache_id', id);
        
        fetch('taches.php', {
            method: 'POST',
            body: formData
        }).then(() => location.reload());
    }
}

<?php if ($view === 'kanban'): ?>
document.addEventListener('DOMContentLoaded', function() {
    const userRole = '<?php echo $role; ?>';
    
    // Seuls les employés peuvent faire du drag & drop
    if (userRole === 'employe') {
        const columns = document.querySelectorAll('.kanban-column');
        
        columns.forEach(column => {
            column.addEventListener('dragover', handleDragOver);
            column.addEventListener('drop', handleDrop);
            column.addEventListener('dragleave', handleDragLeave);
        });
        
        const cards = document.querySelectorAll('.task-card');
        cards.forEach(card => {
            card.setAttribute('draggable', 'true');
            card.addEventListener('dragstart', handleDragStart);
            card.addEventListener('dragend', handleDragEnd);
        });
    }
});

let draggedElement = null;

function handleDragStart(e) {
    draggedElement = this;
    this.style.opacity = '0.4';
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/html', this.innerHTML);
}

function handleDragEnd(e) {
    this.style.opacity = '1';
    
    document.querySelectorAll('.kanban-column').forEach(col => {
        col.classList.remove('drag-over');
    });
}

function handleDragOver(e) {
    if (e.preventDefault) {
        e.preventDefault();
    }
    
    e.dataTransfer.dropEffect = 'move';
    this.classList.add('drag-over');
    return false;
}

function handleDragLeave(e) {
    this.classList.remove('drag-over');
}

function handleDrop(e) {
    if (e.stopPropagation) {
        e.stopPropagation();
    }
    
    e.preventDefault();
    
    if (draggedElement !== this && draggedElement) {
        const column = e.currentTarget;
        const columnHeader = column.querySelector('.kanban-column-header').textContent.trim();
        
        let newStatus = 'a_faire';
        if (columnHeader.includes('En cours')) {
            newStatus = 'en_cours';
        } else if (columnHeader.includes('Terminé')) {
            newStatus = 'termine';
        }
        
        const tacheId = draggedElement.dataset.tacheId;
        const userRole = '<?php echo $role; ?>';
        
        const formData = new FormData();
        formData.append('action', 'update_status');
        formData.append('tache_id', tacheId);
        formData.append('statut', newStatus);
        
        fetch('taches.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                column.appendChild(draggedElement);
                
                // Mettre à jour la barre de progression visuellement si terminé
                if (newStatus === 'termine') {
                    const progressBar = draggedElement.querySelector('.progress-bar');
                    if (progressBar) {
                        progressBar.style.width = '100%';
                        progressBar.textContent = '100%';
                    }
                }
                
                const badge = column.querySelector('.badge');
                if (badge) {
                    const currentCount = parseInt(badge.textContent);
                    badge.textContent = currentCount + 1;
                }
            } else {
                alert(data.message || 'Erreur lors de la mise à jour du statut');
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            location.reload();
        });
    }
    
    this.classList.remove('drag-over');
    return false;
}
<?php endif; ?>

// Fonction pour que l'employé mette à jour la progression
function updateProgression(tacheId, currentProgress) {
    const newProgress = prompt('Entrez le nouveau pourcentage de progression (0-100):', currentProgress);
    
    if (newProgress !== null) {
        const progress = parseInt(newProgress);
        if (isNaN(progress) || progress < 0 || progress > 100) {
            alert('Veuillez entrer un nombre entre 0 et 100');
            return;
        }
        
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="update_progression">
            <input type="hidden" name="tache_id" value="${tacheId}">
            <input type="hidden" name="pourcentage" value="${progress}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Actualisation automatique des tâches toutes les 10 secondes
let lastTaskUpdate = Date.now();
setInterval(function() {
    fetch('api/get_tasks_update.php?since=' + lastTaskUpdate)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.hasUpdates) {
                // Recharger la page si des mises à jour sont disponibles
                location.reload();
            }
            lastTaskUpdate = Date.now();
        })
        .catch(err => console.log('Auto-refresh error:', err));
}, 10000);
</script>

<?php include 'includes/footer.php'; ?>
