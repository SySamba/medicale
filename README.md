# Medical Distribution - Outil de Gestion de la Productivité

Application web de gestion de la productivité pour Medical Distribution, développée avec PHP, MySQL, Bootstrap 5 et AdminLTE.

## Fonctionnalités

### Gestion des tâches
- Vue Kanban, liste et calendrier
- Priorités (haute, moyenne, faible)
- Suivi de progression
- Assignation aux collaborateurs
- Notifications automatiques

### Gestion des réunions
- Planification et organisation
- Gestion des participants
- Ordre du jour et comptes rendus
- Suivi de présence

### Gestion des formations
- Catalogue de formations
- Inscription/désinscription
- Suivi des participants
- Catégories : vente, management, logistique, numérique

### Suivi de la performance
- Tableaux de bord avec KPIs
- Graphiques Chart.js
- Statistiques par collaborateur
- Taux de complétion et respect des délais

### Gestion des utilisateurs
- 3 rôles : Administrateur, Responsable, Employé
- Gestion des permissions
- Historique des connexions
- Profils utilisateurs

## Installation

### Prérequis
- XAMPP (Apache + MySQL + PHP 7.4+)
- Navigateur web moderne

### Étapes d'installation

1. **Copier les fichiers**
   - Placer le dossier `Medicale` dans `c:\xampp\htdocs\`

2. **Créer la base de données**
   - Démarrer XAMPP (Apache + MySQL)
   - Ouvrir phpMyAdmin : http://localhost/phpmyadmin
   - Importer le fichier `database/schema.sql`

3. **Accéder à l'application**
   - URL : http://localhost/Medicale/
   - Redirection automatique vers la page de connexion

## Comptes de test

| Email | Mot de passe | Rôle |
|-------|--------------|------|
| admin@medical-distribution.com | password123 | Administrateur |
| marie.dupont@medical-distribution.com | password123 | Responsable |
| pierre.martin@medical-distribution.com | password123 | Employé |

## Technologies utilisées

- **Backend** : PHP 7.4+
- **Base de données** : MySQL
- **Frontend** : HTML5, CSS3, JavaScript
- **Frameworks CSS** : Bootstrap 5, AdminLTE 3
- **Graphiques** : Chart.js
- **Icônes** : Font Awesome 6

## Structure du projet

```
Medicale/
├── api/                    # API endpoints
├── assets/                 # Ressources statiques
│   └── css/               # Fichiers CSS
├── config/                # Configuration
│   ├── config.php         # Configuration générale
│   └── database.php       # Connexion base de données
├── database/              # Scripts SQL
│   └── schema.sql         # Schéma de la base
├── includes/              # Fichiers réutilisables
│   ├── header.php         # En-tête
│   ├── footer.php         # Pied de page
│   └── task_card.php      # Carte de tâche
├── index.php              # Tableau de bord
├── login.php              # Connexion
├── taches.php             # Gestion des tâches
├── reunions.php           # Gestion des réunions
├── formations.php         # Gestion des formations
├── performance.php        # Suivi de performance
├── utilisateurs.php       # Gestion des utilisateurs
└── profile.php            # Profil utilisateur
```

## Support

Pour toute question ou problème, contactez l'équipe IT de Medical Distribution.

## Version

1.0.0 - Mars 2026
