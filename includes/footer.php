    </div>

    <?php if (isLoggedIn()): ?>
    <footer class="main-footer">
        <strong>Copyright &copy; <?php echo date('Y'); ?> <a href="#">Medical Distribution</a>.</strong>
        Tous droits réservés.
        <div class="float-right d-none d-sm-inline-block">
            <b>Version</b> 1.0.0
        </div>
    </footer>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.3.0/dist/chart.umd.min.js"></script>

<?php if (isLoggedIn()): ?>
<script>
function loadNotifications() {
    fetch('<?php echo BASE_URL; ?>api/notifications.php')
        .then(response => response.json())
        .then(data => {
            const count = data.unread_count || 0;
            const badge = document.getElementById('notif-count');
            const badgeHeader = document.getElementById('notif-count-header');
            const list = document.getElementById('notification-list');
            
            if (badge) {
                badge.textContent = count;
                badge.style.display = count > 0 ? 'inline' : 'none';
            }
            
            if (badgeHeader) {
                badgeHeader.textContent = count + ' non lue(s)';
            }
            
            if (list) {
                if (data.notifications && data.notifications.length > 0) {
                    list.innerHTML = data.notifications.slice(0, 8).map(notif => {
                        const iconClass = notif.type === 'tache' ? 'tasks' : 
                                         notif.type === 'reunion' ? 'calendar' : 
                                         notif.type === 'formation' ? 'graduation-cap' : 'bell';
                        const iconColor = notif.type === 'tache' ? 'primary' : 
                                         notif.type === 'reunion' ? 'info' : 
                                         notif.type === 'formation' ? 'success' : 'warning';
                        const bgClass = notif.lu ? '' : 'style="background-color: #e8f4fd;"';
                        const shortMessage = notif.message && notif.message.length > 50 ? notif.message.substring(0, 50) + '...' : (notif.message || '');
                        
                        return `
                            <div class="notification-item d-block px-3 py-2 border-bottom" ${bgClass} style="cursor: pointer;" onclick="showNotificationDetail(${notif.id}, '${escapeHtml(notif.titre)}', '${escapeHtml(notif.message || '')}', '${notif.lien || ''}', '${iconClass}', '${iconColor}', '${notif.date}')">
                                <div class="d-flex">
                                    <div class="mr-2">
                                        <span class="icon-circle bg-${iconColor} text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
                                            <i class="fas fa-${iconClass}"></i>
                                        </span>
                                    </div>
                                    <div style="flex: 1; min-width: 0;">
                                        <div class="font-weight-bold text-dark" style="font-size: 13px;">${notif.titre}</div>
                                        <div class="text-muted" style="font-size: 12px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${shortMessage}</div>
                                        <small class="text-muted"><i class="far fa-clock mr-1"></i>${notif.date}</small>
                                    </div>
                                    ${!notif.lu ? '<span class="badge badge-primary ml-1" style="font-size: 9px;">Nouveau</span>' : ''}
                                </div>
                            </div>
                        `;
                    }).join('');
                } else {
                    list.innerHTML = '<div class="text-center py-4 text-muted"><i class="far fa-bell-slash"></i> Aucune notification</div>';
                }
            }
        })
        .catch(error => console.error('Erreur:', error));
}

// Fonction pour charger le nombre de messages non lus
function loadUnreadMessages() {
    fetch('<?php echo BASE_URL; ?>api/get_unread_messages.php')
        .then(response => response.json())
        .then(data => {
            const count = data.unread_count || 0;
            const sidebarBadge = document.getElementById('sidebar-msg-count');
            
            if (sidebarBadge) {
                if (count > 0) {
                    sidebarBadge.textContent = count;
                    sidebarBadge.style.display = 'inline';
                } else {
                    sidebarBadge.style.display = 'none';
                }
            }
        })
        .catch(error => console.log('Erreur messages:', error));
}

// Fonction pour échapper le HTML
function escapeHtml(text) {
    if (!text) return '';
    return text.replace(/'/g, "\\'").replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

// Fonction pour afficher le détail d'une notification dans un modal
function showNotificationDetail(notifId, titre, message, lien, iconClass, iconColor, date) {
    // Marquer comme lue
    markNotificationRead(notifId);
    
    // Créer le modal s'il n'existe pas
    let modal = document.getElementById('notificationDetailModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'notificationDetailModal';
        modal.className = 'modal fade';
        modal.innerHTML = `
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header" id="notif-modal-header">
                        <h5 class="modal-title" id="notif-modal-title"></h5>
                        <button type="button" class="close text-white" data-bs-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="text-center mb-3">
                            <span class="icon-circle d-inline-flex align-items-center justify-content-center" id="notif-modal-icon" style="width: 60px; height: 60px; border-radius: 50%;">
                                <i class="fas fa-bell fa-2x"></i>
                            </span>
                        </div>
                        <div class="alert alert-light border" id="notif-modal-message" style="font-size: 15px; line-height: 1.6;"></div>
                        <div class="text-muted text-center" id="notif-modal-date"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                        <a href="#" class="btn btn-primary" id="notif-modal-link" style="display: none;">
                            <i class="fas fa-external-link-alt mr-1"></i> Voir les détails
                        </a>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    }
    
    // Remplir le modal
    document.getElementById('notif-modal-header').className = 'modal-header bg-' + iconColor + ' text-white';
    document.getElementById('notif-modal-title').innerHTML = '<i class="fas fa-' + iconClass + ' mr-2"></i>' + titre;
    document.getElementById('notif-modal-icon').className = 'icon-circle bg-' + iconColor + ' text-white d-inline-flex align-items-center justify-content-center';
    document.getElementById('notif-modal-icon').style.cssText = 'width: 60px; height: 60px; border-radius: 50%;';
    document.getElementById('notif-modal-icon').innerHTML = '<i class="fas fa-' + iconClass + ' fa-2x"></i>';
    document.getElementById('notif-modal-message').innerHTML = message || 'Aucun détail supplémentaire.';
    document.getElementById('notif-modal-date').innerHTML = '<i class="far fa-clock mr-1"></i> ' + date;
    
    const linkBtn = document.getElementById('notif-modal-link');
    if (lien && lien !== '#' && lien !== '') {
        linkBtn.href = lien;
        linkBtn.style.display = 'inline-block';
    } else {
        linkBtn.style.display = 'none';
    }
    
    // Afficher le modal
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
    
    // Recharger les notifications
    setTimeout(loadNotifications, 500);
}

// Fonction pour marquer une notification comme lue
function markNotificationRead(notifId) {
    const formData = new FormData();
    formData.append('mark_read', '1');
    formData.append('notification_id', notifId);
    
    fetch('<?php echo BASE_URL; ?>api/notifications.php', {
        method: 'POST',
        body: formData
    }).catch(err => console.log('Erreur marquage notification:', err));
}

// Fonction pour marquer toutes les notifications comme lues
function markAllNotificationsRead(event) {
    event.preventDefault();
    event.stopPropagation();
    
    const formData = new FormData();
    formData.append('mark_all_read', '1');
    
    fetch('<?php echo BASE_URL; ?>api/notifications.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadNotifications();
        }
    })
    .catch(err => console.log('Erreur marquage notifications:', err));
}

document.addEventListener('DOMContentLoaded', function() {
    loadNotifications();
    loadUnreadMessages();
    setInterval(loadNotifications, 30000); // Vérifier les notifications toutes les 30 secondes
    setInterval(loadUnreadMessages, 5000); // Vérifier les messages toutes les 5 secondes
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        // Forcer la mise à jour du Service Worker et supprimer les anciens caches
        navigator.serviceWorker.getRegistrations().then(registrations => {
            registrations.forEach(registration => {
                registration.update();
            });
        });
        
        // Supprimer tous les caches existants pour éviter les problèmes de session
        if ('caches' in window) {
            caches.keys().then(names => {
                names.forEach(name => {
                    if (name.includes('medical-distribution-v1')) {
                        caches.delete(name);
                        console.log('Ancien cache supprimé:', name);
                    }
                });
            });
        }
        
        navigator.serviceWorker.register('<?php echo BASE_URL; ?>service-worker.js')
            .then(registration => {
                console.log('Service Worker enregistré avec succès:', registration.scope);
                // Forcer la mise à jour immédiate
                registration.update();
            })
            .catch(error => {
                console.log('Échec de l\'enregistrement du Service Worker:', error);
            });
    });
}

let deferredPrompt;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    
    const installBanner = document.createElement('div');
    installBanner.id = 'install-banner';
    installBanner.style.cssText = 'position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); background: #7AC143; color: white; padding: 15px 25px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.2); z-index: 9999; display: flex; align-items: center; gap: 15px;';
    installBanner.innerHTML = `
        <i class="fas fa-mobile-alt fa-2x"></i>
        <div>
            <strong>Installer l'application</strong><br>
            <small>Accédez rapidement à Medical Distribution</small>
        </div>
        <button id="install-btn" style="background: white; color: #7AC143; border: none; padding: 8px 16px; border-radius: 5px; cursor: pointer; font-weight: bold;">Installer</button>
        <button id="dismiss-btn" style="background: transparent; color: white; border: 1px solid white; padding: 8px 16px; border-radius: 5px; cursor: pointer;">Plus tard</button>
    `;
    document.body.appendChild(installBanner);
    
    document.getElementById('install-btn').addEventListener('click', () => {
        installBanner.style.display = 'none';
        deferredPrompt.prompt();
        deferredPrompt.userChoice.then((choiceResult) => {
            if (choiceResult.outcome === 'accepted') {
                console.log('L\'utilisateur a accepté l\'installation');
            }
            deferredPrompt = null;
        });
    });
    
    document.getElementById('dismiss-btn').addEventListener('click', () => {
        installBanner.style.display = 'none';
    });
});

window.addEventListener('appinstalled', () => {
    console.log('Application installée avec succès');
    const banner = document.getElementById('install-banner');
    if (banner) banner.remove();
});
</script>
<?php endif; ?>

<?php if (isset($extra_js)): ?>
    <?php foreach ($extra_js as $js): ?>
        <script src="<?php echo $js; ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>

</body>
</html>
