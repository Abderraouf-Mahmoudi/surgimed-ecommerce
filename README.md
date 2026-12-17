<div align="center">

<img src="assets/img/logo.png" alt="SurgiMed" height="80">

# SurgiMed — Boutique en ligne de matériel médical

**Plateforme e-commerce B2B/B2C avec demandes de devis et back-office complet**
pour un distributeur tunisien d'équipements médicaux et biomédicaux.

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?logo=javascript&logoColor=black)
![CSS3](https://img.shields.io/badge/CSS3-Responsive-1572B6?logo=css3&logoColor=white)
![Apache](https://img.shields.io/badge/Apache-.htaccess-D22128?logo=apache&logoColor=white)
![Zero dependency](https://img.shields.io/badge/d%C3%A9pendances-0-22c1f1)

<img src="docs/screenshots/home.jpg" alt="Page d'accueil" width="100%">

</div>

---

## Sommaire

- [Présentation](#présentation)
- [Fonctionnalités](#fonctionnalités)
- [Aperçu](#aperçu)
- [Architecture technique](#architecture-technique)
- [Sécurité](#sécurité)
- [Installation](#installation)
- [Structure du projet](#structure-du-projet)

---

## Présentation

SurgiMed vend du matériel médical à des cliniques, hôpitaux, cabinets et laboratoires. Certains articles ont un prix public, d'autres (équipements lourds, configurations sur mesure) se vendent **uniquement sur devis**.

Le site gère ces deux parcours dans une seule interface :

- **Achat direct** : panier, commande et paiement (à la livraison, par virement ou par carte en ligne).
- **Demande de devis** : le client compose une liste d'articles, décrit son besoin, et l'équipe commerciale répond depuis le back-office.

L'administrateur gère tout le catalogue sans toucher au code : articles, dimensions, descriptions, photos, prix, promotions et mode « sur devis ».

---

## Fonctionnalités

### Côté client

| | |
|---|---|
| 🏠 **Accueil animé** | Hero, catégories en grille, onglets Sélection / Promotions / Nouveautés, bande de marques, animations au défilement |
| 🗂️ **Catalogue** | 7 univers et leurs sous-catégories, filtres (catégorie, type d'offre, disponibilité, marque, prix), tri, pagination |
| 🔎 **Recherche instantanée** | Suggestions en direct (nom, marque, référence) avec image et prix |
| 📄 **Fiche produit** | Galerie multi-photos avec zoom et swipe, dimensions, caractéristiques techniques, stock, produits similaires, barre d'achat flottante |
| 🏷️ **Promotions** | Prix barré, badge de remise calculé automatiquement, page dédiée |
| 🧾 **Demande de devis** | Liste d'articles « sur devis », quantités, formulaire, numéro de suivi, e-mail de confirmation |
| 🛒 **Panier & commande** | Panier invité ou connecté, ajout AJAX animé, frais de port avec seuil de gratuité, commande sans compte obligatoire |
| 💳 **Paiement** | À la livraison, virement bancaire (RIB affiché), carte bancaire / e-DINAR via la passerelle **Konnect** |
| 👤 **Espace client** | Inscription, connexion, historique des commandes et devis, profil, mot de passe |
| ✉️ **Contact & newsletter** | Formulaire anti-spam, inscription newsletter, bouton WhatsApp flottant |
| 📱 **100 % responsive** | Menu tiroir, recherche mobile, mise en page dédiée pour panier, devis et commande |

### Côté administration

| | |
|---|---|
| 📊 **Tableau de bord** | Chiffre d'affaires et commandes sur 30 jours, graphique des ventes, articles les plus consultés, dernières commandes et demandes |
| 📦 **Gestion des articles** | Nom, catégorie, référence, marque, résumé, description riche, caractéristiques, **dimensions** (L × l × H, poids), **photos multiples** (glisser-déposer, réordonnancement), prix, **soldé ou non**, **mode « sur devis »**, stock, mise en avant, duplication |
| 🗂️ **Catégories** | Arborescence à deux niveaux, image, icône, ordre d'affichage, visibilité |
| 🧾 **Commandes** | Suivi du statut et du paiement, notification e-mail au client |
| 💬 **Devis** | Détail de la demande, note interne, **réponse par e-mail** avec modèle pré-rempli |
| 👥 **Clients & messages** | Liste des clients, montant dépensé, messagerie du formulaire de contact |
| 🔔 **Notifications en direct** | Alerte sonore, toast et notification navigateur à chaque nouvelle commande, devis ou message |
| ⚙️ **Paramètres** | Coordonnées, textes de l'accueil, livraison, moyens de paiement, Konnect, **SMTP**, réseaux sociaux, pages légales |
| 🔐 **Comptes admin** | Plusieurs administrateurs, changement de mot de passe |

---

## Aperçu

### Catalogue & fiche produit

<img src="docs/screenshots/catalogue.jpg" alt="Catalogue" width="100%">

<img src="docs/screenshots/produit.jpg" alt="Fiche produit" width="100%">

### Panier, commande & devis

<table>
  <tr>
    <td><img src="docs/screenshots/panier.jpg" alt="Panier"></td>
    <td><img src="docs/screenshots/commande.jpg" alt="Commande"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/devis.jpg" alt="Demande de devis"></td>
    <td><img src="docs/screenshots/compte.jpg" alt="Création de compte"></td>
  </tr>
</table>

### Version mobile

<img src="docs/screenshots/mobile.jpg" alt="Version mobile" width="100%">

### Back-office

<img src="docs/screenshots/admin-dashboard.jpg" alt="Tableau de bord" width="100%">

<img src="docs/screenshots/admin-article-form.jpg" alt="Formulaire article" width="100%">

<table>
  <tr>
    <td><img src="docs/screenshots/admin-articles.jpg" alt="Liste des articles"></td>
    <td><img src="docs/screenshots/admin-categories.jpg" alt="Catégories"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/admin-commande.jpg" alt="Détail d'une commande"></td>
    <td><img src="docs/screenshots/admin-devis.jpg" alt="Traitement d'un devis"></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/admin-parametres.jpg" alt="Paramètres e-mail"></td>
    <td><img src="docs/screenshots/admin-login.jpg" alt="Connexion administrateur"></td>
  </tr>
</table>

---

## Architecture technique

| Couche | Choix | Pourquoi |
|---|---|---|
| Backend | **PHP 8.2+ natif**, sans framework ni Composer | Déploiement direct sur hébergement mutualisé (FTP), aucune étape de build |
| Base de données | **MySQL / MariaDB** via PDO | Requêtes préparées partout, schéma relationnel avec clés étrangères |
| Routage | Front controller `index.php` + `.htaccess` | URLs propres en français (`/produit/…`, `/categorie/…`, `/devis`) |
| Vues | Templates PHP avec layout et partials | Échappement systématique des sorties |
| Frontend | **HTML / CSS / JavaScript vanilla** | Aucune librairie : chargement rapide, animations CSS et IntersectionObserver |
| E-mails | Client **SMTP** intégré (SSL/STARTTLS) avec repli sur `mail()` | Bonne délivrabilité sans dépendance externe |
| Paiement | API **Konnect** (carte bancaire / e-DINAR) | Passerelle tunisienne, vérification serveur du paiement |
| Images | Redimensionnement automatique avec GD | Photos légères quelle que soit la source |

**Base de données** : 12 tables (`products`, `product_images`, `categories`, `orders`, `order_items`, `quotes`, `quote_items`, `users`, `admins`, `messages`, `newsletter`, `settings`).

**Design system** : dégradé de marque cyan → bleu → violet, police Plus Jakarta Sans, composants réutilisables (cartes, badges, boutons, toasts), animations respectant `prefers-reduced-motion`.

---

## Sécurité

- Protection **CSRF** sur tous les formulaires
- Mots de passe hachés (`password_hash`), limitation des tentatives de connexion
- **Requêtes préparées** PDO (aucune concaténation SQL de données utilisateur)
- Échappement HTML de toutes les sorties
- Upload d'images contrôlé : vérification du type réel, noms aléatoires, exécution de scripts bloquée dans `uploads/`
- Dossiers internes (`app/`, `views/`, `config.php`) inaccessibles depuis le web
- Honeypot et limitation de fréquence sur les formulaires publics
- En-têtes de sécurité HTTP, cookies de session `HttpOnly` / `SameSite`
- Aucun identifiant dans le dépôt : la configuration est générée à l'installation et ignorée par Git

---

## Installation

**Prérequis** : PHP 8.2+ (extensions `pdo_mysql`, `mbstring`, `gd` recommandée), MySQL 5.7+ ou MariaDB 10.4+, Apache avec `mod_rewrite`.

1. Copier les fichiers à la racine du serveur web (ou dans un sous-dossier).
2. Ouvrir `/install/` dans le navigateur.
3. Renseigner l'accès à la base de données, l'adresse du site et le compte administrateur. Cocher « produits de démonstration » pour remplir le catalogue.
4. Supprimer le dossier `install/` une fois l'installation terminée.
5. Se connecter sur `/admin` et compléter les **Paramètres** (coordonnées, livraison, paiement, SMTP).

Installation en ligne de commande :

```bash
php install/index.php --host=localhost --db=surgimed --user=root --pass= \
  --admin-email=admin@exemple.tn --admin-pass=MotDePasse123 --demo
```

---

## Structure du projet

```
├── index.php              # Front controller + routes
├── .htaccess              # Réécriture d'URL, sécurité, cache
├── app/
│   ├── bootstrap.php      # Initialisation, session, en-têtes
│   ├── db.php             # Accès PDO
│   ├── helpers.php        # Utilitaires (URL, prix, uploads, CSRF…)
│   ├── cart.php           # Panier et liste de devis
│   ├── mailer.php         # E-mails HTML + client SMTP
│   ├── konnect.php        # Passerelle de paiement
│   └── controllers/       # shop, account, pages, admin
├── views/                 # Templates boutique, compte et back-office
├── assets/                # CSS, JavaScript, images
├── uploads/               # Photos produits et catégories
└── install/               # Installateur, schéma SQL, données de démo
```

---

<div align="center">

Conçu et développé par **Abderraouf Mahmoudi**

</div>
