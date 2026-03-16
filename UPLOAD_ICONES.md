# 📤 Comment Uploader les Icônes sur Votre Serveur

## 🎯 Objectif
Créer et uploader **2 fichiers PNG** pour que l'application mobile fonctionne.

---

## 📋 Étape 1 : Créer les Icônes

### Option A : Outil en ligne (RECOMMANDÉ - 3 minutes)

**1. Allez sur :**
```
https://realfavicongenerator.net/
```

**2. Uploadez votre logo**
- Cliquez sur "Select your Favicon image"
- Choisissez le fichier `logo.png` (celui avec la croix verte Medical Distribution)

**3. Générez**
- Faites défiler vers le bas
- Cliquez sur "Generate your Favicons and HTML code"

**4. Téléchargez**
- Cliquez sur "Favicon package"
- Un fichier ZIP se télécharge sur votre PC

**5. Extrayez le ZIP**
Vous trouverez plusieurs fichiers. Vous avez besoin de :
- `android-chrome-192x192.png`
- `android-chrome-512x512.png`

**6. Renommez les fichiers**
- `android-chrome-192x192.png` → Renommez en `icon-192.png`
- `android-chrome-512x512.png` → Renommez en `icon-512.png`

---

### Option B : Redimensionner manuellement

Si vous avez Photoshop, GIMP ou un outil de redimensionnement :

**Pour icon-192.png :**
1. Ouvrez `logo.png`
2. Redimensionnez à 192x192 pixels
3. Exportez en PNG
4. Nommez `icon-192.png`

**Pour icon-512.png :**
1. Ouvrez `logo.png`
2. Redimensionnez à 512x512 pixels
3. Exportez en PNG
4. Nommez `icon-512.png`

---

## 📤 Étape 2 : Uploader sur le Serveur

### Via FTP (FileZilla, WinSCP, etc.)

**1. Connectez-vous à votre serveur**
- Hôte : `test.sambasy.com` (ou l'IP de votre serveur)
- Utilisateur : votre nom d'utilisateur FTP
- Mot de passe : votre mot de passe FTP

**2. Naviguez vers le dossier**
```
/public_html/assets/images/
```
ou
```
/www/assets/images/
```
ou
```
/htdocs/assets/images/
```

**3. Si le dossier n'existe pas, créez-le**
- Clic droit → "Créer un dossier"
- Nom : `assets`
- Entrez dans `assets`
- Créez un sous-dossier : `images`

**4. Uploadez les 2 fichiers**
- Glissez-déposez `icon-192.png` dans le dossier `images`
- Glissez-déposez `icon-512.png` dans le dossier `images`

---

### Via cPanel (Si vous avez accès)

**1. Connectez-vous à cPanel**
```
https://test.sambasy.com:2083
```
ou
```
https://votre-hebergeur.com/cpanel
```

**2. Ouvrez "Gestionnaire de fichiers"**

**3. Naviguez vers**
```
public_html/assets/images/
```

**4. Si le dossier n'existe pas**
- Cliquez sur "Nouveau dossier"
- Créez `assets`
- Entrez dans `assets`
- Créez `images`

**5. Uploadez les fichiers**
- Cliquez sur "Téléverser" (Upload)
- Sélectionnez `icon-192.png`
- Sélectionnez `icon-512.png`
- Attendez la fin de l'upload

---

### Via Git (Si vous utilisez GitHub)

**1. Placez les fichiers dans votre projet local**
```
c:\xampp\htdocs\Medicale\assets\images\
├── icon-192.png
└── icon-512.png
```

**2. Commitez et pushez**
```bash
git add assets/images/icon-192.png
git add assets/images/icon-512.png
git commit -m "Ajout des icônes PWA"
git push origin main
```

**3. Sur votre serveur, pullez les changements**
```bash
cd /chemin/vers/votre/site
git pull origin main
```

---

## ✅ Étape 3 : Vérifier que ça Fonctionne

### Test 1 : Accès direct aux fichiers

Ouvrez ces URLs dans votre navigateur :
```
https://test.sambasy.com/assets/images/icon-192.png
https://test.sambasy.com/assets/images/icon-512.png
```

**✅ Si les images s'affichent** → Les fichiers sont bien uploadés  
**❌ Si erreur 404** → Les fichiers ne sont pas au bon endroit

---

### Test 2 : Vérifier le manifest

**Sur PC :**
1. Ouvrez Chrome
2. Allez sur `https://test.sambasy.com/login.php`
3. Appuyez sur **F12**
4. Onglet **"Application"**
5. Cliquez sur **"Manifest"** dans la barre latérale gauche
6. Vérifiez que les 2 icônes s'affichent (pas d'erreur rouge)

---

### Test 3 : Installer l'application sur téléphone

**Sur Android :**
1. Ouvrez Chrome
2. Allez sur `https://test.sambasy.com/login.php`
3. **Une bannière verte devrait apparaître en bas** avec "Installer l'application"
4. Cliquez sur "Installer"
5. L'application s'installe sur votre écran d'accueil

**Si la bannière n'apparaît pas :**
- Menu Chrome (3 points en haut à droite)
- Cherchez "Installer l'application" ou "Ajouter à l'écran d'accueil"

---

## 🔧 Structure Finale sur le Serveur

```
test.sambasy.com/
├── index.php
├── login.php
├── manifest.json
├── service-worker.js
└── assets/
    └── images/
        ├── icon-192.png    ← ⭐ OBLIGATOIRE (192x192 pixels)
        └── icon-512.png    ← ⭐ OBLIGATOIRE (512x512 pixels)
```

---

## 🚨 Problèmes Courants

### Erreur 404 sur les icônes

**Cause :** Les fichiers ne sont pas au bon endroit

**Solution :**
1. Vérifiez le chemin : `assets/images/` (pas `asset` ou `image`)
2. Vérifiez les noms : `icon-192.png` et `icon-512.png` (pas d'espace, pas de majuscule)
3. Vérifiez les permissions : chmod 644 sur les fichiers

---

### La bannière n'apparaît toujours pas

**Vérifiez :**
1. ✅ Les 2 icônes sont accessibles (testez les URLs directes)
2. ✅ Le site est en HTTPS (obligatoire pour PWA)
3. ✅ Pas d'erreurs dans la console (F12)
4. ✅ Le manifest.json est accessible : `https://test.sambasy.com/manifest.json`
5. ✅ Le service-worker.js est accessible : `https://test.sambasy.com/service-worker.js`

---

### Les icônes ont la mauvaise taille

**Vérifiez :**
- `icon-192.png` doit faire **exactement 192x192 pixels**
- `icon-512.png` doit faire **exactement 512x512 pixels**

Utilisez un outil en ligne pour vérifier :
```
https://www.imgonline.com.ua/eng/determine-size-and-proportion.php
```

---

## 📞 Commandes Utiles

### Vérifier les permissions (SSH)
```bash
ls -la assets/images/
```

### Changer les permissions si nécessaire
```bash
chmod 644 assets/images/icon-192.png
chmod 644 assets/images/icon-512.png
```

### Vérifier la taille des fichiers
```bash
file assets/images/icon-192.png
file assets/images/icon-512.png
```

---

## 🎉 Résultat Final

Une fois les 2 fichiers uploadés correctement :

1. ✅ Pas d'erreur 404 dans la console
2. ✅ Le manifest affiche les icônes dans Chrome DevTools
3. ✅ La bannière d'installation apparaît sur téléphone
4. ✅ L'application s'installe comme une vraie app mobile

**Temps total : 5-10 minutes** ⏱️

---

## 💡 Astuce

Pour tester rapidement si tout fonctionne, ouvrez cette URL dans votre navigateur :
```
https://test.sambasy.com/manifest.json
```

Vous devriez voir un fichier JSON avec vos icônes listées.

Si vous voyez une erreur 404, le fichier manifest.json n'est pas au bon endroit.
