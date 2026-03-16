<?php
require_once 'config/config.php';
requireLogin();

$page_title = 'Gestion des réunions';
$db = new Database();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'create') {
        $titre = sanitize($_POST['titre']);
        $description = sanitize($_POST['description']);
        $date_reunion = sanitize($_POST['date_reunion']);
        $duree = (int)$_POST['duree'];
        $lieu = sanitize($_POST['lieu']);
        $ordre_du_jour = sanitize($_POST['ordre_du_jour']);
        $participants = $_POST['participants'] ?? [];
        
        $db->query(
            "INSERT INTO reunions (titre, description, date_reunion, duree, lieu, ordre_du_jour, cree_par) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$titre, $description, $date_reunion, $duree, $lieu, $ordre_du_jour, $user_id]
        );
        
        $reunion_id = $db->lastInsertId();
        
        foreach ($participants as $participant_id) {
            $db->query(
                "INSERT INTO reunion_participants (reunion_id, user_id) VALUES (?, ?)",
                [$reunion_id, $participant_id]
            );
            
            $db->query(
                "INSERT INTO notifications (user_id, type, titre, message, lien) VALUES (?, 'reunion', ?, ?, ?)",
                [$participant_id, 'Nouvelle réunion planifiée', "Vous êtes invité à la réunion : $titre", "reunions.php?id=$reunion_id"]
            );
        }
        
        setFlashMessage('Réunion créée avec succès', 'success');
        redirect('reunions.php');
    }
    
    if ($action === 'update_cr') {
        $reunion_id = (int)$_POST['reunion_id'];
        $compte_rendu = sanitize($_POST['compte_rendu']);
        
        $db->query(
            "UPDATE reunions SET compte_rendu = ? WHERE id = ?",
            [$compte_rendu, $reunion_id]
        );
        
        setFlashMessage('Compte rendu enregistré', 'success');
        redirect('reunions.php?id=' . $reunion_id);
    }
    
    if ($action === 'update_presence') {
        $reunion_id = (int)$_POST['reunion_id'];
        $participant_id = (int)$_POST['participant_id'];
        $presence = sanitize($_POST['presence']);
        
        $db->query(
            "UPDATE reunion_participants SET presence = ? WHERE reunion_id = ? AND user_id = ?",
            [$presence, $reunion_id, $participant_id]
        );
        
        echo json_encode(['success' => true]);
        exit;
    }
    
    if ($action === 'delete' && hasPermission('all')) {
        $reunion_id = (int)$_POST['reunion_id'];
        $db->query("DELETE FROM reunions WHERE id = ?", [$reunion_id]);
        
        setFlashMessage('Réunion supprimée', 'success');
        redirect('reunions.php');
    }
}

$reunion_detail = null;
if (isset($_GET['id'])) {
    $reunion_id = (int)$_GET['id'];
    $reunion_detail = $db->query(
        "SELECT r.*, u.nom as createur_nom, u.prenom as createur_prenom 
         FROM reunions r 
         LEFT JOIN users u ON r.cree_par = u.id 
         WHERE r.id = ?",
        [$reunion_id]
    )->fetch();
    
    if ($reunion_detail) {
        $participants = $db->query(
            "SELECT rp.*, u.nom, u.prenom, u.email, u.departement 
             FROM reunion_participants rp 
             INNER JOIN users u ON rp.user_id = u.id 
             WHERE rp.reunion_id = ?",
            [$reunion_id]
        )->fetchAll();
    }
}

if ($role === 'administrateur' || $role === 'responsable') {
    $reunions = $db->query("
        SELECT r.*, u.nom as createur_nom, u.prenom as createur_prenom,
               (SELECT COUNT(*) FROM reunion_participants WHERE reunion_id = r.id) as nb_participants
        FROM reunions r
        LEFT JOIN users u ON r.cree_par = u.id
        ORDER BY r.date_reunion DESC
    ")->fetchAll();
} else {
    $reunions = $db->query("
        SELECT r.*, u.nom as createur_nom, u.prenom as createur_prenom,
               (SELECT COUNT(*) FROM reunion_participants WHERE reunion_id = r.id) as nb_participants
        FROM reunions r
        INNER JOIN reunion_participants rp ON r.id = rp.reunion_id
        LEFT JOIN users u ON r.cree_par = u.id
        WHERE rp.user_id = ?
        ORDER BY r.date_reunion DESC
    ", [$user_id])->fetchAll();
}

$users = $db->query("SELECT id, nom, prenom, departement FROM users WHERE statut = 'actif' ORDER BY nom, prenom")->fetchAll();

include 'includes/header.php';
?>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Gestion des réunions</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                    <li class="breadcrumb-item active">Réunions</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <?php if (!$reunion_detail): ?>
            <div class="row mb-3">
                <div class="col-md-12">
                    <button type="button" class="btn btn-success" data-toggle="modal" data-target="#createReunionModal">
                        <i class="fas fa-plus"></i> Nouvelle réunion
                    </button>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-calendar-alt"></i> Liste des réunions</h3>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Titre</th>
                                            <th>Date et heure</th>
                                            <th>Lieu</th>
                                            <th>Participants</th>
                                            <th>Organisateur</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($reunions)): ?>
                                            <tr>
                                                <td colspan="6" class="text-center py-5">
                                                    <div class="empty-state">
                                                        <i class="fas fa-calendar-times"></i>
                                                        <p>Aucune réunion planifiée</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($reunions as $reunion): ?>
                                                <?php
                                                $date = new DateTime($reunion['date_reunion']);
                                                $now = new DateTime();
                                                $is_past = $date < $now;
                                                ?>
                                                <tr class="<?php echo $is_past ? 'table-secondary' : ''; ?>">
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($reunion['titre']); ?></strong>
                                                        <?php if ($reunion['description']): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars(substr($reunion['description'], 0, 60)) . '...'; ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <i class="fas fa-calendar"></i> <?php echo $date->format('d/m/Y'); ?><br>
                                                        <i class="fas fa-clock"></i> <?php echo $date->format('H:i'); ?>
                                                        <?php if ($reunion['duree']): ?>
                                                            (<?php echo $reunion['duree']; ?> min)
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($reunion['lieu']): ?>
                                                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($reunion['lieu']); ?>
                                                        <?php else: ?>
                                                            -
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-info">
                                                            <i class="fas fa-users"></i> <?php echo $reunion['nb_participants']; ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($reunion['createur_prenom'] . ' ' . $reunion['createur_nom']); ?></td>
                                                    <td>
                                                        <a href="?id=<?php echo $reunion['id']; ?>" class="btn btn-sm btn-info">
                                                            <i class="fas fa-eye"></i> Détails
                                                        </a>
                                                        <?php if (hasPermission('all')): ?>
                                                            <button class="btn btn-sm btn-danger" onclick="deleteReunion(<?php echo $reunion['id']; ?>)">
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
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="row mb-3">
                <div class="col-md-12">
                    <a href="reunions.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour à la liste
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-info-circle"></i> Détails de la réunion</h3>
                        </div>
                        <div class="card-body">
                            <h4><?php echo htmlspecialchars($reunion_detail['titre']); ?></h4>
                            
                            <?php if ($reunion_detail['description']): ?>
                                <p class="text-muted"><?php echo nl2br(htmlspecialchars($reunion_detail['description'])); ?></p>
                            <?php endif; ?>
                            
                            <hr>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong><i class="fas fa-calendar"></i> Date :</strong><br>
                                    <?php 
                                    $date = new DateTime($reunion_detail['date_reunion']);
                                    echo $date->format('d/m/Y à H:i');
                                    ?></p>
                                </div>
                                
                                <div class="col-md-6">
                                    <p><strong><i class="fas fa-clock"></i> Durée :</strong><br>
                                    <?php echo $reunion_detail['duree'] ? $reunion_detail['duree'] . ' minutes' : 'Non spécifiée'; ?></p>
                                </div>
                            </div>
                            
                            <?php if ($reunion_detail['lieu']): ?>
                                <p><strong><i class="fas fa-map-marker-alt"></i> Lieu :</strong><br>
                                <?php echo htmlspecialchars($reunion_detail['lieu']); ?></p>
                            <?php endif; ?>
                            
                            <p><strong><i class="fas fa-user"></i> Organisateur :</strong><br>
                            <?php echo htmlspecialchars($reunion_detail['createur_prenom'] . ' ' . $reunion_detail['createur_nom']); ?></p>
                            
                            <?php if ($reunion_detail['ordre_du_jour']): ?>
                                <hr>
                                <h5><i class="fas fa-list"></i> Ordre du jour</h5>
                                <div class="bg-light p-3 rounded">
                                    <?php echo nl2br(htmlspecialchars($reunion_detail['ordre_du_jour'])); ?>
                                </div>
                            <?php endif; ?>
                            
                            <hr>
                            <h5><i class="fas fa-file-alt"></i> Compte rendu</h5>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_cr">
                                <input type="hidden" name="reunion_id" value="<?php echo $reunion_detail['id']; ?>">
                                <textarea name="compte_rendu" class="form-control" rows="6" <?php echo !hasPermission('all') && !hasPermission('manage_team') ? 'readonly' : ''; ?>><?php echo htmlspecialchars($reunion_detail['compte_rendu'] ?? ''); ?></textarea>
                                <?php if (hasPermission('all') || hasPermission('manage_team')): ?>
                                    <button type="submit" class="btn btn-primary mt-2">
                                        <i class="fas fa-save"></i> Enregistrer le compte rendu
                                    </button>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-users"></i> Participants</h3>
                        </div>
                        <div class="card-body p-0">
                            <ul class="list-group list-group-flush">
                                <?php foreach ($participants as $participant): ?>
                                    <li class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?php echo htmlspecialchars($participant['prenom'] . ' ' . $participant['nom']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($participant['departement']); ?></small>
                                            </div>
                                            <?php if (hasPermission('all') || hasPermission('manage_team')): ?>
                                                <select class="form-control form-control-sm w-auto presence-select" 
                                                        data-reunion-id="<?php echo $reunion_detail['id']; ?>"
                                                        data-participant-id="<?php echo $participant['user_id']; ?>">
                                                    <option value="">-</option>
                                                    <option value="present" <?php echo $participant['presence'] === 'present' ? 'selected' : ''; ?>>Présent</option>
                                                    <option value="absent" <?php echo $participant['presence'] === 'absent' ? 'selected' : ''; ?>>Absent</option>
                                                    <option value="excuse" <?php echo $participant['presence'] === 'excuse' ? 'selected' : ''; ?>>Excusé</option>
                                                </select>
                                            <?php else: ?>
                                                <?php if ($participant['presence']): ?>
                                                    <span class="badge badge-<?php echo $participant['presence'] === 'present' ? 'success' : ($participant['presence'] === 'excuse' ? 'warning' : 'danger'); ?>">
                                                        <?php echo ucfirst($participant['presence']); ?>
                                                    </span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="modal fade" id="createReunionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus"></i> Nouvelle réunion</h5>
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
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Date et heure *</label>
                                <input type="datetime-local" name="date_reunion" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Durée (minutes)</label>
                                <input type="number" name="duree" class="form-control" value="60" min="15" step="15">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Lieu</label>
                        <input type="text" name="lieu" class="form-control" placeholder="Salle de réunion A">
                    </div>
                    
                    <div class="form-group">
                        <label>Ordre du jour</label>
                        <textarea name="ordre_du_jour" class="form-control" rows="4"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Participants *</label>
                        <select name="participants[]" class="form-control" multiple size="8" required>
                            <?php foreach ($users as $u): ?>
                                <option value="<?php echo $u['id']; ?>">
                                    <?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom'] . ' - ' . $u['departement']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Maintenez Ctrl pour sélectionner plusieurs participants</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer la réunion</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.presence-select').forEach(select => {
    select.addEventListener('change', function() {
        const reunionId = this.dataset.reunionId;
        const participantId = this.dataset.participantId;
        const presence = this.value;
        
        const formData = new FormData();
        formData.append('action', 'update_presence');
        formData.append('reunion_id', reunionId);
        formData.append('participant_id', participantId);
        formData.append('presence', presence);
        
        fetch('reunions.php', {
            method: 'POST',
            body: formData
        });
    });
});

function deleteReunion(id) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette réunion ?')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('reunion_id', id);
        
        fetch('reunions.php', {
            method: 'POST',
            body: formData
        }).then(() => {
            location.reload();
        });
    }
}
</script>

<?php include 'includes/footer.php'; ?>
