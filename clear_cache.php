<?php
require_once 'config/config.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nettoyage du cache - Medical Distribution</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; padding: 50px; }
        .card { max-width: 600px; margin: 0 auto; }
        .status { padding: 10px; margin: 5px 0; border-radius: 5px; }
        .status.success { background: #d4edda; color: #155724; }
        .status.info { background: #cce5ff; color: #004085; }
        .status.error { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h4><i class="fas fa-broom"></i> Nettoyage du cache</h4>
        </div>
        <div class="card-body">
            <p>Ce script va supprimer tous les caches du navigateur pour résoudre le problème d'affichage des utilisateurs.</p>
            
            <div id="status-container">
                <div class="status info"><i class="fas fa-spinner fa-spin"></i> Nettoyage en cours...</div>
            </div>
            
            <div id="result" style="display: none;" class="mt-4">
                <a href="logout.php" class="btn btn-warning"><i class="fas fa-sign-out-alt"></i> Se déconnecter</a>
                <a href="login.php" class="btn btn-success"><i class="fas fa-sign-in-alt"></i> Se reconnecter</a>
            </div>
        </div>
    </div>

    <script>
    const statusContainer = document.getElementById('status-container');
    const resultDiv = document.getElementById('result');
    
    function addStatus(message, type) {
        const div = document.createElement('div');
        div.className = 'status ' + type;
        div.innerHTML = message;
        statusContainer.appendChild(div);
    }
    
    async function clearAllCaches() {
        try {
            // 1. Supprimer tous les caches
            if ('caches' in window) {
                const cacheNames = await caches.keys();
                for (const name of cacheNames) {
                    await caches.delete(name);
                    addStatus('<i class="fas fa-check"></i> Cache supprimé: ' + name, 'success');
                }
                if (cacheNames.length === 0) {
                    addStatus('<i class="fas fa-info-circle"></i> Aucun cache à supprimer', 'info');
                }
            }
            
            // 2. Désinscrire tous les Service Workers
            if ('serviceWorker' in navigator) {
                const registrations = await navigator.serviceWorker.getRegistrations();
                for (const registration of registrations) {
                    await registration.unregister();
                    addStatus('<i class="fas fa-check"></i> Service Worker désinscrit: ' + registration.scope, 'success');
                }
                if (registrations.length === 0) {
                    addStatus('<i class="fas fa-info-circle"></i> Aucun Service Worker à désinscrire', 'info');
                }
            }
            
            // 3. Supprimer le localStorage et sessionStorage
            localStorage.clear();
            sessionStorage.clear();
            addStatus('<i class="fas fa-check"></i> localStorage et sessionStorage vidés', 'success');
            
            addStatus('<i class="fas fa-check-circle"></i> <strong>Nettoyage terminé avec succès!</strong>', 'success');
            resultDiv.style.display = 'block';
            
        } catch (error) {
            addStatus('<i class="fas fa-times"></i> Erreur: ' + error.message, 'error');
        }
    }
    
    // Lancer le nettoyage
    clearAllCaches();
    </script>
</body>
</html>
