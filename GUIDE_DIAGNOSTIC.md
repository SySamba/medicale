# Guide de Diagnostic - Problème de Permissions

## Problème Rencontré

1. **Tous les utilisateurs voient les mêmes fonctionnalités** malgré les corrections
2. **Le nom affiché est toujours "Mr Diop"** au lieu de l'utilisateur connecté

## Causes Possibles

### 1. Problème de Session PHP
- La session n'est pas correctement mise à jour après connexion
- Le cache de session PHP conserve les anciennes données
- Les cookies de session ne sont pas rafraîchis

### 2. Problème de Base de Données
- Les rôles ne sont pas correctement définis dans la table `users`
- Tous les utilisateurs ont le même rôle
- Le champ `role` contient des valeurs incorrectes

### 3. Problème de Cache Navigateur
- Le navigateur cache les anciennes pages
- Les cookies ne sont pas mis à jour

## Solution - Étapes à Suivre

### Étape 1 : Diagnostic de la Session

1. **Ouvrez dans votre navigateur :**
   ```
   http://localhost/Medicale/debug_session.php
   ```

2. **Vérifiez les informations affichées :**
   - ✅ Votre nom et prénom doivent correspondre à votre compte
   - ✅ Votre rôle doit être correct (administrateur, responsable, ou employe)
   - ✅ Les permissions doivent correspondre à votre rôle

3. **Si le nom affiché est "Mr Diop" :**
   - C'est un problème de session
   - Passez à l'Étape 2

### Étape 2 : Vérification et Correction des Rôles

1. **Ouvrez dans votre navigateur :**
   ```
   http://localhost/Medicale/fix_roles.php
   ```

2. **Vérifiez la table des utilisateurs :**
   - Chaque utilisateur doit avoir un rôle : `administrateur`, `responsable`, ou `employe`
   - Les rôles doivent être écrits EXACTEMENT comme ci-dessus (en minuscules, sans accents)

3. **Si les rôles sont incorrects :**
   - Utilisez le formulaire pour corriger les rôles
   - Cliquez sur "Appliquer les corrections"

### Étape 3 : Nettoyage de la Session

**IMPORTANT : Après avoir corrigé les rôles, vous DEVEZ :**

1. **Se déconnecter complètement :**
   ```
   http://localhost/Medicale/logout.php
   ```

2. **Vider le cache du navigateur :**
   - Chrome/Edge : `Ctrl + Shift + Delete` → Cocher "Cookies" et "Cache" → Supprimer
   - Firefox : `Ctrl + Shift + Delete` → Cocher "Cookies" et "Cache" → Supprimer

3. **Fermer COMPLÈTEMENT le navigateur**

4. **Rouvrir le navigateur et se reconnecter**

### Étape 4 : Vérification Finale

1. **Reconnectez-vous avec votre compte**

2. **Vérifiez que :**
   - ✅ Votre nom s'affiche correctement en haut à droite
   - ✅ Le menu affiche uniquement les options de votre rôle
   - ✅ La page d'accueil affiche les bonnes statistiques

3. **Testez avec différents comptes :**
   - Connectez-vous avec un compte employé → Menu limité
   - Connectez-vous avec un compte responsable → Plus d'options
   - Connectez-vous avec un compte admin → Toutes les options

## Vérification des Rôles Corrects

### Administrateur
**Doit voir dans le menu :**
- Tableau de bord
- Tâches (toutes)
- Réunions
- Formations
- Discussions
- Absences & Retards
- Performance
- **Utilisateurs** ← EXCLUSIF ADMIN

### Responsable
**Doit voir dans le menu :**
- Tableau de bord
- Tâches (toutes)
- Réunions
- Formations
- Discussions
- Absences & Retards
- Performance

### Employé
**Doit voir dans le menu :**
- Tableau de bord
- Tâches (ses tâches uniquement)
- Formations
- Discussions

## Si le Problème Persiste

### Solution 1 : Vérifier la Base de Données Manuellement

1. **Ouvrez phpMyAdmin :**
   ```
   http://localhost/phpmyadmin
   ```

2. **Sélectionnez votre base de données**

3. **Ouvrez la table `users`**

4. **Vérifiez la colonne `role` :**
   - Les valeurs doivent être : `administrateur`, `responsable`, ou `employe`
   - Pas d'espaces, pas de majuscules, pas d'accents

5. **Si nécessaire, modifiez manuellement :**
   ```sql
   UPDATE users SET role = 'administrateur' WHERE email = 'admin@example.com';
   UPDATE users SET role = 'responsable' WHERE email = 'responsable@example.com';
   UPDATE users SET role = 'employe' WHERE email = 'employe@example.com';
   ```

### Solution 2 : Nettoyer Complètement les Sessions PHP

1. **Supprimez les fichiers de session PHP :**
   - Windows : `C:\xampp\tmp\`
   - Supprimez tous les fichiers `sess_*`

2. **Redémarrez Apache dans XAMPP**

3. **Reconnectez-vous**

### Solution 3 : Vérifier les Permissions de Fichiers

1. **Vérifiez que le fichier `config/config.php` est bien modifié**

2. **Vérifiez qu'il n'y a pas d'erreurs PHP :**
   - Ouvrez `http://localhost/Medicale/index.php`
   - Faites `F12` → Onglet "Console"
   - Vérifiez qu'il n'y a pas d'erreurs

## Scripts de Diagnostic Créés

1. **`debug_session.php`** - Affiche les informations de session et teste les permissions
2. **`fix_roles.php`** - Permet de corriger les rôles dans la base de données

## Contact Support

Si après toutes ces étapes le problème persiste :

1. Prenez une capture d'écran de `debug_session.php`
2. Prenez une capture d'écran de la table `users` dans phpMyAdmin
3. Notez le message d'erreur exact
4. Contactez le support technique

---

**RAPPEL IMPORTANT :**
Après TOUTE modification des rôles, vous DEVEZ vous déconnecter et vider le cache du navigateur avant de vous reconnecter.
