<?php
require_once 'config/config.php';
requireLogin();

$page_title = 'Gestion des formations';
$db = new Database();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'create' && hasPermission('manage_team')) {
        $titre = sanitize($_POST['titre']);
        $description = sanitize($_POST['description']);
        $categorie = sanitize($_POST['categorie']);
        $date_debut = sanitize($_POST['date_debut']);
        $date_fin = sanitize($_POST['date_fin']);
        $lieu = sanitize($_POST['lieu']);
        $formateur = sanitize($_POST['formateur']);
        $nombre_places = (int)$_POST['nombre_places'];
        
        $db->query(
            "INSERT INTO formations (titre, description, categorie, date_debut, date_fin, lieu, formateur, nombre_places, cree_par) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$titre, $description, $categorie, $date_debut, $date_fin, $lieu, $formateur, $nombre_places, $user_id]
        );
        
        setFlashMessage('Formation créée avec succès', 'success');
        redirect('formations.php');
    }
    
    if ($action === 'inscription') {
        $formation_id = (int)$_POST['formation_id'];
        
        $formation = $db->query("SELECT * FROM formations WHERE id = ?", [$formation_id])->fetch();
        $nb_inscrits = $db->query("SELECT COUNT(*) as count FROM formation_participants WHERE formation_id = ?", [$formation_id])->fetch()['count'];
        
        if ($nb_inscrits < $formation['nombre_places']) {
            $existing = $db->query(
                "SELECT * FROM formation_participants WHERE formation_id = ? AND user_id = ?",
                [$formation_id, $user_id]
            )->fetch();
            
            if (!$existing) {
                $db->query(
                    "INSERT INTO formation_participants (formation_id, user_id) VALUES (?, ?)",
                    [$formation_id, $user_id]
                );
                
                $db->query(
                    "INSERT INTO notifications (user_id, type, titre, message, lien) VALUES (?, 'formation', ?, ?, ?)",
                    [$user_id, 'Inscription confirmée', "Votre inscription à la formation '{$formation['titre']}' est confirmée", "formations.php?id=$formation_id"]
                );
                
                setFlashMessage('Inscription réussie', 'success');
            } else {
                setFlashMessage('Vous êtes déjà inscrit à cette formation', 'warning');
            }
        } else {
            setFlashMessage('Formation complète', 'error');
        }
        
        redirect('formations.php');
    }
    
    if ($action === 'desinscription') {
        $formation_id = (int)$_POST['formation_id'];
        
        $db->query(
            "DELETE FROM formation_participants WHERE formation_id = ? AND user_id = ?",
            [$formation_id, $user_id]
        );
        
        setFlashMessage('Désinscription effectuée', 'success');
        redirect('formations.php');
    }
    
    if ($action === 'update_statut' && hasPermission('manage_team')) {
        $formation_id = (int)$_POST['formation_id'];
        $statut = sanitize($_POST['statut']);
        
        $db->query(
            "UPDATE formations SET statut = ? WHERE id = ?",
            [$statut, $formation_id]
        );
        
        setFlashMessage('Statut mis à jour', 'success');
        redirect('formations.php');
    }
    
    if ($action === 'delete' && hasPermission('all')) {
        $formation_id = (int)$_POST['formation_id'];
        $db->query("DELETE FROM formations WHERE id = ?", [$formation_id]);
        
        setFlashMessage('Formation supprimée', 'success');
        redirect('formations.php');
    }
}

$formation_detail = null;
if (isset($_GET['id'])) {
    $formation_id = (int)$_GET['id'];
    $formation_detail = $db->query(
        "SELECT f.*, u.nom as createur_nom, u.prenom as createur_prenom 
         FROM formations f 
         LEFT JOIN users u ON f.cree_par = u.id 
         WHERE f.id = ?",
        [$formation_id]
    )->fetch();
    
    if ($formation_detail) {
        $participants = $db->query(
            "SELECT fp.*, u.nom, u.prenom, u.email, u.departement 
             FROM formation_participants fp 
             INNER JOIN users u ON fp.user_id = u.id 
             WHERE fp.formation_id = ?",
            [$formation_id]
        )->fetchAll();
        
        $is_inscrit = $db->query(
            "SELECT * FROM formation_participants WHERE formation_id = ? AND user_id = ?",
            [$formation_id, $user_id]
        )->fetch();
    }
}

$formations = $db->query("
    SELECT f.*, 
           u.nom as createur_nom, u.prenom as createur_prenom,
           (SELECT COUNT(*) FROM formation_participants WHERE formation_id = f.id) as nb_inscrits
    FROM formations f
    LEFT JOIN users u ON f.cree_par = u.id
    ORDER BY f.date_debut DESC
")->fetchAll();

$mes_formations = $db->query("
    SELECT f.*, fp.statut_participation,
           (SELECT COUNT(*) FROM formation_participants WHERE formation_id = f.id) as nb_inscrits
    FROM formations f
    INNER JOIN formation_participants fp ON f.id = fp.formation_id
    WHERE fp.user_id = ?
    ORDER BY f.date_debut DESC
", [$user_id])->fetchAll();

include 'includes/header.php';
?>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Gestion des formations</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                    <li class="breadcrumb-item active">Formations</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <?php if (!$formation_detail): ?>
            <div class="row mb-3">
                <div class="col-md-12">
                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" data-toggle="tab" href="#toutes">
                                <i class="fas fa-list"></i> Toutes les formations
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-toggle="tab" href="#mes-formations">
                                <i class="fas fa-user"></i> Mes formations
                                <span class="badge badge-primary"><?php echo count($mes_formations); ?></span>
                            </a>
                        </li>
                    </ul>
                    
                    <?php if (hasPermission('manage_team')): ?>
                        <button type="button" class="btn btn-success float-right" style="margin-top: -40px;" data-toggle="modal" data-target="#createFormationModal">
                            <i class="fas fa-plus"></i> Nouvelle formation
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="tab-content">
                <div id="toutes" class="tab-pane fade show active">
                    <div class="row">
                        <?php if (empty($formations)): ?>
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="empty-state">
                                            <i class="fas fa-graduation-cap"></i>
                                            <p>Aucune formation disponible</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($formations as $formation): ?>
                                <?php
                                $date_debut = new DateTime($formation['date_debut']);
                                $date_fin = new DateTime($formation['date_fin']);
                                $places_restantes = $formation['nombre_places'] - $formation['nb_inscrits'];
                                ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="card h-100">
                                        <div class="card-header bg-<?php 
                                            echo $formation['statut'] === 'planifie' ? 'info' : 
                                                ($formation['statut'] === 'en_cours' ? 'warning' : 
                                                ($formation['statut'] === 'termine' ? 'success' : 'secondary')); 
                                        ?>">
                                            <h5 class="card-title mb-0 text-white">
                                                <?php echo htmlspecialchars($formation['titre']); ?>
                                            </h5>
                                        </div>
                                        <div class="card-body">
                                            <p class="text-muted">
                                                <?php echo htmlspecialchars(substr($formation['description'], 0, 100)) . '...'; ?>
                                            </p>
                                            
                                            <p class="mb-1">
                                                <i class="fas fa-tag"></i>
                                                <span class="badge badge-secondary"><?php echo ucfirst($formation['categorie']); ?></span>
                                            </p>
                                            
                                            <p class="mb-1">
                                                <i class="fas fa-calendar"></i>
                                                <?php echo $date_debut->format('d/m/Y'); ?> - <?php echo $date_fin->format('d/m/Y'); ?>
                                            </p>
                                            
                                            <?php if ($formation['lieu']): ?>
                                                <p class="mb-1">
                                                    <i class="fas fa-map-marker-alt"></i>
                                                    <?php echo htmlspecialchars($formation['lieu']); ?>
                                                </p>
                                            <?php endif; ?>
                                            
                                            <?php if ($formation['formateur']): ?>
                                                <p class="mb-1">
                                                    <i class="fas fa-chalkboard-teacher"></i>
                                                    <?php echo htmlspecialchars($formation['formateur']); ?>
                                                </p>
                                            <?php endif; ?>
                                            
                                            <p class="mb-1">
                                                <i class="fas fa-users"></i>
                                                <?php echo $formation['nb_inscrits']; ?> / <?php echo $formation['nombre_places']; ?> places
                                                <?php if ($places_restantes > 0): ?>
                                                    <span class="text-success">(<?php echo $places_restantes; ?> restantes)</span>
                                                <?php else: ?>
                                                    <span class="text-danger">(Complet)</span>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                        <div class="card-footer">
                                            <a href="?id=<?php echo $formation['id']; ?>" class="btn btn-sm btn-info">
                                                <i class="fas fa-eye"></i> Détails
                                            </a>
                                            
                                            <?php
                                            $is_inscrit_check = $db->query(
                                                "SELECT * FROM formation_participants WHERE formation_id = ? AND user_id = ?",
                                                [$formation['id'], $user_id]
                                            )->fetch();
                                            ?>
                                            
                                            <?php if ($formation['statut'] === 'planifie'): ?>
                                                <?php if (!$is_inscrit_check && $places_restantes > 0): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="action" value="inscription">
                                                        <input type="hidden" name="formation_id" value="<?php echo $formation['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-success">
                                                            <i class="fas fa-check"></i> S'inscrire
                                                        </button>
                                                    </form>
                                                <?php elseif ($is_inscrit_check): ?>
                                                    <span class="badge badge-success">Inscrit</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div id="mes-formations" class="tab-pane fade">
                    <div class="card">
                        <div class="card-body p-0">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Formation</th>
                                        <th>Catégorie</th>
                                        <th>Dates</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($mes_formations)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-5">
                                                <div class="empty-state">
                                                    <i class="fas fa-graduation-cap"></i>
                                                    <p>Vous n'êtes inscrit à aucune formation</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($mes_formations as $formation): ?>
                                            <?php
                                            $date_debut = new DateTime($formation['date_debut']);
                                            $date_fin = new DateTime($formation['date_fin']);
                                            ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($formation['titre']); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge badge-secondary"><?php echo ucfirst($formation['categorie']); ?></span>
                                                </td>
                                                <td>
                                                    <?php echo $date_debut->format('d/m/Y'); ?> - <?php echo $date_fin->format('d/m/Y'); ?>
                                                </td>
                                                <td>
                                                    <span class="badge badge-<?php 
                                                        echo $formation['statut'] === 'planifie' ? 'info' : 
                                                            ($formation['statut'] === 'en_cours' ? 'warning' : 
                                                            ($formation['statut'] === 'termine' ? 'success' : 'secondary')); 
                                                    ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $formation['statut'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="?id=<?php echo $formation['id']; ?>" class="btn btn-sm btn-info">
                                                        <i class="fas fa-eye"></i> Détails
                                                    </a>
                                                    <?php if ($formation['statut'] === 'planifie'): ?>
                                                        <form method="POST" class="d-inline" onsubmit="return confirm('Confirmer la désinscription ?');">
                                                            <input type="hidden" name="action" value="desinscription">
                                                            <input type="hidden" name="formation_id" value="<?php echo $formation['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-warning">
                                                                <i class="fas fa-times"></i> Se désinscrire
                                                            </button>
                                                        </form>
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
        <?php else: ?>
            <div class="row mb-3">
                <div class="col-md-12">
                    <a href="formations.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour à la liste
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-<?php 
                            echo $formation_detail['statut'] === 'planifie' ? 'info' : 
                                ($formation_detail['statut'] === 'en_cours' ? 'warning' : 
                                ($formation_detail['statut'] === 'termine' ? 'success' : 'secondary')); 
                        ?>">
                            <h3 class="card-title text-white">
                                <i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($formation_detail['titre']); ?>
                            </h3>
                        </div>
                        <div class="card-body">
                            <p><?php echo nl2br(htmlspecialchars($formation_detail['description'])); ?></p>
                            
                            <hr>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong><i class="fas fa-tag"></i> Catégorie :</strong><br>
                                    <span class="badge badge-secondary"><?php echo ucfirst($formation_detail['categorie']); ?></span></p>
                                </div>
                                
                                <div class="col-md-6">
                                    <p><strong><i class="fas fa-info-circle"></i> Statut :</strong><br>
                                    <span class="badge badge-<?php 
                                        echo $formation_detail['statut'] === 'planifie' ? 'info' : 
                                            ($formation_detail['statut'] === 'en_cours' ? 'warning' : 
                                            ($formation_detail['statut'] === 'termine' ? 'success' : 'secondary')); 
                                    ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $formation_detail['statut'])); ?>
                                    </span></p>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong><i class="fas fa-calendar"></i> Date de début :</strong><br>
                                    <?php 
                                    $date_debut = new DateTime($formation_detail['date_debut']);
                                    echo $date_debut->format('d/m/Y');
                                    ?></p>
                                </div>
                                
                                <div class="col-md-6">
                                    <p><strong><i class="fas fa-calendar-check"></i> Date de fin :</strong><br>
                                    <?php 
                                    $date_fin = new DateTime($formation_detail['date_fin']);
                                    echo $date_fin->format('d/m/Y');
                                    ?></p>
                                </div>
                            </div>
                            
                            <?php if ($formation_detail['lieu']): ?>
                                <p><strong><i class="fas fa-map-marker-alt"></i> Lieu :</strong><br>
                                <?php echo htmlspecialchars($formation_detail['lieu']); ?></p>
                            <?php endif; ?>
                            
                            <?php if ($formation_detail['formateur']): ?>
                                <p><strong><i class="fas fa-chalkboard-teacher"></i> Formateur :</strong><br>
                                <?php echo htmlspecialchars($formation_detail['formateur']); ?></p>
                            <?php endif; ?>
                            
                            <p><strong><i class="fas fa-users"></i> Places :</strong><br>
                            <?php echo count($participants); ?> / <?php echo $formation_detail['nombre_places']; ?> inscrits</p>
                            
                            <?php if (!$is_inscrit && $formation_detail['statut'] === 'planifie' && count($participants) < $formation_detail['nombre_places']): ?>
                                <form method="POST" class="mt-3">
                                    <input type="hidden" name="action" value="inscription">
                                    <input type="hidden" name="formation_id" value="<?php echo $formation_detail['id']; ?>">
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-check"></i> S'inscrire à cette formation
                                    </button>
                                </form>
                            <?php elseif ($is_inscrit && $formation_detail['statut'] === 'planifie'): ?>
                                <form method="POST" class="mt-3" onsubmit="return confirm('Confirmer la désinscription ?');">
                                    <input type="hidden" name="action" value="desinscription">
                                    <input type="hidden" name="formation_id" value="<?php echo $formation_detail['id']; ?>">
                                    <button type="submit" class="btn btn-warning">
                                        <i class="fas fa-times"></i> Se désinscrire
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-users"></i> Participants inscrits</h3>
                        </div>
                        <div class="card-body p-0">
                            <ul class="list-group list-group-flush">
                                <?php if (empty($participants)): ?>
                                    <li class="list-group-item text-center text-muted">
                                        Aucun participant inscrit
                                    </li>
                                <?php else: ?>
                                    <?php foreach ($participants as $participant): ?>
                                        <li class="list-group-item">
                                            <strong><?php echo htmlspecialchars($participant['prenom'] . ' ' . $participant['nom']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($participant['departement']); ?></small>
                                            <?php if ($participant['statut_participation']): ?>
                                                <br><span class="badge badge-info"><?php echo ucfirst($participant['statut_participation']); ?></span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if (hasPermission('manage_team')): ?>
<div class="modal fade" id="createFormationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus"></i> Nouvelle formation</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Titre *</label>
                        <input type="text" name="titre" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description *</label>
                        <textarea name="description" class="form-control" rows="3" required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Catégorie *</label>
                        <select name="categorie" class="form-control" required>
                            <option value="vente">Techniques de vente</option>
                            <option value="management">Management</option>
                            <option value="logistique">Logistique</option>
                            <option value="numerique">Outils numériques</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Date de début *</label>
                                <input type="date" name="date_debut" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Date de fin *</label>
                                <input type="date" name="date_fin" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Lieu</label>
                        <input type="text" name="lieu" class="form-control" placeholder="Centre de formation">
                    </div>
                    
                    <div class="form-group">
                        <label>Formateur</label>
                        <input type="text" name="formateur" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label>Nombre de places *</label>
                        <input type="number" name="nombre_places" class="form-control" min="1" value="10" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer la formation</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
