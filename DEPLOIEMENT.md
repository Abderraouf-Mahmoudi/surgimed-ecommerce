# SurgiMed — Guide de mise en ligne sur OVH

Site e-commerce + demandes de devis pour SurgiMed.
Technologie : **PHP 8 + MySQL** (aucune dépendance à installer), compatible avec tous les hébergements web OVH (Perso, Pro, Performance).

---

## 1. Ce qu'il vous faut

- Un hébergement web OVH avec votre nom de domaine (ex. `surgimed.tn`).
- Un logiciel FTP (FileZilla, gratuit) **ou** l'explorateur FTP de l'espace client OVH.
- 15 minutes.

## 2. Créer la base de données

1. Espace client OVH → **Web Cloud → Hébergements → votre hébergement → onglet « Bases de données »**.
2. Cliquez sur **« Créer une base de données »** → MySQL → choisissez un nom d'utilisateur et un mot de passe.
3. Une fois créée, notez les 4 informations affichées :
   - **Serveur** (ex. `surgimxxxx.mysql.db`)
   - **Nom de la base**
   - **Utilisateur**
   - **Mot de passe** (celui que vous avez choisi)

## 3. Envoyer les fichiers

1. Décompressez `surgimed-site.zip` sur votre ordinateur.
2. Connectez-vous en FTP (identifiants : onglet **« FTP - SSH »** de votre hébergement).
3. Ouvrez le dossier **`www`** et envoyez-y **tout le contenu** du dossier `surgimed/` (y compris les fichiers cachés `.htaccess` et `.ovhconfig`).
   - Dans FileZilla : menu *Serveur → Forcer l'affichage des fichiers cachés*.
4. Vérifiez que le dossier `www/uploads/` est accessible en écriture (droits 755 ou 775).

Le fichier `.ovhconfig` active automatiquement **PHP 8.3**.

## 4. Lancer l'installation

1. Ouvrez `https://votre-domaine.tn/install/` dans votre navigateur.
2. Remplissez :
   - les informations de la base de données (étape 2) ;
   - l'adresse du site (ex. `https://www.surgimed.tn`) ;
   - **votre compte administrateur** (e-mail + mot de passe de 8 caractères minimum) ;
   - cochez « Ajouter les articles de démonstration » si vous voulez voir le site rempli (vous pourrez les supprimer ensuite).
3. Cliquez sur **Installer**.
4. **Important : supprimez ensuite le dossier `www/install/` par FTP.** (L'installeur est verrouillé après usage, mais il vaut mieux le retirer.)

## 5. Activer le HTTPS (cadenas)

1. Espace client OVH → votre hébergement → **« Multisite »** → vérifiez que SSL est activé pour votre domaine (certificat Let's Encrypt gratuit).
2. Une fois le cadenas actif, ouvrez `www/.htaccess` et retirez le `#` devant ces deux lignes :
   ```
   # RewriteCond %{HTTPS} off
   # RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   ```

## 6. Premiers réglages (back-office)

Connectez-vous sur `https://votre-domaine.tn/admin` puis allez dans **Paramètres** :

- **Général** : téléphone, e-mail, adresse, horaires.
  - *Adresse d'expédition des e-mails* : utilisez une adresse de **votre domaine** (ex. `noreply@surgimed.tn`), sinon les e-mails risquent d'arriver en spam.
  - *E-mail de réception des notifications* : où recevoir les nouvelles commandes, devis et messages.
- **Livraison & paiement** : frais de port, seuil de livraison offerte, moyens de paiement, RIB pour le virement.
- **Paiement en ligne** : voir section 7.
- **Réseaux sociaux** : liens + numéro WhatsApp (affiche le bouton flottant).
- **Pages** : textes « À propos », livraison, CGV, mentions légales.

## 7. Paiement par carte (Konnect) — optionnel

Konnect permet d'accepter les cartes bancaires tunisiennes / internationales et l'e-DINAR.

1. Créez un compte marchand sur **konnect.network** et faites valider votre société.
2. Dans votre tableau de bord Konnect, récupérez la **clé API** et l'**identifiant du portefeuille (wallet ID)**.
3. Back-office → Paramètres → **Paiement en ligne** : collez-les, laissez le mode **Test (sandbox)** pour essayer.
4. Onglet **Livraison & paiement** : cochez « Carte bancaire / e-DINAR via Konnect ».
5. Faites une commande de test, puis passez le mode à **Production**.

Le statut « Payée » des commandes est mis à jour automatiquement après le paiement.

## 8. Gérer le catalogue au quotidien

**Articles → Nouvel article** :
- Nom, catégorie, référence, marque, résumé, description, caractéristiques techniques (une par ligne, format `Clé: valeur`).
- **Dimensions** : longueur, largeur, hauteur, poids + une précision libre.
- **Photos** : plusieurs photos possibles (JPG/PNG/WEBP, 8 Mo max). Glissez-déposez pour changer l'ordre, la première est l'image principale.
- **Prix** :
  - *Prix fixe* → le client peut l'ajouter au panier et payer.
  - Cochez *Article soldé* et indiquez le prix soldé → badge « -X % » et prix barré automatiques.
  - *Sur devis* → aucun prix affiché, bouton « Demander un devis ».
- Visible / masqué, mis en avant sur l'accueil, disponibilité (en stock, sur commande, rupture).

**Commandes** : changez le statut (confirmée, expédiée, livrée…) ; le client peut être prévenu par e-mail.
**Devis** : consultez les demandes, répondez directement par e-mail (un modèle de réponse est proposé), suivez le statut.
**Catégories** : ajoutez/modifiez catégories et sous-catégories, avec image et icône.

## 9. Sauvegardes

OVH sauvegarde automatiquement fichiers et base (onglets « FTP - SSH » → *Restaurer une sauvegarde* et « Bases de données » → *Restaurer*). Pensez à télécharger de temps en temps le dossier `uploads/` (photos).

## 10. En cas de souci

| Problème | Solution |
|---|---|
| Page blanche / erreur 500 | Vérifiez que `.htaccess` et `.ovhconfig` ont bien été envoyés. |
| Les photos ne s'envoient pas | Droits d'écriture sur `uploads/` (755/775) ; photo < 8 Mo. |
| Les e-mails n'arrivent pas | Renseignez une adresse d'expédition de votre domaine (Paramètres → Général). |
| Mot de passe admin oublié | Un autre administrateur peut vous recréer un accès (Mon compte admin) ; sinon, contactez votre développeur. |
