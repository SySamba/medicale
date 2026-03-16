<div class="kanban-card task-card priority-<?php echo $tache['priorite']; ?>">
    <div class="d-flex justify-content-between align-items-start mb-2">
        <h6 class="mb-0"><?php echo htmlspecialchars($tache['titre']); ?></h6>
        <span class="badge badge-priority-<?php echo $tache['priorite']; ?>">
            <?php echo ucfirst($tache['priorite']); ?>
        </span>
    </div>
    
    <?php if ($tache['description']): ?>
        <p class="text-muted small mb-2">
            <?php echo htmlspecialchars(substr($tache['description'], 0, 80)) . (strlen($tache['description']) > 80 ? '...' : ''); ?>
        </p>
    <?php endif; ?>
    
    <div class="mb-2">
        <small class="text-muted">Progression</small>
        <div class="progress" style="height: 8px;">
            <div class="progress-bar" role="progressbar" 
                 style="width: <?php echo $tache['pourcentage_avancement']; ?>%"
                 aria-valuenow="<?php echo $tache['pourcentage_avancement']; ?>" 
                 aria-valuemin="0" aria-valuemax="100">
            </div>
        </div>
        <small class="text-muted"><?php echo $tache['pourcentage_avancement']; ?>%</small>
    </div>
    
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div>
            <i class="fas fa-user text-muted"></i>
            <small><?php echo htmlspecialchars($tache['prenom'] . ' ' . substr($tache['nom'], 0, 1) . '.'); ?></small>
        </div>
        
        <?php if ($tache['date_limite']): ?>
            <div>
                <i class="fas fa-calendar text-muted"></i>
                <small>
                    <?php 
                    $date = new DateTime($tache['date_limite']);
                    echo $date->format('d/m');
                    if ($tache['date_limite'] < date('Y-m-d') && $tache['statut'] != 'termine') {
                        echo ' <i class="fas fa-exclamation-circle text-danger"></i>';
                    }
                    ?>
                </small>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="d-flex justify-content-between mt-2 pt-2 border-top">
        <button class="btn btn-sm btn-info" onclick="viewTask(<?php echo $tache['id']; ?>)" title="Voir détails">
            <i class="fas fa-eye"></i>
        </button>
        <button class="btn btn-sm btn-warning" onclick="editTask(<?php echo $tache['id']; ?>)" title="Modifier">
            <i class="fas fa-edit"></i>
        </button>
        <?php if (hasPermission('all')): ?>
            <button class="btn btn-sm btn-danger" onclick="deleteTask(<?php echo $tache['id']; ?>)" title="Supprimer">
                <i class="fas fa-trash"></i>
            </button>
        <?php endif; ?>
    </div>
</div>
