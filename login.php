<?php
require_once 'config/config.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs';
    } else {
        $db = new Database();
        $stmt = $db->query(
            "SELECT * FROM users WHERE email = ? AND statut = 'actif'",
            [$email]
        );
        
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Détruire l'ancienne session et en créer une nouvelle pour éviter le mélange de données
            session_unset();
            session_destroy();
            session_start();
            session_regenerate_id(true);
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['prenom'] = $user['prenom'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['login_time'] = time();
            
            $db->query(
                "UPDATE users SET derniere_connexion = NOW() WHERE id = ?",
                [$user['id']]
            );
            
            try {
                $db->query(
                    "INSERT INTO connexion_historique (user_id, ip_address, user_agent) VALUES (?, ?, ?)",
                    [$user['id'], $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT']]
                );
            } catch (Exception $e) {
                // Ignore si la table n'existe pas
            }
            
            header('Location: ' . BASE_URL . 'index.php');
            exit();
        } else {
            $error = 'Email ou mot de passe incorrect';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#7AC143">
    <meta name="description" content="Medical Distribution - Plateforme de gestion">
    <link rel="manifest" href="<?php echo BASE_URL; ?>manifest.json">
    <link rel="icon" type="image/x-icon" href="<?php echo BASE_URL; ?>favicon.ico">
    <link rel="apple-touch-icon" href="<?php echo BASE_URL; ?>assets/images/icon-192.png">
    <title>Connexion - Medical Distribution</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-box">
        <div class="login-card-body">
            <div class="login-logo text-center">
                <img src="logo.png" alt="Medical Distribution" class="img-fluid">
                <h4 class="mt-3 mb-1">Medical Distribution</h4>
                <p class="text-muted">Gestion de Productivité</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" class="form-control" id="email" name="email" 
                               placeholder="votre.email@medical-distribution.com" required autofocus
                               value="<?php echo htmlspecialchars($email ?? ''); ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Mot de passe</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="••••••••" required>
                    </div>
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="remember">
                    <label class="form-check-label" for="remember">Se souvenir de moi</label>
                </div>

                <button type="submit" class="btn btn-primary w-100 mb-3">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </button>
            </form>

            
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('<?php echo BASE_URL; ?>service-worker.js')
                .then(registration => {
                    console.log('Service Worker enregistré:', registration.scope);
                })
                .catch(error => {
                    console.log('Erreur Service Worker:', error);
                });
        });
    }

    let deferredPrompt;
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        
        const installBanner = document.createElement('div');
        installBanner.id = 'install-banner';
        installBanner.style.cssText = 'position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); background: #7AC143; color: white; padding: 15px 25px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.2); z-index: 9999; display: flex; align-items: center; gap: 15px; max-width: 90%; flex-wrap: wrap; justify-content: center;';
        installBanner.innerHTML = `
            <i class="fas fa-mobile-alt fa-2x"></i>
            <div style="flex: 1; min-width: 200px;">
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
                    console.log('Installation acceptée');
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
</body>
</html>
