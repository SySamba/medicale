<?php
require_once 'config/config.php';
requireLogin();

$page_title = 'Discussions';
$db = new Database();

$user_id = $_SESSION['user_id'];

$active_channel_id = null;
$active_user_id = null;

$default_channel = $db->query("
    SELECT c.id FROM chat_channels c
    INNER JOIN chat_channel_members cm ON c.id = cm.channel_id
    WHERE c.nom = 'Général' AND cm.user_id = ?
    LIMIT 1
", [$user_id])->fetch();

if (!$default_channel) {
    $general_channel = $db->query("SELECT id FROM chat_channels WHERE nom = 'Général' LIMIT 1")->fetch();
    if ($general_channel) {
        $db->query(
            "INSERT IGNORE INTO chat_channel_members (channel_id, user_id, role) VALUES (?, ?, 'membre')",
            [$general_channel['id'], $user_id]
        );
        $default_channel = ['id' => $general_channel['id']];
    }
}

if (isset($_GET['channel'])) {
    $active_channel_id = (int)$_GET['channel'];
} elseif (isset($_GET['user'])) {
    $active_user_id = (int)$_GET['user'];
} else {
    $active_channel_id = $default_channel['id'] ?? null;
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

$all_users = $db->query("
    SELECT u.id, u.nom, u.prenom, u.role, u.statut,
           (SELECT COUNT(*) FROM chat_messages m 
            INNER JOIN chat_channels c ON m.channel_id = c.id
            INNER JOIN chat_channel_members cm1 ON c.id = cm1.channel_id
            INNER JOIN chat_channel_members cm2 ON c.id = cm2.channel_id
            WHERE c.type = 'direct'
            AND cm1.user_id = ?
            AND cm2.user_id = u.id
            AND m.user_id != ?
            AND m.supprime = FALSE
            AND m.date_creation > COALESCE(
                (SELECT derniere_lecture FROM chat_channel_members 
                 WHERE channel_id = c.id AND user_id = ?), '1970-01-01'
            )) as nb_non_lus
    FROM users u
    WHERE u.statut = 'actif' AND u.id != ?
    ORDER BY u.nom, u.prenom
", [$user_id, $user_id, $user_id, $user_id])->fetchAll();

$medical_channel = $db->query("
    SELECT c.*, 
           COUNT(DISTINCT cm.user_id) as nb_membres,
           (SELECT COUNT(*) FROM chat_messages WHERE channel_id = c.id AND supprime = FALSE) as nb_messages,
           (SELECT COUNT(*) FROM chat_messages m 
            WHERE m.channel_id = c.id 
            AND m.user_id != ?
            AND m.supprime = FALSE
            AND m.date_creation > COALESCE((SELECT derniere_lecture FROM chat_channel_members WHERE channel_id = c.id AND user_id = ?), '1970-01-01')) as nb_non_lus
    FROM chat_channels c
    INNER JOIN chat_channel_members cm ON c.id = cm.channel_id
    WHERE c.nom = 'Général' AND cm.user_id = ?
    LIMIT 1
", [$user_id, $user_id, $user_id])->fetch();

include 'includes/header.php';
?>

<style>
.chat-container {
    height: calc(100vh - 150px);
    display: flex;
}
.chat-sidebar {
    width: 300px;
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
    background: #e5ddd5;
    background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect fill="%23f0f0f0" width="100" height="100" opacity="0.05"/></svg>');
}
.chat-header {
    background: #7AC143;
    color: white;
    padding: 15px 20px;
    border-bottom: 2px solid #6ab033;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}
.chat-header h5 {
    color: white;
    margin-bottom: 0;
}
.chat-header small {
    color: rgba(255,255,255,0.9);
}
.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 20px;
    background: #e5ddd5;
    display: flex;
    flex-direction: column;
}
.chat-input {
    background: #f0f0f0;
    padding: 15px 20px;
    border-top: 1px solid #dee2e6;
}
.channel-item {
    padding: 12px 15px;
    cursor: pointer;
    border-left: 3px solid transparent;
    transition: all 0.2s;
    border-bottom: 1px solid #f0f0f0;
}
.channel-item:hover {
    background: #f8f9fa;
}
.channel-item.active {
    background: #e9f5e9;
    border-left-color: #7AC143;
}
.channel-item .badge {
    float: right;
}
.message-item {
    margin-bottom: 4px;
    display: flex;
    gap: 8px;
    max-width: 70%;
    clear: both;
    width: fit-content;
}
.message-item.sent {
    margin-left: auto;
    margin-right: 0;
    flex-direction: row-reverse;
    align-self: flex-end;
}
.message-item.received {
    margin-left: 0;
    margin-right: auto;
    align-self: flex-start;
}
.message-item.first-in-group {
    margin-top: 12px;
}
.message-item.last-in-group {
    margin-bottom: 12px;
}
.message-item:not(.show-avatar) .message-avatar {
    visibility: hidden;
}
.message-avatar {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    background: #7AC143;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    flex-shrink: 0;
    font-size: 0.85rem;
}
.message-item.sent .message-avatar {
    background: #128C7E;
}
.message-content {
    flex: 1;
    max-width: 100%;
}
.message-wrapper {
    display: inline-block;
    max-width: 100%;
}
.message-item.sent .message-wrapper {
    text-align: right;
}
.message-header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 4px;
    font-size: 0.85rem;
}
.message-item.sent .message-header {
    flex-direction: row-reverse;
    justify-content: flex-start;
}
.message-author {
    font-weight: 600;
    color: #075e54;
}
.message-item.sent .message-author {
    color: #128C7E;
}
.message-time {
    font-size: 0.75rem;
    color: #667781;
}
.message-text {
    background: #fff;
    padding: 8px 12px;
    border-radius: 8px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
    position: relative;
    word-wrap: break-word;
    display: inline-block;
    max-width: 100%;
}
.message-item.sent .message-text {
    background: #dcf8c6;
    border-bottom-right-radius: 2px;
}
.message-item.received .message-text {
    background: #fff;
    border-bottom-left-radius: 2px;
}
.message-text::before {
    content: '';
    position: absolute;
    bottom: 0;
    width: 0;
    height: 0;
    border-style: solid;
}
.message-item.received .message-text::before {
    left: -8px;
    border-width: 0 8px 8px 0;
    border-color: transparent #fff transparent transparent;
}
.message-item.sent .message-text::before {
    right: -8px;
    border-width: 0 0 8px 8px;
    border-color: transparent transparent #dcf8c6 transparent;
}
.message-meta {
    display: flex;
    align-items: center;
    gap: 4px;
    justify-content: flex-end;
    margin-top: 2px;
    font-size: 0.7rem;
    color: #667781;
}
.message-item.sent .message-meta {
    color: #667781;
}
.day-separator {
    text-align: center;
    margin: 20px 0;
    position: relative;
}
.day-separator span {
    background: #e1f5d1;
    color: #667781;
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 0.75rem;
    font-weight: 500;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
    display: inline-block;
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
                        <div style="padding: 20px;">
                            <div class="message-item received first-in-group show-avatar" style="max-width: 80%;">
                                <div class="message-avatar" style="background: #128C7E;">
                                    <i class="fas fa-comments"></i>
                                </div>
                                <div class="message-content">
                                    <div class="message-wrapper">
                                        <div class="message-header">
                                            <span class="message-author">Medical Distribution</span>
                                        </div>
                                        <div class="message-text">
                                            Aucun message dans ce canal. Soyez le premier à écrire ! 💬
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php 
                        $prev_date = null;
                        $prev_user = null;
                        $msg_count = count($messages);
                        
                        foreach ($messages as $index => $msg): 
                            $is_sent = ($msg['user_id'] == $user_id);
                            $msg_date = new DateTime($msg['date_creation']);
                            $current_date = $msg_date->format('Y-m-d');
                            
                            // Vérifier si c'est un nouveau jour
                            if ($prev_date !== $current_date):
                                $today = (new DateTime())->format('Y-m-d');
                                $yesterday = (new DateTime('-1 day'))->format('Y-m-d');
                                
                                if ($current_date === $today) {
                                    $day_label = "Aujourd'hui";
                                } elseif ($current_date === $yesterday) {
                                    $day_label = "Hier";
                                } else {
                                    $day_label = $msg_date->format('d/m/Y');
                                }
                        ?>
                            <div class="day-separator">
                                <span><?php echo $day_label; ?></span>
                            </div>
                        <?php 
                            endif;
                            
                            // Logique de regroupement
                            $next_msg = isset($messages[$index + 1]) ? $messages[$index + 1] : null;
                            $is_first_in_group = ($prev_user !== $msg['user_id']);
                            $is_last_in_group = (!$next_msg || $next_msg['user_id'] !== $msg['user_id']);
                            
                            $group_classes = [];
                            if ($is_first_in_group) $group_classes[] = 'first-in-group';
                            if ($is_last_in_group) $group_classes[] = 'last-in-group';
                            if ($is_first_in_group) $group_classes[] = 'show-avatar';
                            
                            $prev_date = $current_date;
                            $prev_user = $msg['user_id'];
                        ?>
                            <div class="message-item <?php echo $is_sent ? 'sent' : 'received'; ?> <?php echo implode(' ', $group_classes); ?>" data-message-id="<?php echo $msg['id']; ?>" data-user-id="<?php echo $msg['user_id']; ?>">
                                <div class="message-avatar">
                                    <?php echo strtoupper(substr($msg['prenom'], 0, 1) . substr($msg['nom'], 0, 1)); ?>
                                </div>
                                <div class="message-content">
                                    <div class="message-wrapper">
                                        <?php if (!$is_sent && $is_first_in_group): ?>
                                        <div class="message-header">
                                            <span class="message-author"><?php echo htmlspecialchars($msg['prenom'] . ' ' . $msg['nom']); ?></span>
                                        </div>
                                        <?php endif; ?>
                                        <div class="message-text">
                                            <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                            <?php if ($msg['fichier_url']): ?>
                                                <div style="margin-top: 8px;">
                                                    <?php 
                                                    $ext = strtolower(pathinfo($msg['fichier_url'], PATHINFO_EXTENSION));
                                                    $image_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                                                    if (in_array($ext, $image_exts)): 
                                                    ?>
                                                        <a href="<?php echo htmlspecialchars($msg['fichier_url']); ?>" target="_blank">
                                                            <img src="<?php echo htmlspecialchars($msg['fichier_url']); ?>" alt="Image" style="max-width: 250px; max-height: 250px; border-radius: 8px; display: block;">
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="<?php echo htmlspecialchars($msg['fichier_url']); ?>" target="_blank" style="color: #128C7E; text-decoration: none;">
                                                            <i class="fas fa-file"></i> Fichier joint
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                            <div class="message-meta">
                                                <span class="message-time">
                                                    <?php echo $msg_date->format('H:i'); ?>
                                                </span>
                                                <?php if ($is_sent): ?>
                                                    <i class="fas fa-check-double" style="font-size: 0.7rem; color: #53bdeb;"></i>
                                                <?php endif; ?>
                                            </div>
                                        </div>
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
let lastMessageId = 0;
let lastMessageUserId = 0;
let lastMessageDate = '';
let isLoadingMessages = false;

function createDaySeparator(dateString) {
    const date = new Date(dateString);
    const today = new Date();
    const yesterday = new Date();
    yesterday.setDate(yesterday.getDate() - 1);
    
    let label;
    if (date.toDateString() === today.toDateString()) {
        label = "Aujourd'hui";
    } else if (date.toDateString() === yesterday.toDateString()) {
        label = "Hier";
    } else {
        const day = String(date.getDate()).padStart(2, '0');
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const year = date.getFullYear();
        label = `${day}/${month}/${year}`;
    }
    
    return `<div class="day-separator"><span>${label}</span></div>`;
}

function refreshDiscussionsSidebar() {
    fetch('<?php echo BASE_URL; ?>api/get_unread_messages.php')
        .then(r => r.json())
        .then(data => {
            const sidebarBadge = document.getElementById('sidebar-msg-count');
            if (sidebarBadge) {
                const count = data.unread_count || 0;
                if (count > 0) {
                    sidebarBadge.textContent = count;
                    sidebarBadge.style.display = 'inline';
                } else {
                    sidebarBadge.style.display = 'none';
                }
            }
        })
        .catch(() => {});
}

function scrollToBottom() {
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
}

if (chatMessages) {
    scrollToBottom();
    const existingMessages = chatMessages.querySelectorAll('.message-item');
    if (existingMessages.length > 0) {
        const lastMsg = existingMessages[existingMessages.length - 1];
        const msgId = lastMsg.getAttribute('data-message-id');
        const userId = lastMsg.getAttribute('data-user-id');
        if (msgId) {
            lastMessageId = parseInt(msgId);
            lastMessageUserId = parseInt(userId);
        }
        
        // Initialiser la dernière date
        const lastDaySeparator = chatMessages.querySelector('.day-separator:last-of-type');
        if (lastDaySeparator) {
            const today = new Date();
            lastMessageDate = today.toDateString();
        }
    }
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

function getRoleBadgeClass(role) {
    if (role === 'administrateur') return 'danger';
    if (role === 'responsable') return 'warning';
    return 'info';
}

function formatDate(dateString) {
    const date = new Date(dateString);
    const day = String(date.getDate()).padStart(2, '0');
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const year = date.getFullYear();
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${day}/${month}/${year} ${hours}:${minutes}`;
}

function formatTime(dateString) {
    const date = new Date(dateString);
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${hours}:${minutes}`;
}

function createMessageElement(msg, isFirstInGroup = true) {
    const currentUserId = <?php echo $user_id; ?>;
    const isSent = msg.user_id === currentUserId;
    const initials = msg.prenom.charAt(0).toUpperCase() + msg.nom.charAt(0).toUpperCase();
    
    let fileHtml = '';
    if (msg.fichier_url) {
        const ext = msg.fichier_url.split('.').pop().toLowerCase();
        const imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (imageExts.includes(ext)) {
            fileHtml = `
                <div style="margin-top: 8px;">
                    <a href="${msg.fichier_url}" target="_blank">
                        <img src="${msg.fichier_url}" alt="Image" style="max-width: 250px; max-height: 250px; border-radius: 8px; display: block;">
                    </a>
                </div>`;
        } else {
            fileHtml = `
                <div style="margin-top: 8px;">
                    <a href="${msg.fichier_url}" target="_blank" style="color: #128C7E; text-decoration: none;">
                        <i class="fas fa-file"></i> Fichier joint
                    </a>
                </div>`;
        }
    }
    
    const messageText = msg.message.replace(/\n/g, '<br>');
    const time = formatTime(msg.date_creation);
    
    const authorHtml = !isSent && isFirstInGroup ? `
        <div class="message-header">
            <span class="message-author">${msg.prenom} ${msg.nom}</span>
        </div>` : '';
    
    const checkMark = isSent ? '<i class="fas fa-check-double" style="font-size: 0.7rem; color: #53bdeb;"></i>' : '';
    
    const groupClasses = isFirstInGroup ? 'first-in-group show-avatar' : '';
    
    return `
        <div class="message-item ${isSent ? 'sent' : 'received'} ${groupClasses}" data-message-id="${msg.id}" data-user-id="${msg.user_id}">
            <div class="message-avatar">${initials}</div>
            <div class="message-content">
                <div class="message-wrapper">
                    ${authorHtml}
                    <div class="message-text">
                        ${messageText}
                        ${fileHtml}
                        <div class="message-meta">
                            <span class="message-time">${time}</span>
                            ${checkMark}
                        </div>
                    </div>
                </div>
            </div>
        </div>`;
}

function loadNewMessages() {
    const currentChannel = <?php echo $active_channel_id ?? 'null'; ?>;
    
    if (!currentChannel || isLoadingMessages) return;
    
    isLoadingMessages = true;
    
    const url = `api/chat_get_messages.php?channel_id=${currentChannel}&last_id=${lastMessageId}`;
    
    fetch(url)
        .then(response => {
            if (response.status === 401) {
                window.location.href = '<?php echo BASE_URL; ?>login.php';
                return;
            }
            return response.json();
        })
        .then(data => {
            if (!data) return;
            
            if (data.redirect) {
                window.location.href = data.redirect;
                return;
            }
            
            if (data.success && data.messages && data.messages.length > 0) {
                const emptyMessage = chatMessages.querySelector('.text-center.text-muted');
                if (emptyMessage) {
                    emptyMessage.remove();
                }
                
                data.messages.forEach((msg, index) => {
                    const msgDate = new Date(msg.date_creation);
                    const msgDateStr = msgDate.toDateString();
                    
                    // Ajouter séparateur de jour si nécessaire
                    if (lastMessageDate !== msgDateStr) {
                        const separatorHtml = createDaySeparator(msg.date_creation);
                        chatMessages.insertAdjacentHTML('beforeend', separatorHtml);
                        lastMessageDate = msgDateStr;
                    }
                    
                    // Vérifier si c'est le premier message du groupe
                    const isFirstInGroup = (lastMessageUserId !== msg.user_id);
                    
                    const messageHtml = createMessageElement(msg, isFirstInGroup);
                    chatMessages.insertAdjacentHTML('beforeend', messageHtml);
                    
                    lastMessageId = Math.max(lastMessageId, msg.id);
                    lastMessageUserId = msg.user_id;
                });
                
                scrollToBottom();
                refreshDiscussionsSidebar();
            }
            isLoadingMessages = false;
        })
        .catch(error => {
            console.error('Erreur lors du chargement des messages:', error);
            isLoadingMessages = false;
        });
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
    .then(response => {
        if (response.status === 401) {
            window.location.href = '<?php echo BASE_URL; ?>login.php';
            return;
        }
        return response.json();
    })
    .then(data => {
        if (!data) return;
        
        if (data.redirect) {
            window.location.href = data.redirect;
            return;
        }
        
        if (data.success) {
            messageInput.value = '';
            removeFile();
            loadNewMessages();
            setTimeout(refreshDiscussionsSidebar, 1000);
        } else {
            alert(data.message || 'Erreur lors de l\'envoi du message');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert('Erreur lors de l\'envoi du message');
    });
});

setInterval(loadNewMessages, 1000);
setInterval(refreshDiscussionsSidebar, 3000);

refreshDiscussionsSidebar();
</script>

<?php include 'includes/footer.php'; ?>
