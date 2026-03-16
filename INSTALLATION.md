# Guide d'installation - Medical Distribution

## Installation complète

### 1. Prérequis
- XAMPP installé (télécharger depuis https://www.apachefriends.org/)
- Navigateur web (Chrome, Firefox, Edge)

### 2. Installation de XAMPP
1. Installer XAMPP dans `C:\xampp`
2. Lancer XAMPP Control Panel
3. Démarrer Apache et MySQL

### 3. Installation de l'application

#### Étape 1 : Copier les fichiers
Les fichiers sont déjà dans `C:\xampp\htdocs\Medicale`

#### Étape 2 : Créer la base de données
1. Ouvrir phpMyAdmin : http://localhost/phpmyadmin
2. Cliquer sur "Nouveau" dans le menu de gauche
3. Créer une base nommée `medical_productivity`
4. Sélectionner la base créée
5. Cliquer sur l'onglet "Importer"
6. Choisir le fichier `C:\xampp\htdocs\Medicale\database\schema.sql`
7. Cliquer sur "Exécuter"

#### Étape 3 : Vérifier la configuration
Le fichier `config/database.php` est déjà configuré avec :
- Hôte : localhost
- Utilisateur : root
- Mot de passe : (vide)
- Base de données : medical_productivity

### 4. Accéder à l'application

1. Ouvrir votre navigateur
2. Aller à : http://localhost/Medicale/
3. Vous serez redirigé vers la page de connexion

### 5. Connexion

Utilisez un des comptes de test :

**Administrateur**
- Email : admin@medical-distribution.com
- Mot de passe : password123

**Responsable**
- Email : marie.dupont@medical-distribution.com
- Mot de passe : password123

**Employé**
- Email : pierre.martin@medical-distribution.com
- Mot de passe : password123

## Dépannage

### Erreur de connexion à la base de données
- Vérifier que MySQL est démarré dans XAMPP
- Vérifier que la base `medical_productivity` existe
- Vérifier les paramètres dans `config/database.php`

### Page blanche
- Activer l'affichage des erreurs PHP dans XAMPP
- Vérifier les logs Apache dans `C:\xampp\apache\logs\error.log`

### Problème de session
- Vérifier que le dossier `C:\xampp\tmp` existe et est accessible en écriture

## Configuration avancée

### Changer l'URL de base
Modifier dans `config/config.php` :
```php
define('BASE_URL', 'http://localhost/Medicale/');
```

### Activer HTTPS (production)
1. Configurer un certificat SSL dans Apache
2. Modifier BASE_URL pour utiliser https://

### Sauvegardes automatiques
Créer une tâche planifiée pour exporter la base de données :
```bash
mysqldump -u root medical_productivity > backup.sql
```

## Support technique

Pour toute assistance, contactez l'équipe IT de Medical Distribution.
