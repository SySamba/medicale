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
            const list = document.getElementById('notification-list');
            
            if (badge) {
                if (count > 0) {
                    badge.textContent = count;
                    badge.style.display = 'inline';
                } else {
                    badge.textContent = '0';
                    badge.style.display = 'inline';
                }
            }
            
            if (list) {
                if (data.notifications && data.notifications.length > 0) {
                    list.innerHTML = data.notifications.slice(0, 5).map(notif => `
                        <a href="${notif.lien || '#'}" class="dropdown-item ${notif.lu ? '' : 'bg-light'}">
                            <i class="fas fa-${notif.type === 'tache' ? 'tasks' : notif.type === 'reunion' ? 'calendar' : notif.type === 'formation' ? 'graduation-cap' : notif.type === 'systeme' ? 'bell' : 'info-circle'} mr-2"></i>
                            <div class="text-truncate" style="max-width: 250px;">${notif.titre}</div>
                            <small class="text-muted d-block">${notif.message || ''}</small>
                            <span class="text-muted text-sm">${notif.date}</span>
                        </a>
                    `).join('') + '<div class="dropdown-divider"></div><a href="<?php echo BASE_URL; ?>notifications.php" class="dropdown-item dropdown-footer">Voir toutes les notifications</a>';
                } else {
                    list.innerHTML = '<a href="#" class="dropdown-item text-center text-muted">Aucune notification</a>';
                }
            }
        })
        .catch(error => console.error('Erreur:', error));
}

document.addEventListener('DOMContentLoaded', function() {
    loadNotifications();
    setInterval(loadNotifications, 60000);
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('<?php echo BASE_URL; ?>service-worker.js')
            .then(registration => {
                console.log('Service Worker enregistré avec succès:', registration.scope);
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
