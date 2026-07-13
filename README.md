# 🛒 ShopFlow — Plateforme E-commerce Enterprise

> Application e-commerce complète, production-ready, développée en PHP / MySQL / HTML / CSS / JS pur.
> **6 600+ lignes de code** • 37 fichiers • Architecture MVC-like • Zéro dépendance externe

---

## ⚡ Installation en 3 étapes (< 5 minutes)

### Prérequis
- **XAMPP** (ou WAMP/MAMP) avec **Apache** + **MySQL 5.7+** démarrés
- Aucune autre dépendance (pas de Composer, npm, etc.)

---

### Étape 1 — Copier les fichiers

```
Copier le dossier ecommerce/ dans :
  Windows  →  C:\xampp\htdocs\ecommerce\
  macOS    →  /Applications/XAMPP/htdocs/ecommerce/
  Linux    →  /opt/lampp/htdocs/ecommerce/
```

### Étape 2 — Installer la base de données

Ouvrez votre navigateur et allez sur :
```
http://localhost/ecommerce/install.php
```
Cliquez **"Lancer l'installation"** → La BDD est créée automatiquement avec toutes les données de démo.

### Étape 3 — Accéder à l'application

| URL | Description |
|-----|-------------|
| `http://localhost/ecommerce/` | Site e-commerce client |
| `http://localhost/ecommerce/admin/` | Interface d'administration |
| `http://localhost/ecommerce/install.php` | Installer / réinstaller la BDD |

---

## 🔑 Comptes de démonstration

| Rôle | Email | Mot de passe |
|------|-------|--------------|
| **Administrateur** | admin@shopflow.fr | Admin123! |
| **Stock Manager** | stock@shopflow.fr | Admin123! |
| **Client** | client@test.fr | Client123! |
| **Client** | jean.durand@mail.fr | Client123! |

---

## 🏗 Architecture du projet

```
ecommerce/
├── install.php                  ← Installateur automatique BDD
├── database.sql                 ← Schéma + données de démo (12 produits, 4 catégories)
├── index.php                    ← Page d'accueil
├── catalogue.php                ← Catalogue avec filtres, tri, pagination
├── product.php                  ← Fiche produit détaillée
├── cart.php                     ← Panier (AJAX temps réel)
├── checkout.php                 ← Tunnel de commande sécurisé (CSRF)
├── order-success.php            ← Confirmation commande
├── order-detail.php             ← Détail commande client
├── orders.php                   ← Liste commandes client
├── account.php                  ← Espace client
├── login.php                    ← Authentification
├── register.php                 ← Inscription
├── logout.php                   ← Déconnexion
│
├── config/
│   ├── app.php                  ← Constantes globales (prix, TVA, pagination…)
│   └── database.php             ← Connexion PDO singleton
│
├── includes/
│   ├── auth.php                 ← Authentification, RBAC, sessions sécurisées
│   ├── cart.php                 ← Classe Cart (panier en session)
│   ├── functions.php            ← Helpers (format_price, slugify, stock optimiste…)
│   ├── header.php               ← En-tête navigation responsive
│   ├── footer.php               ← Pied de page + trust badges
│   └── product_card.php        ← Carte produit réutilisable
│
├── api/
│   ├── cart.php                 ← API REST panier (add/update/remove/get)
│   └── search.php               ← API auto-suggestion recherche
│
├── admin/
│   ├── index.php                ← Dashboard (stats CA, commandes récentes)
│   ├── products.php             ← CRUD produits complet
│   ├── orders.php               ← Gestion commandes + changement statut
│   ├── stock.php                ← Stocks temps réel + ajustements (verrou optimiste)
│   ├── categories.php           ← CRUD catégories
│   ├── customers.php            ← Gestion clients + profils
│   └── includes/
│       ├── admin_header.php     ← Layout sidebar admin
│       └── admin_footer.php     ← Fermeture layout
│
└── assets/
    ├── css/
    │   ├── app.css              ← Design System complet (1 500+ lignes CSS)
    │   └── admin.css            ← Dashboard CSS professionnel
    ├── js/
    │   └── app.js               ← Interactions (cart AJAX, search, modal, toast…)
    └── img/
        └── placeholder.svg
```

---

## ✅ Fonctionnalités complètes

### 🛍 Front-office (client)
- **Page d'accueil** : hero, catégories visuelles, produits phares, nouveautés
- **Catalogue** : filtres catégorie/prix/featured, tri, pagination (12/page)
- **Recherche** : barre avec auto-suggestion AJAX en temps réel
- **Fiche produit** : galerie photos, stock temps réel, produits similaires
- **Panier** : ajout AJAX, mise à jour quantité live, calcul livraison automatique
- **Checkout** : formulaire adresse, adresses sauvegardées, modes de paiement
- **Confirmation** : numéro de commande unique, récap détaillé
- **Espace client** : profil, historique commandes, détail par commande

### ⚙️ Back-office (admin)
- **Dashboard** : CA total, CA mensuel, nb commandes, clients, alertes stock
- **Produits** : liste filtrée, création/édition/suppression, image URL, tags
- **Commandes** : liste complète, détail, changement de statut en 1 clic
- **Stocks** : tableau de bord visuel, alertes, ajustements avec verrou optimiste
- **Catégories** : CRUD complet, images de couverture, ordre d'affichage
- **Clients** : fiche client, historique achats, CA par client

### 🔒 Sécurité
- **CSRF** : token sur tous les formulaires POST
- **XSS** : échappement systématique via `e()` (htmlspecialchars)
- **Injections SQL** : PDO + requêtes préparées exclusivement
- **Sessions** : httponly, samesite=Lax, régénération d'ID à la connexion
- **RBAC** : 3 rôles (customer / stock_manager / admin), vérifiés à chaque page
- **Verrouillage optimiste** : `version` sur table `stock`, max 3 retries avec backoff

### 🏎 Performance
- Connexion PDO singleton (1 connexion par requête)
- Index MySQL : email (UNIQUE), sku (UNIQUE), product_id, status, created_at
- Images lazy-load (IntersectionObserver)
- Assets statiques : cache 1 mois via .htaccess

---

## 🗄 Modèle de données

| Table | Description |
|-------|-------------|
| `users` | Comptes (customer / stock_manager / admin) |
| `categories` | Catégories produits avec image |
| `products` | Catalogue (prix en centimes, slug unique) |
| `product_images` | Galerie photos par produit |
| `stock` | Stock avec champ `version` (verrou optimiste) |
| `stock_movements` | Audit trail de tous les mouvements |
| `orders` | Commandes avec machine à états |
| `order_items` | Lignes de commande (snapshot produit) |
| `addresses` | Adresses de livraison sauvegardées |

### Données de démo incluses
- **4 catégories** : Électronique, Mode, Maison & Jardin, Sport
- **12 produits** avec descriptions, prix barrés, stocks variés
- **4 utilisateurs** (admin + stock_manager + 2 clients)
- **3 commandes** dans différents statuts (pending, paid, delivered)

---

## 🔧 Configuration

Éditer `config/app.php` pour ajuster :
```php
define('APP_URL',                    'http://localhost/ecommerce');  // URL de base
define('SHIPPING_FREE_THRESHOLD_CENTS', 5000);  // 50 € = livraison gratuite
define('SHIPPING_STANDARD_CENTS',       490);   // 4,90 € livraison standard
define('TAX_RATE',                   0.20);      // TVA 20%
define('PRODUCTS_PER_PAGE',          12);        // Produits par page catalogue
```

Éditer `config/database.php` pour la connexion MySQL :
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');           // XAMPP : vide par défaut
define('DB_NAME', 'ecommerce_pro');
```

---

## 📝 Notes techniques

- **Monnaie** : tous les montants stockés en **centimes** (integer) — zéro float
- **Verrouillage** : pattern optimiste (`version` + `rowCount()`) avec 3 retries exponentiels
- **Machine à états commande** : `pending → paid → processing → fulfilled → delivered` (+ `cancelled`)
- **Transactions** : création commande + décrémentation stock dans une seule transaction ACID
- **Passwords** : bcrypt cost=12 via `password_hash()`

---

*ShopFlow v1.0.0 — Production-ready e-commerce in pure PHP/MySQL*
