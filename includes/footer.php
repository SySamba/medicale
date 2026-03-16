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
            const badge = document.getElementById('notification-count');
            const list = document.getElementById('notification-list');
            
            if (count > 0) {
                badge.textContent = count;
                badge.style.display = 'inline';
            } else {
                badge.style.display = 'none';
            }
            
            if (data.notifications && data.notifications.length > 0) {
                list.innerHTML = data.notifications.map(notif => `
                    <a href="${notif.lien || '#'}" class="dropdown-item ${notif.lu ? '' : 'bg-light'}">
                        <i class="fas fa-${notif.type === 'tache' ? 'tasks' : notif.type === 'reunion' ? 'calendar' : notif.type === 'formation' ? 'graduation-cap' : 'info-circle'} mr-2"></i>
                        ${notif.titre}
                        <span class="float-right text-muted text-sm">${notif.date}</span>
                    </a>
                `).join('');
            } else {
                list.innerHTML = '<a href="#" class="dropdown-item text-center text-muted">Aucune notification</a>';
            }
        })
        .catch(error => console.error('Erreur:', error));
}

document.addEventListener('DOMContentLoaded', function() {
    loadNotifications();
    setInterval(loadNotifications, 60000);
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
