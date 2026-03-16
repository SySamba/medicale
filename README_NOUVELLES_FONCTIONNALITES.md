# Nouvelles Fonctionnalités - Medical Distribution

## Installation

### Étape 1: Installer les tables de base de données

Visitez: `http://localhost/Medicale/install_new_features.php`

Ou exécutez manuellement le fichier SQL:
```sql
mysql -u root medical_productivity < database/add_chat_absences.sql
```

### Étape 2: Créer le dossier uploads

Le dossier `uploads/chat/` sera créé automatiquement lors du premier envoi de fichier.
Assurez-vous que le serveur web a les permissions d'écriture sur le dossier `uploads/`.

### Étape 3: Vérifier l'installation

Les nouvelles fonctionnalités apparaîtront dans le menu de navigation:
- **Discussions** - Système de chat type Slack avec messagerie directe et envoi de fichiers
- **Absences & Retards** - Gestion des présences (administrateurs uniquement)

---

## 1. Système de Discussions (type Slack)

### Fonctionnalités

✅ **Canaux de discussion**
- Canaux publics (visibles par tous)
- Canaux privés (sur invitation)
- **Messages directs (DM) entre utilisateurs** - Conversations privées 1-à-1

✅ **Messagerie en temps réel**
- Envoi et réception de messages
- **Envoi de fichiers et images** (JPG, PNG, GIF, PDF, DOC, XLS, TXT - max 10 Mo)
- Aperçu automatique des images dans le chat
- Vérification automatique des nouveaux messages (toutes les 5 secondes)
- Indicateurs de messages non lus
- **Notifications** pour les nouveaux messages

✅ **Gestion des membres**
- Ajout/retrait de membres
- Rôles: Admin et Membre
- Liste des membres par canal

### Utilisation

1. **Accéder aux discussions**: Cliquez sur "Discussions" dans le menu
2. **Créer un canal**: Bouton "Nouveau canal" (public ou privé)
3. **Message direct**: Bouton "Message direct" pour démarrer une conversation privée avec un utilisateur
4. **Envoyer un message**: Tapez dans la zone de saisie
5. **Joindre un fichier**: Cliquez sur l'icône 📎 pour joindre une image ou un document
6. **Changer de canal**: Cliquez sur un canal dans la barre latérale
7. **Messages directs**: Apparaissent en haut de la liste avec l'icône 👤

### Canaux par défaut

- **Général** - Canal pour toute l'équipe
- **Annonces** - Annonces importantes
- **Commercial** - Équipe commerciale
- **Logistique** - Équipe logistique
- **Support** - Questions et support

---

## 2. Gestion des Absences et Retards

**⚠️ IMPORTANT: Cette fonctionnalité est réservée aux administrateurs uniquement.**

### Fonctionnalités

✅ **Enregistrement des absences**
- Types: Congé, Maladie, Formation, Autre
- Dates de début et fin
- Motif détaillé
- Enregistrement direct par l'administrateur (statut approuvé automatiquement)
- **Notifications automatiques** envoyées à l'employé concerné

✅ **Enregistrement des retards**
- Date et heure d'arrivée
- Durée du retard en minutes
- Motif (optionnel)
- Statut justifié/non justifié
- **Notifications automatiques** envoyées à l'employé concerné

✅ **Statistiques**
- Demandes en attente
- Absences du mois en cours
- Retards du mois en cours
- Filtres par utilisateur, statut, type

### Utilisation (Administrateurs uniquement)

**Accès**: Seuls les utilisateurs avec le rôle "administrateur" peuvent accéder à cette page.

1. **Enregistrer une absence**:
   - Cliquez sur "Nouvelle demande d'absence"
   - Sélectionnez l'employé concerné
   - Remplissez le formulaire (type, dates, motif)
   - L'absence est enregistrée et approuvée automatiquement
   - L'employé reçoit une notification

2. **Enregistrer un retard**:
   - Cliquez sur "Enregistrer un retard"
   - Sélectionnez l'employé
   - Indiquez la date, heure d'arrivée et durée
   - Ajoutez un motif (optionnel)
   - Marquez comme justifié si nécessaire
   - L'employé reçoit une notification

3. **Consulter et filtrer**:
   - Onglet "Absences" pour voir toutes les absences
   - Onglet "Retards" pour voir tous les retards
   - Filtres disponibles: utilisateur, statut, type
   - Cliquez sur 👁️ pour voir les détails

4. **Notifications**:
   - Les employés reçoivent automatiquement une notification lorsqu'une absence ou un retard est enregistré
   - Les notifications apparaissent dans la cloche 🔔 en haut à droite

---

## Corrections apportées

### Fix du système de suppression d'utilisateurs

**Problème**: La suppression d'utilisateurs ne fonctionnait pas à cause d'un conflit entre Bootstrap 4 et Bootstrap 5.

**Solution**: 
- Mise à jour des modaux avec la syntaxe Bootstrap 5
- Remplacement de `data-dismiss` par `data-bs-dismiss`
- Remplacement de `.close` par `.btn-close`

Les utilisateurs peuvent maintenant être désactivés correctement (statut "inactif").

---

## Structure de la base de données

### Tables de discussion

- `chat_channels` - Canaux de discussion
- `chat_channel_members` - Membres des canaux
- `chat_messages` - Messages
- `chat_reactions` - Réactions aux messages (préparé pour future utilisation)

### Tables d'absences/retards

- `absences` - Demandes d'absence
- `retards` - Enregistrement des retards
- `presences` - Présences quotidiennes (préparé pour future utilisation)

---

## API Endpoints

### Chat
- `api/chat_send_message.php` - Envoyer un message (avec support fichiers)
- `api/chat_create_channel.php` - Créer un canal
- `api/chat_create_dm.php` - Créer une conversation directe (DM)
- `api/chat_check_new_messages.php` - Vérifier les nouveaux messages

### Absences (intégré dans absences.php - Admin uniquement)
- Action: `create_absence` - Enregistrer une absence
- Action: `approve_absence` - Approuver/refuser (pour système futur)
- Action: `create_retard` - Enregistrer un retard

## Fichiers uploadés

Les fichiers envoyés via le chat sont stockés dans:
- `uploads/chat/` - Fichiers et images du chat
- Taille maximale: 10 Mo par fichier
- Types autorisés: JPG, JPEG, PNG, GIF, WEBP, PDF, DOC, DOCX, XLS, XLSX, TXT
- Les images sont affichées directement dans le chat
- Les autres fichiers sont téléchargeables via un bouton

---

## Permissions

### Discussions
- **Tous les utilisateurs**: 
  - Accès aux canaux publics
  - Création de canaux publics et privés
  - Envoi de messages directs (DM)
  - Envoi de fichiers et images
  - Réception de notifications pour nouveaux messages

### Absences & Retards
- **Administrateurs uniquement**: 
  - Enregistrement des absences pour tous les employés
  - Enregistrement des retards pour tous les employés
  - Consultation de toutes les absences et retards
  - Filtrage et statistiques globales
- **Employés**: 
  - Reçoivent des notifications lorsqu'une absence ou un retard est enregistré
  - Peuvent consulter leurs notifications dans la cloche 🔔

---

## Support

Pour toute question ou problème:
1. Vérifiez que toutes les tables sont installées via `install_new_features.php`
2. Vérifiez les permissions de votre rôle utilisateur
3. Consultez les logs d'erreur PHP si nécessaire
