-- ============================================================
-- SHOPFLOW — Schéma MySQL Complet (100% Images Localhost)
-- Version réorganisée par Catégories (Sans Doublons)
-- Paiement espèces à la livraison | Devise XOF (FCFA)
-- Compatible MySQL 8.0+ / XAMPP / Apache Linux
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

DROP DATABASE IF EXISTS ecommerce_pro;
CREATE DATABASE ecommerce_pro
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ecommerce_pro;

-- ─────────────────────────────────────────
-- TABLE : users
-- ─────────────────────────────────────────
CREATE TABLE users (
  id              INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
  email           VARCHAR(255)     NOT NULL,
  password_hash   VARCHAR(255)     NOT NULL,
  first_name      VARCHAR(100)     NOT NULL,
  last_name       VARCHAR(100)     NOT NULL,
  role            ENUM('customer','stock_manager','admin') NOT NULL DEFAULT 'customer',
  phone           VARCHAR(30),
  is_active       TINYINT(1)       NOT NULL DEFAULT 1,
  created_at      TIMESTAMP        DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP        DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE INDEX   idx_email (email),
  INDEX          idx_role  (role)
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- TABLE : categories
-- ─────────────────────────────────────────
CREATE TABLE categories (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  slug        VARCHAR(100) NOT NULL,
  description TEXT,
  parent_id   INT UNSIGNED,
  image_url   VARCHAR(500),
  sort_order  INT          DEFAULT 0,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  UNIQUE INDEX idx_slug    (slug),
  INDEX        idx_parent (parent_id),
  FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- TABLE : products
-- ─────────────────────────────────────────
CREATE TABLE products (
  id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id           INT UNSIGNED,
  name                  VARCHAR(255) NOT NULL,
  slug                  VARCHAR(255) NOT NULL,
  description           TEXT,
  short_description     VARCHAR(500),
  sku                   VARCHAR(100) NOT NULL,
  price_cents           BIGINT UNSIGNED NOT NULL,
  compare_price_cents   BIGINT UNSIGNED,
  is_active             TINYINT(1)   NOT NULL DEFAULT 1,
  is_featured           TINYINT(1)   NOT NULL DEFAULT 0,
  weight_grams          INT UNSIGNED,
  tags                  VARCHAR(500),
  created_at            TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  updated_at            TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE INDEX  idx_slug     (slug),
  UNIQUE INDEX  idx_sku      (sku),
  INDEX          idx_category (category_id),
  INDEX          idx_active_featured (is_active, is_featured),
  INDEX          idx_price    (price_cents),
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- TABLE : product_images
-- ─────────────────────────────────────────
CREATE TABLE product_images (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  image_url  VARCHAR(500) NOT NULL,
  alt_text   VARCHAR(255),
  is_primary TINYINT(1)   NOT NULL DEFAULT 0,
  sort_order INT          DEFAULT 0,
  INDEX      idx_product (product_id),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- TABLE : stock
-- ─────────────────────────────────────────
CREATE TABLE stock (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id          INT UNSIGNED NOT NULL,
  quantity            INT          NOT NULL DEFAULT 0,
  reserved_quantity   INT          NOT NULL DEFAULT 0,
  low_stock_threshold INT          NOT NULL DEFAULT 5,
  version             INT          NOT NULL DEFAULT 0,
  updated_at          TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE INDEX idx_product          (product_id),
  INDEX        idx_product_version (product_id, version),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- TABLE : stock_movements
-- ─────────────────────────────────────────
CREATE TABLE stock_movements (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id       INT UNSIGNED NOT NULL,
  quantity_change  INT          NOT NULL,
  type             ENUM('purchase','sale','return','adjustment','reservation','reservation_cancel') NOT NULL,
  reference_id     INT UNSIGNED,
  reference_type   VARCHAR(50),
  note             TEXT,
  created_by       INT UNSIGNED,
  created_at       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  INDEX  idx_product    (product_id),
  INDEX  idx_type       (type),
  INDEX  idx_created_at (created_at),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- TABLE : orders
-- ─────────────────────────────────────────
CREATE TABLE orders (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id             INT UNSIGNED NOT NULL,
  order_number        VARCHAR(50)  NOT NULL,
  status              ENUM('pending','paid','processing','fulfilled','delivered','cancelled','refunded') NOT NULL DEFAULT 'pending',
  subtotal_cents      BIGINT UNSIGNED NOT NULL,
  shipping_cents      BIGINT UNSIGNED NOT NULL DEFAULT 0,
  tax_cents           BIGINT UNSIGNED NOT NULL DEFAULT 0,
  total_cents         BIGINT UNSIGNED NOT NULL,
  currency            CHAR(3)      NOT NULL DEFAULT 'XOF',
  payment_method      VARCHAR(30)  NOT NULL DEFAULT 'cash_on_delivery',
  payment_reference   VARCHAR(100),
  delivery_confirmed_at TIMESTAMP NULL,
  shipping_first_name VARCHAR(100),
  shipping_last_name  VARCHAR(100),
  shipping_address1   VARCHAR(255),
  shipping_address2   VARCHAR(255),
  shipping_city       VARCHAR(100),
  shipping_state      VARCHAR(100),
  shipping_zip        VARCHAR(20),
  shipping_country    VARCHAR(100),
  shipping_phone      VARCHAR(30),
  notes               TEXT,
  created_at          TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  updated_at          TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE INDEX idx_order_number (order_number),
  INDEX        idx_user          (user_id),
  INDEX        idx_status        (status),
  INDEX        idx_created_at    (created_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- TABLE : order_items
-- ─────────────────────────────────────────
CREATE TABLE order_items (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id          INT UNSIGNED NOT NULL,
  product_id        INT UNSIGNED,
  product_name      VARCHAR(255) NOT NULL,
  product_sku       VARCHAR(100) NOT NULL,
  product_image     VARCHAR(500),
  quantity          INT UNSIGNED NOT NULL,
  unit_price_cents  BIGINT UNSIGNED NOT NULL,
  total_price_cents BIGINT UNSIGNED NOT NULL,
  INDEX        idx_order   (order_id),
  INDEX        idx_product (product_id),
  FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- TABLE : addresses
-- ─────────────────────────────────────────
CREATE TABLE addresses (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  label      VARCHAR(50)  DEFAULT 'Domicile',
  first_name VARCHAR(100) NOT NULL,
  last_name  VARCHAR(100) NOT NULL,
  address1   VARCHAR(255) NOT NULL,
  address2   VARCHAR(255),
  city       VARCHAR(100) NOT NULL,
  state      VARCHAR(100),
  zip        VARCHAR(20),
  country    VARCHAR(100) NOT NULL DEFAULT 'Mali',
  phone      VARCHAR(30),
  is_default TINYINT(1)   DEFAULT 0,
  created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- INJECTION DES DONNÉES DE DÉMO (STRUCTURE PAR CATÉGORIES)
-- ============================================================

-- Utilisateurs
INSERT INTO users (email, password_hash, first_name, last_name, role, phone) VALUES
('admin@shopflow.fr',   '$2y$12$LHI2gg3L1JVhLFMV7h0MmO/QVtY1q0ywuNSfSVxq7f.6nMcS1FXVK', 'Kofi',    'Mensah',    'admin',         '+223 70 00 11 22'),
('stock@shopflow.fr',   '$2y$12$LHI2gg3L1JVhLFMV7h0MmO/QVtY1q0ywuNSfSVxq7f.6nMcS1FXVK', 'Aminata', 'Diallo',    'stock_manager', '+223 60 44 55 66'),
('client@test.fr',      '$2y$12$TrJOSYFnvQQ.VLNl5LPV5u2kHfRGVfKP0Z7YOC7C9.LLzE3RfGpom', 'Fatou',   'Coulibaly', 'customer',      '+223 75 44 55 66'),
('jean.dupont@mail.fr', '$2y$12$TrJOSYFnvQQ.VLNl5LPV5u2kHfRGVfKP0Z7YOC7C9.LLzE3RfGpom', 'Moussa',  'Traoré',    'customer',      '+223 66 12 34 56');

-- Catégories
INSERT INTO categories (id, name, slug, description, image_url, sort_order) VALUES
(1, 'Électronique',       'electronique',   'Smartphones, laptops, tablettes et accessoires audio', 'http://localhost/ecommerce/assets/img/674cd8fd-iphone-14-pro__450_400.jpeg',   1),
(2, 'Mode & Vêtements',   'mode-vetements', 'Collections tendance pour hommes, femmes et enfants',  'http://localhost/ecommerce/assets/img/blue-nba-team-31-75th-anniversary-courtside-fleece-half-zip-hoodie_pi4382000_ff_4382861-42202ed1ee92fc1fcabe_full.jpg',   2),
(3, 'Maison & Jardin',    'maison-jardin',  'Tout pour décorer, aménagement et embellir votre intérieur',       'http://localhost/ecommerce/assets/img/3030038_1.jpg', 3),
(4, 'Sport & Loisirs',    'sport-loisirs',  'Équipement sportif, streetwear et sneakers exclusives',            'http://localhost/ecommerce/assets/img/5c5d7c9f279398723cce23533ee340cc_675x.progressive.jpg',  4);

-- Produits réorganisés par Category_ID
INSERT INTO products (id, category_id, name, slug, short_description, description, sku, price_cents, compare_price_cents, is_active, is_featured, weight_grams, tags) VALUES
-- ------------------------------------------------------------
-- CATÉGORIE 1 : ÉLECTRONIQUE
-- ------------------------------------------------------------
(13, 1, 'Apple iPhone 14 Standard 128Go', 'apple-iphone-14-128go', 'iPhone 14 standard noir minuit, performant et élégant.', '<p>L''iPhone 14 offre un système de double caméra impressionnant.</p>', 'SKU-AP-IP14-BLK', 55000000, 65000000, 1, 1, 172, 'apple,iphone,smartphone,tech'),
(14, 1, 'Apple iPhone 14 Pro Max Deep Purple', 'apple-iphone-14-pro-deep-purple', 'Écran Super Retina XDR avec Dynamic Island et capteur 48 MP.', '<p>Le fleuron d''Apple doté de la Dynamic Island.</p>', 'SKU-AP-IP14PR-PRP', 78000000, 88000000, 1, 1, 240, 'apple,iphone,smartphone,pro'),
(15, 1, 'Apple MacBook Air 13.6" M2', 'apple-macbook-air-m2-13', 'Design ultra-fin, puce M2 ultra-rapide, écran Liquid Retina.', '<p>Le MacBook Air redessiné autour de la puce M2.</p>', 'SKU-AP-MBA-M2', 75000000, 85000000, 1, 1, 1240, 'apple,macbook,laptop,m2'),
(16, 1, 'Apple AirPods Pro 2 (MagSafe USB-C)', 'apple-airpods-pro-2', 'Réduction active du bruit de pointe.', '<p>Écouteurs intra-auriculaires haut de gamme.</p>', 'SKU-AP-APP2-WHT', 165000, 195000, 1, 1, 50, 'apple,airpods,audio,bluetooth'),
(17, 1, 'Casque Audio JBL Tune Smart Wireless', 'jbl-tune-wireless-headphone', 'Son JBL Pure Bass, autonomie longue durée.', '<p>Casque supra-auriculaire sans fil confortable bleu mat.</p>', 'SKU-JBL-TUNE-BLU', 45000, 60000, 1, 1, 220, 'jbl,casque,audio,bluetooth'),
(18, 1, 'Montre Connectée Smart Band M7', 'montre-connectee-smart-band-m7', 'Suivi d''activité complet, notifications intelligentes.', '<p>Bracelet connecté M7 avec bracelet bleu.</p>', 'SKU-M7-SMART-BLU', 15000, 25000, 1, 0, 30, 'watch,smartband,tech,accessoire'),
(19, 1, 'Écouteurs Sans Fil TWS Performance Black', 'ecouteurs-sans-fil-tws-performance', 'Écouteurs Bluetooth ergonomiques.', '<p>Écouteurs intra-auriculaires noirs optimisés.</p>', 'SKU-TWS-PERF-BLK', 20000, 30000, 1, 0, 45, 'audio,earbuds,tws'),
(29, 1, 'iPhone 13 Onyx Slim Case', 'iphone-13-onyx-slim-case', 'Coque de protection fine et ultra-résistante.', '<p>Protection optimale contre les chocs.</p>', 'SKU-COQ-IP13-ONX', 7500, 12000, 1, 0, 40, 'tech,coque,iphone,accessoire'),
(41, 1, 'Support de Bureau Premium pour Smartphone', 'support-bureau-premium-tel', 'Support en aluminium anodisé avec patins antidérapants.', '<p>Angle de vision optimal pour le multitâche.</p>', 'SKU-ACC-SUP-DESK', 8500, 12500, 1, 0, 150, 'tech,support,accessoire,bureau'),
(49, 1, 'Casque Audio JBL Tune 720BT Mauve Edition', 'jbl-720bt-mauve-edition', 'Casque circum-auriculaire sans fil couleur mauve pastel.', '<p>Autonomie exceptionnelle et son Pure Bass signature JBL.</p>', 'SKU-JBL-720BT-MAV', 59000, 75000, 1, 1, 230, 'jbl,audio,casque,bluetooth'),
(52, 1, 'Tablette Lenovo Tab P12 Pro-Pack', 'lenovo-tab-p12-pro-pack', 'Écran large 3K haute définition avec stylet inclus.', '<p>Idéale pour la productivité, le entertainment et la prise de notes.</p>', 'SKU-LEN-P12-TAB', 265000, 310000, 1, 1, 615, 'lenovo,tablette,tech,bureau'),
(55, 1, 'Montre Connectée Smart Fitness Band M6', 'montre-connectee-smart-band-m6', 'Bracelet connecté noir avec suivi de santé complet.', '<p>Écran couleur, capteur de rythme cardiaque et notifications d''appels.</p>', 'SKU-M6-SMART-BLK', 12000, 19000, 1, 0, 28, 'watch,smartband,tech,fitness'),
(58, 1, 'PC de Bureau Dell OptiPlex Pack Complet', 'pc-de-bureau-dell-optiplex-complet', 'Ordinateur de bureau reconditionné avec écran, clavier et souris.', '<p>Solution complète prête à l''emploi pour l''administration ou la gestion.</p>', 'SKU-DEL-OPT-COMP', 145000, 195000, 1, 0, 7800, 'dell,pc,bureau,tech'),
(59, 1, 'Casque Bluetooth JBL Tune T10 On-Ear', 'casque-bluetooth-jbl-tune-t10', 'Casque sans fil supra-auriculaire blanc, léger et pliable.', '<p>Idéal pour un usage quotidien avec gestion simplifiée des appels.</p>', 'SKU-JBL-T10-WHT', 32000, 45000, 1, 0, 160, 'jbl,audio,casque,bluetooth'),

-- ------------------------------------------------------------
-- CATÉGORIE 2 : MODE & VÊTEMENTS
-- ------------------------------------------------------------
(20, 2, 'Hoodie NBA Team 31 75th Anniversary', 'hoodie-nba-team-31-75th', 'Sweat à capuche polaire demi-zip.', '<p>Coupe courtside confortable, coloris bleu profond.</p>', 'SKU-NBA-HD-75TH', 45000, 55000, 1, 1, 650, 'nba,hoodie,mode,streetwear'),
(21, 2, 'T-Shirt Graphique Streetwear Noir', 't-shirt-graphique-streetwear-noir', 'T-shirt coton lourd avec visuel imprimé à l''avant.', '<p>T-shirt décontracté noir.</p>', 'SKU-TSH-GRAPH-BLK', 12000, 18000, 1, 0, 200, 'mode,tshirt,streetwear'),
(22, 2, 'Gourmette Métallique Premium', 'gourmette-metallique-premium', 'Bracelet maillon gourmette au fini acier inoxydable.', '<p>Accessoire de style intemporel.</p>', 'SKU-BIJ-GOURM-MET', 8000, 15000, 1, 0, 80, 'bijoux,accessoire,mode'),
(23, 2, 'Claquettes Slides Confort Noir', 'claquettes-slides-confort-noir', 'Sandales légères avec semelle ergonomique moulée.', '<p>Claquettes parfaites pour la détente.</p>', 'SKU-SLI-CONF-BLK', 10000, 15000, 1, 0, 300, 'mode,chaussures,slides'),
(30, 2, 'Veste Oversize Denim Classic', 'veste-oversize-denim-classic', 'Veste en jean bleu délavé coupe décontractée.', '<p>Style vintage intemporel.</p>', 'SKU-VES-DEN-BLU', 22000, 28000, 1, 1, 750, 'mode,veste,denim,streetwear'),
(31, 2, 'T-Shirt White Minimalist Signature', 't-shirt-white-minimalist-signature', 'T-shirt blanc en coton organique haut de gamme.', '<p>Confort absolu au quotidien.</p>', 'SKU-TSH-MIN-WHT', 10000, 14000, 1, 0, 180, 'mode,tshirt,blanc'),
(32, 2, 'Short Cargo Utility Beige', 'short-cargo-utility-beige', 'Short multipoches robuste, idéal pour l''été.', '<p>Toile de coton résistante avec poches latérales.</p>', 'SKU-SHO-CAR-BEI', 14000, 18000, 1, 0, 290, 'mode,short,cargo'),
(39, 2, 'Veste Coupe-Vent Alpha Shield Cream', 'veste-coupe-vent-alpha-cream', 'Coupe-vent léger imperméable couleur crème.', '<p>Protection idéale contre la fraîcheur matinale.</p>', 'SKU-VES-WIN-CRM', 32000, 42000, 1, 0, 380, 'mode,veste,coupevent'),
(40, 2, 'Polo Casual Classic Blanc', 'polo-casual-classic-blanc', 'Polo ajusté en maille piquée avec col boutonné.', '<p>Un classique indémodable pour une tenue soignée.</p>', 'SKU-POL-CAS-WHT', 15000, 20000, 1, 1, 220, 'mode,polo,blanc'),
(42, 2, 'T-Shirt Graphic Vintage Legend Beige', 't-shirt-graphic-vintage-beige', 'T-shirt délavé col rond avec impression avant.', '<p>Conçu en coton lourd pour une durabilité accrue.</p>', 'SKU-TSH-GRA-VINT', 12500, 18500, 1, 0, 210, 'mode,tshirt,vintage'),
(43, 2, 'Pantalon Cargo Streetwear Olive', 'pantalon-cargo-streetwear-olive', 'Pantalon cargo coupe décontractée avec cordons.', '<p>Poches volumineuses fonctionnelles et toile résistante.</p>', 'SKU-PAN-CAR-OLV', 24000, 31000, 1, 1, 580, 'mode,pantalon,cargo,streetwear'),
(44, 2, 'Short Jersey Fleece Grey Lounge', 'short-jersey-fleece-grey', 'Short ultra-doux en molleton gris avec taille élastique.', '<p>Le choix ultime pour le confort à la maison.</p>', 'SKU-SHO-FLE-GRY', 11000, 15000, 1, 0, 260, 'mode,short,fleece,lounge'),
(47, 2, 'T-Shirt Urban Typography Beige', 't-shirt-urban-typography-beige', 'T-shirt premium avec impression typographique urbaine au dos.', '<p>Coupe moderne et tissu coton épais confortable.</p>', 'SKU-TSH-URB-BEI', 13500, 19000, 1, 1, 220, 'mode,tshirt,streetwear'),
(48, 2, 'Short Utility Pocket Black', 'short-utility-pocket-black', 'Short noir stretch avec poches zippées latérales.', '<p>Idéal pour un style casual ou vos sorties outdoor.</p>', 'SKU-SHO-UTI-BLK', 14500, 20000, 1, 0, 280, 'mode,short,utility'),
(53, 2, 'Hoodie Nike Sportswear Club Fleece Black', 'hoodie-nike-club-fleece-black', 'Sweat à capuche classique noir avec logo blanc brodé.', '<p>Molleton brossé doux à l''intérieur pour un confort thermique optimal.</p>', 'SKU-NK-HD-CLUB-BLK', 38000, 48000, 1, 1, 680, 'nike,hoodie,sport,mode'),
(54, 2, 'Polo Streetwear Signature Cream', 'polo-streetwear-signature-cream', 'Polo coupe relax couleur crème en coton lourd.', '<p>Style urbain minimaliste et finitions côtelées haut de gamme.</p>', 'SKU-POL-STR-CRM', 16000, 22000, 1, 0, 240, 'mode,polo,streetwear'),
(56, 2, 'Hoodie Nike NSW Club Fleece Navy Blue', 'hoodie-nike-nsw-club-fleece-navy', 'Sweat à capuche ajusté bleu marine avec cordon de serrage.', '<p>Le confort classique de la gamme Nike Club Fleece, épuré et chaud.</p>', 'SKU-NK-HD-CLUB-NVY', 39000, 49000, 1, 1, 670, 'nike,hoodie,sport,mode'),

-- ------------------------------------------------------------
-- CATÉGORIE 3 : MAISON & JARDIN (Actuellement vide, sans produits spécifiques)
-- ------------------------------------------------------------

-- ------------------------------------------------------------
-- CATÉGORIE 4 : SPORT & LOISIRS (Inclus la gourde isotherme ID 37)
-- ------------------------------------------------------------
(24, 4, 'Casquette New Era 9FORTY NBA Officielle', 'casquette-new-era-9forty-nba', 'Casquette noire ajustable avec logo NBA brodé.', '<p>Modèle authentique New Era 9FORTY.</p>', 'SKU-NE-9FORTY-NBA', 18000, 25000, 1, 1, 95, 'newera,casquette,nba,sport'),
(25, 4, 'Ballon de Basket Wilson NBA DRV Pro Blue', 'ballon-basket-wilson-nba-drv-pro', 'Ballon extérieur haute performance au design palmiers.', '<p>Revêtement durable pour terrains extérieurs.</p>', 'SKU-WIL-NBA-DRVPRO', 25000, 35000, 1, 1, 620, 'wilson,nba,ballon,basket'),
(26, 4, 'Ballon de Basket Jordan Elephant Print Gold', 'ballon-basket-jordan-elephant-gold', 'Édition spéciale avec motif Jordan Elephant.', '<p>Ballon affichant fièrement le Jumpman.</p>', 'SKU-JD-BAL-ELPH-GLD', 35000, 45000, 1, 1, 630, 'jordan,jumpman,basket,ballon'),
(27, 4, 'Nike Air Max 90 Golf White & Blue', 'nike-max-90-golf-white-blue', 'L''icône de la rue réinventée pour le parcours.', '<p>Design fidèle à l''Air Max 90 d''origine.</p>', 'SKU-NK-AM90-GFLB', 85000, 105000, 1, 1, 380, 'nike,airmax,sneakers,sport'),
(28, 4, 'Air Jordan 1 Mid Slate Powder Blue', 'air-jordan-1-mid-slate-blue', 'Sneakers mi-haute en cuir et suède bleu.', '<p>Un coloris exclusif alliant textures en daim et cuir.</p>', 'SKU-JD-AJ1-MID-SLT', 95000, 120000, 1, 1, 450, 'jordan,aj1,sneakers,sport'),
(33, 4, 'Baskets Urban Retro Court-Side', 'baskets-urban-retro-court-side', 'Sneakers basses blanches et détails noirs d''inspiration rétro.', '<p>Semelle cuvette adhérente et look épuré.</p>', 'SKU-SNK-URB-RET', 38000, 48000, 1, 1, 410, 'mode,sneakers,shoes'),
(34, 4, 'Sweat Crewneck Varsity Athletic', 'sweat-crewneck-varsity-athletic', 'Sweatshirt col rond gris chiné style universitaire.', '<p>Molleton doux et lettrage brodé.</p>', 'SKU-SWT-VAR-GRY', 25000, 32000, 1, 0, 520, 'mode,sweat,crewneck'),
(35, 4, 'Casquette Street-Shield Waterproof', 'casquette-street-shield-waterproof', 'Casquette technique noire à séchage rapide.', '<p>Idéale pour les sorties outdoor et le sport.</p>', 'SKU-CAS-TEC-BLK', 12000, 15000, 1, 0, 85, 'casquette,sport,tech'),
(36, 4, 'Chaussettes Crew-Sport Pack de 3', 'chaussettes-crew-sport-pack-3', 'Chaussettes de sport mi-hautes blanches côtelées.', '<p>Amorti renforcé au talon et à la pointe.</p>', 'SKU-CHS-PAC-WHT', 4500, 6000, 1, 0, 120, 'sport,accessoire,pack'),
(37, 4, 'Gourde Isotherme Hydro-Flow 1L', 'gourde-isotherme-hydro-flow-1l', 'Gourde en acier inoxydable double paroi.', '<p>Garde le frais pendant 24h et le chaud pendant 12h.</p>', 'SKU-GOU-HYD-SLV', 9500, 13000, 1, 1, 460, 'maison,sport,gourde'),
(38, 4, 'Ensemble de Sport Pro-Fit Carbon', 'ensemble-sport-pro-fit-carbon', 'Ensemble technique respirant t-shirt et short assorti.', '<p>Optimisé pour l''évacuation de la transpiration.</p>', 'SKU-SPO-SET-CARB', 28000, 35000, 1, 1, 450, 'sport,ensemble,fitness'),
(45, 4, 'Baskets Performance Air-Run All-White', 'baskets-perf-air-run-white', 'Chaussures de course légères avec amorti dynamique.', '<p>Semelle intermédiaire technologique offrant un excellent retour.</p>', 'SKU-SNK-RUN-WHT', 45000, 58000, 1, 1, 390, 'sport,shoes,running,sneakers'),
(46, 4, 'Baskets Court-Style Off-White Heritage', 'baskets-court-off-white', 'Sneakers basses couleur blanc cassé au design minimaliste.', '<p>Tige en cuir souple et détails soignés.</p>', 'SKU-SNK-COU-OFF', 42000, 52000, 1, 0, 420, 'mode,shoes,sneakers'),
(50, 4, 'Air Jordan 4 Retro Fire Red', 'air-jordan-4-retro-fire-red', 'L''iconique silhouette AJ4 parée de ses accents rouges mythiques.', '<p>Cuir premium blanc, mesh noir et détails Fire Red authentiques.</p>', 'SKU-JD-AJ4-FIRED', 145000, 180000, 1, 1, 550, 'jordan,aj4,sneakers,hype'),
(51, 4, 'Short de Basket Jordan Jumpman Black & Red', 'short-basket-jordan-jumpman', 'Short de basketball léger avec logo Jumpman sur le côté.', '<p>Tissu respirant en maille pour une totale liberté de mouvement.</p>', 'SKU-JD-SHO-BASK', 18500, 25000, 1, 0, 310, 'jordan,basket,sport,short'),
(57, 4, 'Nike Air More Uptempo 96 Cool Grey', 'nike-air-more-uptempo-96-grey', 'Design rétro imposant des années 90 avec le célèbre lettrage AIR.', '<p>Amorti Max Air visible sur toute la longueur et coloris gris loup.</p>', 'SKU-NK-UPTEMPO-GRY', 125000, 155000, 1, 1, 520, 'nike,uptempo,sneakers,hype'),
(60, 4, 'Air Jordan 4 Retro Military Blue', 'air-jordan-4-retro-military-blue', 'Coloris OG historique mariant cuir blanc cassé et accents bleu militaire.', '<p>Une réédition ultra-fidèle avec les détails Neutral Grey et le logo Nike Air.</p>', 'SKU-JD-AJ4-MILBLU', 160000, 195000, 1, 1, 560, 'jordan,aj4,sneakers,military');

-- ─────────────────────────────────────────
-- TABLE : product_images (Triée par ID produit)
-- ─────────────────────────────────────────
INSERT INTO product_images (product_id, image_url, alt_text, is_primary, sort_order) VALUES
(13, 'http://localhost/ecommerce/assets/img/0b6321a4d11bc8247b46f2bff3422fc521e8c9a6.jpg', 'iPhone 14 Black Face & Back view', 1, 0),
(14, 'http://localhost/ecommerce/assets/img/674cd8fd-iphone-14-pro__450_400.jpeg', 'iPhone 14 Pro Deep Purple Screen & Back', 1, 0),
(15, 'http://localhost/ecommerce/assets/img/1444x920_amazon-remise-sur-l-ordinateur-portable-mac-book-air-2022-13-6-pouces-apple.jpeg', 'MacBook Air M2 on table', 1, 0),
(16, 'http://localhost/ecommerce/assets/img/airpods-pro-2-202409-gallery-5.jpeg', 'AirPods Pro 2 Close Up Case', 1, 0),
(16, 'http://localhost/ecommerce/assets/img/airpod-pro-2e-generation.jpg', 'AirPods Pro 2 Specifications View', 0, 1),
(17, 'http://localhost/ecommerce/assets/img/3030038_1.jpg', 'JBL Tune Matte Blue Headphone', 1, 0),
(18, 'http://localhost/ecommerce/assets/img/bleu-montre-connectee-m7-pour-les-hommes-et-les-fe.jpg', 'Smart Band M7 Blue Strap', 1, 0),
(19, 'http://localhost/ecommerce/assets/img/IMG-20241016-WA0136.jpg', 'Wireless Earbuds Black TWS', 1, 0),
(19, 'http://localhost/ecommerce/assets/img/IMG-20241015-WA0132.jpg', 'Wireless Headset Ergonomic Fold', 0, 1),
(20, 'http://localhost/ecommerce/assets/img/blue-nba-team-31-75th-anniversary-courtside-fleece-half-zip-hoodie_pi4382000_ff_4382861-42202ed1ee92fc1fcabe_full.jpg', 'NBA Hoodie Courtside 75th Anniversary', 1, 0),
(21, 'http://localhost/ecommerce/assets/img/IMG-20241005-WA0164.jpg', 'Streetwear Graphic Black T-shirt', 1, 0),
(22, 'http://localhost/ecommerce/assets/img/IMG-20241022-WA0047.jpg', 'Metallic Link Chain Bracelet', 1, 0),
(23, 'http://localhost/ecommerce/assets/img/IMG-20241023-WA0051.jpg', 'Comfort Black Sandal Slides', 1, 0),
(24, 'http://localhost/ecommerce/assets/img/5c5d7c9f279398723cce23533ee340cc_675x.progressive.jpg', 'New Era 9FORTY NBA Cap Black', 1, 0),
(25, 'http://localhost/ecommerce/assets/img/74D17B96_1.jpg', 'Wilson NBA DRV Pro Basketball Blue Palm', 1, 0),
(26, 'http://localhost/ecommerce/assets/img/81k3xXTdNWL._AC_UF1000,1000_QL80_.jpg', 'Jordan Elephant Print Gold Basketball', 1, 0),
(27, 'http://localhost/ecommerce/assets/img/417tVcKOLmL._AC_UY780_.jpg', 'Nike Air Max 90 Golf White Blue Sneaker', 1, 0),
(28, 'http://localhost/ecommerce/assets/img/air-jordan-1-mid-slate-powder-blue-2.jpg', 'Air Jordan 1 Mid Slate Powder Blue Profile', 1, 0),
(28, 'http://localhost/ecommerce/assets/img/IMG-20241005-WA0156.jpg', 'Air Jordan 1 Mid Alternate View', 0, 1),
(29, 'http://localhost/ecommerce/assets/img/IMG-20241027-WA0281.jpg', 'Onyx Protection Case View', 1, 0),
(30, 'http://localhost/ecommerce/assets/img/IMG-20241027-WA0282.jpg', 'Classic Denim Jacket Outwear', 1, 0),
(31, 'http://localhost/ecommerce/assets/img/IMG-20241028-WA0063.jpg', 'Minimalist White Cotton Tee', 1, 0),
(32, 'http://localhost/ecommerce/assets/img/IMG-20241028-WA0065.jpg', 'Beige Cargo Utility Shorts', 1, 0),
(33, 'http://localhost/ecommerce/assets/img/IMG-20241028-WA0072.jpg', 'Retro Urban White Sneakers', 1, 0),
(34, 'http://localhost/ecommerce/assets/img/IMG-20241028-WA0074.jpg', 'Varsity Athletics Grey Crewneck', 1, 0),
(35, 'http://localhost/ecommerce/assets/img/IMG-20241028-WA0112.jpg', 'Waterproof Tech Black Cap', 1, 0),
(36, 'http://localhost/ecommerce/assets/img/IMG-20241102-WA0007.jpg', 'Crew Sport White Socks Pack', 1, 0),
(37, 'http://localhost/ecommerce/assets/img/IMG-20241103-WA0306.jpg', 'Hydro-Flow Stainless Thermos', 1, 0),
(38, 'http://localhost/ecommerce/assets/img/IMG-20241103-WA0313.jpg', 'Pro-Fit Carbon Sport Set', 1, 0),
(39, 'http://localhost/ecommerce/assets/img/IMG-20241106-WA0159.jpg', 'Alpha Shield Cream Windbreaker', 1, 0),
(40, 'http://localhost/ecommerce/assets/img/IMG-20241106-WA0161.jpg', 'Casual Classic White Polo', 1, 0),
(41, 'http://localhost/ecommerce/assets/img/IMG-20241110-WA0035.jpg', 'Premium Desktop Aluminum Smartphone Stand', 1, 0),
(42, 'http://localhost/ecommerce/assets/img/IMG-20241123-WA0166.jpg', 'Vintage Legend Graphic Beige Tee', 1, 0),
(43, 'http://localhost/ecommerce/assets/img/IMG-20241124-WA0170.jpg', 'Streetwear Olive Cargo Pants', 1, 0),
(44, 'http://localhost/ecommerce/assets/img/IMG-20241126-WA0069.jpg', 'Grey Lounge Jersey Fleece Shorts', 1, 0),
(45, 'http://localhost/ecommerce/assets/img/IMG-20250218-WA0046.jpg', 'Performance Air-Run White Shoes', 1, 0),
(46, 'http://localhost/ecommerce/assets/img/IMG-20250218-WA0050.jpg', 'Off-White Heritage Court Sneakers', 1, 0),
(47, 'http://localhost/ecommerce/assets/img/IMG-20250227-WA0270.jpg', 'Urban Typography Beige Tee Back View', 1, 0),
(48, 'http://localhost/ecommerce/assets/img/IMG-20250227-WA0273.jpg', 'Utility Pocket Black Shorts', 1, 0),
(49, 'http://localhost/ecommerce/assets/img/JBL-720BT-Mauve1b.jpg', 'JBL 720BT Over-Ear Mauve Wireless Headphone', 1, 0),
(50, 'http://localhost/ecommerce/assets/img/jordan4firered2.jpg', 'Air Jordan 4 Retro Fire Red Sneaker Profile', 1, 0),
(51, 'http://localhost/ecommerce/assets/img/jordan_j0002645-026_mag4194920_1.jpg', 'Jordan Jumpman Black Red Mesh Basket Shorts', 1, 0),
(52, 'http://localhost/ecommerce/assets/img/lenovo-tab-p12.jpg', 'Lenovo Tab P12 Tablet Display with Stylus', 1, 0),
(53, 'http://localhost/ecommerce/assets/img/MIL+MNK+CLUB+HDY+PO+N&N.jpeg', 'Nike Sportswear Club Fleece Hoodie Black', 1, 0),
(54, 'http://localhost/ecommerce/assets/img/MjAyMzEwMjYwMjNjNDhmMDMwM2FmYWVlYmIxMTI2NDM3Mjg2ZDU.jpeg', 'Streetwear Signature Cream Polo Shirt', 1, 0),
(55, 'http://localhost/ecommerce/assets/img/montre-connectee-m6-pour-hommes-et-femmes-bracele.jpg', 'Smart Fitness Band M6 Black Tracker', 1, 0),
(56, 'http://localhost/ecommerce/assets/img/N31+MNK+CLUB+HDY+PO.jpeg', 'Nike NSW Club Fleece Hoodie Navy Blue', 1, 0),
(57, 'http://localhost/ecommerce/assets/img/nike---air-more-uptempo-´96-gris-28266-4.jpg', 'Nike Air More Uptempo 96 Cool Grey Sneakers', 1, 0),
(58, 'http://localhost/ecommerce/assets/img/pc-complet-ordinateur-bureautique-dell-core2duo-25.jpg', 'Dell OptiPlex Desktop Full Pack Office Computer', 1, 0),
(59, 'http://localhost/ecommerce/assets/img/T10-JBL-Casque-Audio-JBL-Bluetooth.jpg', 'JBL Tune T10 Bluetooth Wireless Headphone White', 1, 0),
(60, 'http://localhost/ecommerce/assets/img/zapatilla-jordan-air-jordan-4-retro-industrial-blue-off-white-military-blue-neutral-grey-0.webp', 'Air Jordan 4 Retro Military Blue Sneaker Profile', 1, 0);

-- Stocks ordonnés par ID produit (13 à 60)
INSERT INTO stock (product_id, quantity, reserved_quantity, low_stock_threshold, version) VALUES
(13, 15, 0, 3, 0), (14, 10, 0, 2, 0), (15, 7,  0, 2, 0), (16, 50, 0, 10,0),
(17, 25, 0, 5, 0), (18, 40, 0, 8, 0), (19, 30, 0, 5, 0), (20, 20, 0, 4, 0),
(21, 45, 0, 10,0), (22, 100,0, 15,0), (23, 60, 0, 10,0), (24, 35, 0, 5, 0),
(25, 18, 0, 4, 0), (26, 12, 0, 3, 0), (27, 14, 0, 3, 0), (28, 9,  0, 2, 0),
(29, 30, 0, 5, 0), (30, 15, 0, 3, 0), (31, 50, 0, 10,0), (32, 25, 0, 5, 0),
(33, 14, 0, 3, 0), (34, 22, 0, 4, 0), (35, 40, 0, 5, 0), (36, 120,0, 15,0),
(37, 28, 0, 5, 0), (38, 25, 0, 5, 0), (39, 18, 0, 4, 0), (40, 35, 0, 6, 0),
(41, 60, 0, 10,0), (42, 45, 0, 8, 0), (43, 20, 0, 4, 0), (44, 40, 0, 8, 0),
(45, 15, 0, 3, 0), (46, 12, 0, 3, 0), (47, 40, 0, 8, 0), (48, 35, 0, 5, 0),
(49, 15, 0, 3, 0), (50, 8,  0, 2, 0), (51, 25, 0, 5, 0), (52, 11, 0, 2, 0),
(53, 30, 0, 6, 0), (54, 22, 0, 4, 0), (55, 65, 0, 10,0), (56, 25, 0, 5, 0), 
(57, 12, 0, 3, 0), (58, 8,  0, 2, 0), (59, 30, 0, 6, 0), (60, 10, 0, 2, 0);

-- Adresses de livraison
INSERT INTO addresses (user_id, label, first_name, last_name, address1, city, zip, country, phone, is_default) VALUES
(3, 'Domicile', 'Fatou', 'Coulibaly', 'Badalabougou, Rue 140', 'Bamako', 'BP 220', 'Mali', '+223 75 44 55 66', 1),
(4, 'Bureau',    'Moussa', 'Traoré',   'ACI 2000, Avenue du Mali', 'Bamako', 'BP 110', 'Mali', '+223 66 12 34 56', 1);

-- Commandes de démonstration
INSERT INTO orders (user_id, order_number, status, subtotal_cents, shipping_cents, tax_cents, total_cents, currency, payment_method, payment_reference, delivery_confirmed_at, shipping_first_name, shipping_last_name, shipping_address1, shipping_city, shipping_zip, shipping_country, shipping_phone) VALUES
(3, 'ORD-2026-0001', 'delivered', 78000000, 0, 0, 78000000, 'XOF', 'cash_on_delivery', 'REF-ML-2026-789456', '2026-03-15 10:23:00', 'Fatou', 'Coulibaly', 'Badalabougou, Rue 140', 'Bamako', 'BP 220', 'Mali', '+223 75 44 55 66');
