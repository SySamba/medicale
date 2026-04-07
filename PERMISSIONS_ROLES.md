# Système de Permissions par Rôle

## Vue d'ensemble

Le système dispose de 3 rôles avec des permissions distinctes :

### 1. **Administrateur** 
Accès complet à toutes les fonctionnalités du système.

**Permissions :**
- ✅ Gestion des utilisateurs (création, modification, suppression)
- ✅ Voir toutes les tâches de tous les utilisateurs
- ✅ Créer des tâches et les assigner à n'importe qui
- ✅ Modifier toutes les tâches
- ✅ Supprimer des tâches
- ✅ Voir toutes les réunions
- ✅ Créer, modifier et supprimer des réunions
- ✅ Voir toutes les absences et retards
- ✅ Gérer les absences
- ✅ Voir les rapports et statistiques
- ✅ Voir les performances
- ✅ Gérer les formations
- ✅ Voir toutes les discussions

**Menu visible :**
- Tableau de bord
- Tâches (toutes)
- Réunions
- Formations
- Discussions
- Absences & Retards
- Performance
- **Utilisateurs** (exclusif admin)

---

### 2. **Responsable**
Gestion d'équipe avec accès aux fonctionnalités de supervision.

**Permissions :**
- ✅ Voir toutes les tâches de tous les utilisateurs
- ✅ Créer des tâches et les assigner à n'importe qui
- ✅ Modifier toutes les tâches
- ✅ Voir toutes les réunions
- ✅ Créer et modifier des réunions
- ✅ Voir toutes les absences et retards
- ✅ Gérer les absences
- ✅ Voir les rapports et statistiques
- ✅ Voir les performances
- ✅ Voir toutes les discussions
- ❌ Pas de gestion des utilisateurs
- ❌ Pas de suppression de tâches
- ❌ Pas de suppression de réunions

**Menu visible :**
- Tableau de bord
- Tâches (toutes)
- Réunions
- Formations
- Discussions
- Absences & Retards
- Performance

---

### 3. **Employé**
Accès limité aux fonctionnalités personnelles.

**Permissions :**
- ✅ Voir uniquement SES propres tâches
- ✅ Modifier uniquement SES propres tâches
- ✅ Mettre à jour le statut de ses tâches
- ✅ Voir les formations
- ✅ Voir et créer des discussions
- ❌ Pas de création de tâches pour d'autres
- ❌ Pas d'accès aux réunions
- ❌ Pas d'accès aux absences
- ❌ Pas d'accès aux performances
- ❌ Pas d'accès aux rapports
- ❌ Pas de gestion des utilisateurs

**Menu visible :**
- Tableau de bord (ses propres statistiques)
- Tâches (uniquement les siennes)
- Formations
- Discussions

---

## Détails des Permissions par Fonctionnalité

### Tâches

| Action | Administrateur | Responsable | Employé |
|--------|---------------|-------------|---------|
| Voir toutes les tâches | ✅ | ✅ | ❌ |
| Voir ses propres tâches | ✅ | ✅ | ✅ |
| Créer une tâche | ✅ | ✅ | ❌ |
| Modifier toutes les tâches | ✅ | ✅ | ❌ |
| Modifier ses propres tâches | ✅ | ✅ | ✅ |
| Supprimer une tâche | ✅ | ❌ | ❌ |
| Changer le statut (drag & drop) | ✅ | ✅ | ✅ (ses tâches) |
| Ajouter des images | ✅ | ✅ | ✅ (ses tâches) |
| Filtrer par utilisateur | ✅ | ✅ | ❌ |

### Réunions

| Action | Administrateur | Responsable | Employé |
|--------|---------------|-------------|---------|
| Voir les réunions | ✅ | ✅ | ❌ |
| Créer une réunion | ✅ | ✅ | ❌ |
| Modifier une réunion | ✅ | ✅ | ❌ |
| Supprimer une réunion | ✅ | ❌ | ❌ |

### Absences & Retards

| Action | Administrateur | Responsable | Employé |
|--------|---------------|-------------|---------|
| Voir toutes les absences | ✅ | ✅ | ❌ |
| Gérer les absences | ✅ | ✅ | ❌ |

### Performances & Rapports

| Action | Administrateur | Responsable | Employé |
|--------|---------------|-------------|---------|
| Voir les performances | ✅ | ✅ | ❌ |
| Voir les rapports | ✅ | ✅ | ❌ |

### Utilisateurs

| Action | Administrateur | Responsable | Employé |
|--------|---------------|-------------|---------|
| Voir la liste des utilisateurs | ✅ | ❌ | ❌ |
| Créer un utilisateur | ✅ | ❌ | ❌ |
| Modifier un utilisateur | ✅ | ❌ | ❌ |
| Désactiver un utilisateur | ✅ | ❌ | ❌ |

### Formations

| Action | Administrateur | Responsable | Employé |
|--------|---------------|-------------|---------|
| Voir les formations | ✅ | ✅ | ✅ |
| Gérer les formations | ✅ | ❌ | ❌ |

### Discussions

| Action | Administrateur | Responsable | Employé |
|--------|---------------|-------------|---------|
| Voir toutes les discussions | ✅ | ✅ | ✅ |
| Créer une discussion | ✅ | ✅ | ✅ |

---

## Configuration Technique

Les permissions sont définies dans `config/config.php` dans la fonction `hasPermission()`.

### Liste des permissions disponibles :

**Administrateur :**
- `all` (accès complet)
- `manage_users`
- `view_all_tasks`
- `create_tasks`
- `edit_all_tasks`
- `delete_tasks`
- `view_all_meetings`
- `create_meetings`
- `edit_meetings`
- `delete_meetings`
- `view_all_absences`
- `manage_absences`
- `view_reports`
- `view_performance`
- `manage_formations`
- `view_all_discussions`

**Responsable :**
- `view_all_tasks`
- `create_tasks`
- `edit_all_tasks`
- `view_all_meetings`
- `create_meetings`
- `edit_meetings`
- `view_all_absences`
- `manage_absences`
- `view_reports`
- `view_performance`
- `view_all_discussions`

**Employé :**
- `view_own_tasks`
- `update_own_tasks`
- `view_formations`
- `view_discussions`
- `create_discussions`

---

## Utilisation dans le Code

### Vérifier une permission :
```php
if (hasPermission('create_tasks')) {
    // L'utilisateur peut créer des tâches
}
```

### Vérifier un rôle spécifique :
```php
if (hasRole('administrateur')) {
    // L'utilisateur est administrateur
}
```

### Exemple dans le menu :
```php
<?php if (hasPermission('manage_users')): ?>
<li class="nav-item">
    <a href="utilisateurs.php">Utilisateurs</a>
</li>
<?php endif; ?>
```

### Exemple dans les actions :
```php
// Seuls les admins et responsables peuvent créer des tâches
if (hasPermission('create_tasks')) {
    // Afficher le bouton "Nouvelle tâche"
}

// Les employés peuvent modifier uniquement leurs propres tâches
if (hasPermission('edit_all_tasks') || ($role === 'employe' && $tache['assigne_a'] == $user_id)) {
    // Afficher le bouton "Modifier"
}
```

---

## Sécurité

- ✅ Toutes les pages vérifient les permissions au chargement
- ✅ Les actions (création, modification, suppression) vérifient les permissions côté serveur
- ✅ Le menu s'adapte automatiquement selon le rôle
- ✅ Les boutons d'action sont masqués si l'utilisateur n'a pas la permission
- ✅ Les employés ne voient que leurs propres données
