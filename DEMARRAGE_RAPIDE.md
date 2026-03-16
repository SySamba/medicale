# 🚀 Démarrage Rapide - Medical Distribution

## Problème de connexion résolu !

### Étape 1 : Importer la base de données
1. Ouvrir phpMyAdmin : http://localhost/phpmyadmin
2. Créer une nouvelle base de données nommée `medical_productivity`
3. Sélectionner la base créée
4. Cliquer sur "Importer"
5. Choisir le fichier `database/schema.sql`
6. Cliquer sur "Exécuter"

### Étape 2 : Générer les mots de passe corrects
**IMPORTANT** : Après l'import de la base de données, vous devez générer les bons hash de mots de passe.

1. Ouvrir votre navigateur
2. Aller sur : **http://localhost/Medicale/fix_passwords.php**
3. Attendre que la page affiche "Tous les mots de passe ont été réinitialisés"
4. Cliquer sur "Aller à la page de connexion"

### Étape 3 : Se connecter
Maintenant vous pouvez vous connecter avec :

**Administrateur**
- Email : `admin@medical-distribution.com`
- Mot de passe : `password123`

**Responsable**
- Email : `marie.dupont@medical-distribution.com`
- Mot de passe : `password123`

**Employé**
- Email : `pierre.martin@medical-distribution.com`
- Mot de passe : `password123`

## ✅ Couleurs du logo appliquées

L'application utilise maintenant les couleurs de votre logo :
- **Vert** : #7AC143 (couleur principale)
- **Bleu marine** : #1B2838 (couleur secondaire)

Ces couleurs sont appliquées sur :
- Page de connexion (fond dégradé)
- Menu latéral (fond bleu marine)
- Boutons principaux (vert)
- En-têtes de cartes
- Graphiques
- Barres de progression
- Et tous les éléments interactifs

## 🎨 Design moderne

L'interface utilise :
- Bootstrap 5
- AdminLTE 3
- Chart.js pour les graphiques
- Font Awesome 6 pour les icônes
- Design responsive (mobile, tablette, desktop)

## 📞 Support

Si vous rencontrez toujours des problèmes :
1. Vérifiez que XAMPP (Apache + MySQL) est démarré
2. Vérifiez que la base `medical_productivity` existe
3. Assurez-vous d'avoir exécuté `fix_passwords.php`
4. Videz le cache de votre navigateur (Ctrl + F5)
