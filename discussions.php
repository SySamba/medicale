<?php
require_once 'config/config.php';
requireLogin();

$page_title = 'Discussions';
$db = new Database();

$user_id = $_SESSION['user_id'];

$all_users = $db->query("
    SELECT u.id, u.nom, u.prenom, u.role, u.statut,
           (SELECT COUNT(*) FROM chat_messages m 
            INNER JOIN chat_channels c ON m.channel_id = c.id
            INNER JOIN chat_channel_members cm1 ON c.id = cm1.channel_id
            INNER JOIN chat_channel_members cm2 ON c.id = cm2.channel_id
            WHERE c.type = 'direct'
            AND cm1.user_id = ?
            AND cm2.user_id = u.id
            AND m.supprime = FALSE
            AND m.date_creation > COALESCE(
                (SELECT derniere_lecture FROM chat_channel_members 
                 WHERE channel_id = c.id AND user_id = ?), '1970-01-01'
            )) as nb_non_lus
    FROM users u
    WHERE u.statut = 'actif' AND u.id != ?
    ORDER BY u.nom, u.prenom
", [$user_id, $user_id, $user_id])->fetchAll();

$medical_channel = $db->query("
    SELECT c.*, 
           COUNT(DISTINCT cm.user_id) as nb_membres,
           (SELECT COUNT(*) FROM chat_messages WHERE channel_id = c.id AND supprime = FALSE) as nb_messages,
           (SELECT COUNT(*) FROM chat_messages m 
            WHERE m.channel_id = c.id 
            AND m.supprime = FALSE
            AND m.date_creation > COALESCE((SELECT derniere_lecture FROM chat_channel_members WHERE channel_id = c.id AND user_id = ?), '1970-01-01')) as nb_non_lus
    FROM chat_channels c
    INNER JOIN chat_channel_members cm ON c.id = cm.channel_id
    WHERE c.nom = 'Général' AND cm.user_id = ?
    LIMIT 1
", [$user_id, $user_id])->fetch();

$active_channel_id = null;
$active_user_id = null;

if (isset($_GET['channel'])) {
    $active_channel_id = (int)$_GET['channel'];
} elseif (isset($_GET['user'])) {
    $active_user_id = (int)$_GET['user'];
} else {
    $active_channel_id = $medical_channel['id'] ?? null;
}

$active_channel = null;
$messages = [];
$channel_members = [];

if ($active_user_id) {
    $existing_dm = $db->query("
        SELECT c.id 
        FROM chat_channels c
        INNER JOIN chat_channel_members cm1 ON c.id = cm1.channel_id
        INNER JOIN chat_channel_members cm2 ON c.id = cm2.channel_id
        WHERE c.type = 'direct'
        AND cm1.user_id = ?
        AND cm2.user_id = ?
    ", [$user_id, $active_user_id])->fetch();
    
    if ($existing_dm) {
        $active_channel_id = $existing_dm['id'];
    } else {
        $other_user = $db->query("SELECT nom, prenom FROM users WHERE id = ?", [$active_user_id])->fetch();
        
        if ($other_user) {
            $channel_name = 'DM_' . min($user_id, $active_user_id) . '_' . max($user_id, $active_user_id);
            
            $db->query(
                "INSERT INTO chat_channels (nom, description, type, cree_par) VALUES (?, ?, 'direct', ?)",
                [$channel_name, 'Message direct', $user_id]
            );
            
            $active_channel_id = $db->lastInsertId();
            
            $db->query(
                "INSERT INTO chat_channel_members (channel_id, user_id, role) VALUES (?, ?, 'membre')",
                [$active_channel_id, $user_id]
            );
            
            $db->query(
                "INSERT INTO chat_channel_members (channel_id, user_id, role) VALUES (?, ?, 'membre')",
                [$active_channel_id, $active_user_id]
            );
        }
    }
}

if ($active_channel_id) {
    $active_channel = $db->query("
        SELECT c.*, cm.role as user_role
        FROM chat_channels c
        INNER JOIN chat_channel_members cm ON c.id = cm.channel_id
        WHERE c.id = ? AND cm.user_id = ?
    ", [$active_channel_id, $user_id])->fetch();
    
    if ($active_channel) {
        if ($active_channel['type'] === 'direct') {
            $other_member = $db->query("
                SELECT u.nom, u.prenom 
                FROM chat_channel_members cm
                INNER JOIN users u ON cm.user_id = u.id
                WHERE cm.channel_id = ? AND cm.user_id != ?
                LIMIT 1
            ", [$active_channel_id, $user_id])->fetch();
            
            if ($other_member) {
                $active_channel['nom'] = $other_member['prenom'] . ' ' . $other_member['nom'];
            }
        }
        
        $messages = $db->query("
            SELECT m.*, 
                   u.nom, u.prenom, u.role as user_role,
                   (SELECT COUNT(*) FROM chat_reactions WHERE message_id = m.id) as nb_reactions
            FROM chat_messages m
            INNER JOIN users u ON m.user_id = u.id
            WHERE m.channel_id = ? AND m.supprime = FALSE
            ORDER BY m.date_creation ASC
        ", [$active_channel_id])->fetchAll();
        
        $channel_members = $db->query("
            SELECT u.id, u.nom, u.prenom, u.role, u.statut, cm.role as channel_role
            FROM chat_channel_members cm
            INNER JOIN users u ON cm.user_id = u.id
            WHERE cm.channel_id = ?
            ORDER BY u.nom, u.prenom
        ", [$active_channel_id])->fetchAll();
        
        $db->query("
            UPDATE chat_channel_members 
            SET derniere_lecture = NOW() 
            WHERE channel_id = ? AND user_id = ?
        ", [$active_channel_id, $user_id]);
    }
}

include 'includes/header.php';
?>

<style>
.chat-container {
    height: calc(100vh - 150px);
    display: flex;
}
.chat-sidebar {
    width: 280px;
    background: #fff;
    border-right: 1px solid #dee2e6;
    overflow-y: auto;
}
@media (max-width: 768px) {
    .chat-container {
        height: calc(100vh - 100px);
        flex-direction: column;
    }
    .chat-sidebar {
        width: 100%;
        height: auto;
        max-height: 40vh;
        border-right: none;
        border-bottom: 1px solid #dee2e6;
    }
    .chat-main {
        height: 60vh !important;
    }
}
.chat-main {
    flex: 1;
    display: flex;
    flex-direction: column;
    background: #f8f9fa;
}
.chat-header {
    background: #fff;
    padding: 15px 20px;
    border-bottom: 1px solid #dee2e6;
}
.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 20px;
}
.chat-input {
    background: #fff;
    padding: 15px 20px;
    border-top: 1px solid #dee2e6;
}
.channel-item {
    padding: 10px 15px;
    cursor: pointer;
    border-left: 3px solid transparent;
    transition: all 0.2s;
}
.channel-item:hover {
    background: #f8f9fa;
}
.channel-item.active {
    background: #e9ecef;
    border-left-color: #7AC143;
}
.channel-item .badge {
    float: right;
}
.message-item {
    margin-bottom: 20px;
    display: flex;
    gap: 10px;
}
.message-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #7AC143;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    flex-shrink: 0;
}
.message-content {
    flex: 1;
}
.message-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 5px;
}
.message-author {
    font-weight: bold;
}
.message-time {
    font-size: 0.85rem;
    color: #6c757d;
}
.message-text {
    background: #fff;
    padding: 10px 15px;
    border-radius: 8px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
}
.typing-indicator {
    padding: 10px 15px;
    background: #fff;
    border-radius: 8px;
    display: inline-block;
}
.typing-indicator span {
    height: 8px;
    width: 8px;
    background: #7AC143;
    border-radius: 50%;
    display: inline-block;
    margin: 0 2px;
    animation: typing 1.4s infinite;
}
.typing-indicator span:nth-child(2) {
    animation-delay: 0.2s;
}
.typing-indicator span:nth-child(3) {
    animation-delay: 0.4s;
}
@keyframes typing {
    0%, 60%, 100% { transform: translateY(0); }
    30% { transform: translateY(-10px); }
}
</style>

<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0"><i class="fas fa-comments"></i> Discussions</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                    <li class="breadcrumb-item active">Discussions</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        <div class="chat-container">
            <div class="chat-sidebar">
                <div class="p-3 border-bottom bg-light">
                    <h6 class="mb-0"><i class="fas fa-comments"></i> Discussions</h6>
                </div>
                
                <div class="channel-list">
                    <?php if ($medical_channel): ?>
                        <a href="?channel=<?php echo $medical_channel['id']; ?>" class="channel-item <?php echo $medical_channel['id'] == $active_channel_id ? 'active' : ''; ?> text-decoration-none text-dark d-block">
                            <div>
                                <i class="fas fa-building" style="color: #7AC143;"></i>
                                <strong>Medical Distribution</strong>
                                <?php if ($medical_channel['nb_non_lus'] > 0): ?>
                                    <span class="badge bg-danger"><?php echo $medical_channel['nb_non_lus']; ?></span>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted">Tout le monde peut voir</small>
                        </a>
                        <div class="border-bottom my-2"></div>
                    <?php endif; ?>
                    
                    <div class="px-3 py-2">
                        <small class="text-muted"><i class="fas fa-users"></i> Utilisateurs</small>
                    </div>
                    
                    <?php foreach ($all_users as $user): ?>
                        <a href="?user=<?php echo $user['id']; ?>" class="channel-item <?php echo $active_user_id == $user['id'] ? 'active' : ''; ?> text-decoration-none text-dark d-block">
                            <div class="d-flex align-items-center">
                                <div class="user-avatar me-2" style="width: 30px; height: 30px; background-color: #7AC143; color: white; display: flex; align-items: center; justify-content: center; border-radius: 50%; font-size: 12px; font-weight: bold;">
                                    <?php echo strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)); ?>
                                </div>
                                <div class="flex-grow-1">
                                    <strong><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></strong>
                                    <?php if ($user['nb_non_lus'] > 0): ?>
                                        <span class="badge bg-danger"><?php echo $user['nb_non_lus']; ?></span>
                                    <?php endif; ?>
                                    <br>
                                    <small class="text-muted">Message privé</small>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <?php if ($active_channel): ?>
            <div class="chat-main">
                <div class="chat-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">
                                <?php if ($active_channel['type'] === 'public' && $active_channel['nom'] === 'Général'): ?>
                                    <i class="fas fa-building" style="color: #7AC143;"></i>
                                    Medical Distribution
                                <?php elseif ($active_channel['type'] === 'direct'): ?>
                                    <i class="fas fa-user"></i>
                                    <?php echo htmlspecialchars($active_channel['nom']); ?>
                                <?php else: ?>
                                    <i class="fas fa-hashtag"></i>
                                    <?php echo htmlspecialchars($active_channel['nom']); ?>
                                <?php endif; ?>
                            </h5>
                            <small class="text-muted">
                                <?php if ($active_channel['type'] === 'public' && $active_channel['nom'] === 'Général'): ?>
                                    Tout le monde peut voir les messages
                                <?php elseif ($active_channel['type'] === 'direct'): ?>
                                    Message privé
                                <?php else: ?>
                                    <?php echo htmlspecialchars($active_channel['description']); ?>
                                <?php endif; ?>
                            </small>
                        </div>
                        <?php if ($active_channel['type'] !== 'direct'): ?>
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#channelInfoModal">
                                <i class="fas fa-info-circle"></i> Infos
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="chat-messages" id="chatMessages">
                    <?php if (empty($messages)): ?>
                        <div class="text-center text-muted mt-5">
                            <i class="fas fa-comments fa-3x mb-3"></i>
                            <p>Aucun message dans ce canal. Soyez le premier à écrire !</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages as $msg): ?>
                            <div class="message-item">
                                <div class="message-avatar">
                                    <?php echo strtoupper(substr($msg['prenom'], 0, 1) . substr($msg['nom'], 0, 1)); ?>
                                </div>
                                <div class="message-content">
                                    <div class="message-header">
                                        <span class="message-author"><?php echo htmlspecialchars($msg['prenom'] . ' ' . $msg['nom']); ?></span>
                                        <span class="badge badge-<?php 
                                            echo $msg['user_role'] === 'administrateur' ? 'danger' : 
                                                ($msg['user_role'] === 'responsable' ? 'warning' : 'info'); 
                                        ?>"><?php echo ucfirst($msg['user_role']); ?></span>
                                        <span class="message-time">
                                            <?php 
                                            $date = new DateTime($msg['date_creation']);
                                            echo $date->format('d/m/Y H:i');
                                            ?>
                                        </span>
                                    </div>
                                    <div class="message-text">
                                        <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                        <?php if ($msg['fichier_url']): ?>
                                            <div class="mt-2">
                                                <?php 
                                                $ext = strtolower(pathinfo($msg['fichier_url'], PATHINFO_EXTENSION));
                                                $image_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                                                if (in_array($ext, $image_exts)): 
                                                ?>
                                                    <a href="<?php echo htmlspecialchars($msg['fichier_url']); ?>" target="_blank">
                                                        <img src="<?php echo htmlspecialchars($msg['fichier_url']); ?>" alt="Image" style="max-width: 300px; max-height: 300px; border-radius: 8px;">
                                                    </a>
                                                <?php else: ?>
                                                    <a href="<?php echo htmlspecialchars($msg['fichier_url']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-download"></i> Télécharger le fichier
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <div class="chat-input">
                    <form id="messageForm" method="POST" action="api/chat_send_message.php" enctype="multipart/form-data">
                        <input type="hidden" name="channel_id" value="<?php echo $active_channel_id; ?>">
                        <div class="mb-2" id="filePreview" style="display: none;">
                            <div class="alert alert-info d-flex justify-content-between align-items-center">
                                <span><i class="fas fa-file"></i> <span id="fileName"></span></span>
                                <button type="button" class="btn btn-sm btn-danger" onclick="removeFile()">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                        <div class="input-group">
                            <input type="file" name="fichier" id="fileInput" class="d-none" accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.txt">
                            <button type="button" class="btn btn-secondary" onclick="document.getElementById('fileInput').click()">
                                <i class="fas fa-paperclip"></i>
                            </button>
                            <input type="text" name="message" id="messageInput" class="form-control" placeholder="Écrivez votre message..." autocomplete="off">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-paper-plane"></i> Envoyer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php else: ?>
            <div class="chat-main d-flex align-items-center justify-content-center">
                <div class="text-center text-muted">
                    <i class="fas fa-comments fa-4x mb-3"></i>
                    <h4>Sélectionnez Medical Distribution ou un utilisateur pour commencer</h4>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($active_channel && $active_channel['type'] !== 'direct'): ?>
<div class="modal fade" id="channelInfoModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-info-circle"></i> Informations</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <h6><i class="fas fa-users"></i> Membres (<?php echo count($channel_members); ?>)</h6>
                <div class="list-group">
                    <?php foreach ($channel_members as $member): ?>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo htmlspecialchars($member['prenom'] . ' ' . $member['nom']); ?></strong>
                                    <span class="badge badge-<?php 
                                        echo $member['role'] === 'administrateur' ? 'danger' : 
                                            ($member['role'] === 'responsable' ? 'warning' : 'info'); 
                                    ?>"><?php echo ucfirst($member['role']); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
const chatMessages = document.getElementById('chatMessages');
if (chatMessages) {
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

const fileInput = document.getElementById('fileInput');
const filePreview = document.getElementById('filePreview');
const fileName = document.getElementById('fileName');

if (fileInput) {
    fileInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            fileName.textContent = this.files[0].name;
            filePreview.style.display = 'block';
        }
    });
}

function removeFile() {
    fileInput.value = '';
    filePreview.style.display = 'none';
}

document.getElementById('messageForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const messageInput = document.getElementById('messageInput');
    const hasFile = fileInput.files && fileInput.files[0];
    const hasMessage = messageInput.value.trim();
    
    if (!hasFile && !hasMessage) {
        alert('Veuillez écrire un message ou joindre un fichier');
        return;
    }
    
    if (!hasMessage && hasFile) {
        formData.set('message', '[Fichier joint]');
    }
    
    fetch('api/chat_send_message.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            messageInput.value = '';
            removeFile();
            location.reload();
        } else {
            alert(data.message || 'Erreur lors de l\'envoi du message');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert('Erreur lors de l\'envoi du message');
    });
});

setInterval(function() {
    const currentChannel = <?php echo $active_channel_id ?? 'null'; ?>;
    if (currentChannel) {
        fetch('api/chat_check_new_messages.php?channel=' + currentChannel)
            .then(response => response.json())
            .then(data => {
                if (data.has_new) {
                    location.reload();
                }
            });
    }
}, 5000);
</script>

<?php include 'includes/footer.php'; ?>
