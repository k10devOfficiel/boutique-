-- ============================================================
-- Ta Boutique : structure de la base de données
-- Formation L3C, édition 01 Développement
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS login_attempts, stock_alerts;
DROP TABLE IF EXISTS order_status_history, order_items, orders, customers, coupons, delivery_zones,
  product_images, product_variants, products, categories, settings, users;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- Comptes de l'espace vendeur
-- ------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom           VARCHAR(80)  NOT NULL,
  identifiant   VARCHAR(60)  NOT NULL,
  mot_de_passe  VARCHAR(255) NOT NULL,
  derniere_connexion DATETIME NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_users_identifiant (identifiant)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Paramètres de la boutique (clé / valeur)
-- ------------------------------------------------------------
CREATE TABLE settings (
  cle    VARCHAR(60) NOT NULL,
  valeur TEXT        NULL,
  PRIMARY KEY (cle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Catégories
-- ------------------------------------------------------------
CREATE TABLE categories (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom         VARCHAR(80)  NOT NULL,
  slug        VARCHAR(90)  NOT NULL,
  description VARCHAR(255) NULL,
  ordre       INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uk_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Produits (RG1 : un produit appartient à une seule catégorie)
-- ------------------------------------------------------------
CREATE TABLE products (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED NOT NULL,
  nom         VARCHAR(140) NOT NULL,
  slug        VARCHAR(160) NOT NULL,
  description TEXT         NULL,
  prix        INT UNSIGNED NOT NULL,           -- RG8 : FCFA, sans décimales
  prix_promo  INT UNSIGNED NULL,               -- prix barré si renseigné
  en_vedette  TINYINT(1)   NOT NULL DEFAULT 0,
  actif       TINYINT(1)   NOT NULL DEFAULT 1, -- 0 = masqué de la boutique
  vues        INT UNSIGNED NOT NULL DEFAULT 0,
  vitrine_image   VARCHAR(120) NULL,          -- photo détourée (fond transparent) pour l'accueil
  vitrine_couleur CHAR(7)      NULL,          -- couleur du fond de la vitrine, ex. #4A2213
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_products_slug (slug),
  KEY idx_products_category (category_id),
  KEY idx_products_actif (actif, created_at),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id)
    REFERENCES categories (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Variantes : une ligne par taille et couleur, avec son stock
-- ------------------------------------------------------------
CREATE TABLE product_variants (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  taille     VARCHAR(30)  NOT NULL,
  couleur    VARCHAR(40)  NOT NULL DEFAULT '',
  stock      INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uk_variant (product_id, taille, couleur),
  CONSTRAINT fk_variants_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Photos (RG2 : la première est la principale)
-- ------------------------------------------------------------
CREATE TABLE product_images (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  fichier    VARCHAR(120) NOT NULL,
  ordre      INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_images_product (product_id, ordre),
  CONSTRAINT fk_images_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Zones de livraison et leurs frais
-- ------------------------------------------------------------
CREATE TABLE delivery_zones (
  id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom    VARCHAR(80)  NOT NULL,
  frais  INT UNSIGNED NOT NULL DEFAULT 0,
  delai  VARCHAR(60)  NULL,
  actif  TINYINT(1)   NOT NULL DEFAULT 1,
  ordre  INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Codes promo
-- ------------------------------------------------------------
CREATE TABLE coupons (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code             VARCHAR(40)  NOT NULL,
  type             ENUM('pourcentage','montant') NOT NULL DEFAULT 'pourcentage',
  valeur           INT UNSIGNED NOT NULL,
  minimum          INT UNSIGNED NOT NULL DEFAULT 0,
  date_fin         DATE         NULL,
  max_utilisations INT UNSIGNED NULL,
  utilisations     INT UNSIGNED NOT NULL DEFAULT 0,
  actif            TINYINT(1)   NOT NULL DEFAULT 1,
  created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_coupons_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Comptes clients : connexion par numéro de téléphone + mot de passe.
-- Le client retrouve ses commandes, ses reçus et ses informations de livraison.
-- ------------------------------------------------------------
CREATE TABLE customers (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom          VARCHAR(120) NOT NULL,
  telephone    VARCHAR(20)  NOT NULL,           -- chiffres uniquement, ex. 0711223344
  mot_de_passe VARCHAR(255) NOT NULL,
  zone_id      INT UNSIGNED NULL,
  adresse      VARCHAR(255) NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  derniere_connexion DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_customers_telephone (telephone),
  CONSTRAINT fk_customers_zone FOREIGN KEY (zone_id)
    REFERENCES delivery_zones (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Commandes (envoyées sur WhatsApp, suivies dans l'espace vendeur)
-- Statuts : nouvelle, confirmee, expediee, livree, annulee
-- Le chiffre d'affaires compte les commandes confirmées, expédiées et livrées.
-- ------------------------------------------------------------
CREATE TABLE orders (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reference       VARCHAR(20)  NOT NULL,
  customer_id     INT UNSIGNED NULL,
  client_nom      VARCHAR(120) NOT NULL,
  client_tel      VARCHAR(30)  NOT NULL,
  mode_livraison  ENUM('livraison','retrait') NOT NULL DEFAULT 'livraison',
  zone_id         INT UNSIGNED NULL,
  zone_nom        VARCHAR(80)  NULL,
  adresse         VARCHAR(255) NULL,
  note            VARCHAR(500) NULL,
  sous_total      INT UNSIGNED NOT NULL,
  remise          INT UNSIGNED NOT NULL DEFAULT 0,
  frais_livraison INT UNSIGNED NOT NULL DEFAULT 0,
  total           INT UNSIGNED NOT NULL,
  coupon_code     VARCHAR(40)  NULL,
  statut          ENUM('nouvelle','confirmee','expediee','livree','annulee') NOT NULL DEFAULT 'nouvelle',
  -- Reçu de paiement : numéroté uniquement quand la commande est livrée et payée
  recu_numero     VARCHAR(20)  NULL,
  mode_paiement   VARCHAR(30)  NULL,
  paye_le         DATETIME     NULL,
  livreur_token   CHAR(32)     NULL,      -- lien secret envoyé au livreur
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_orders_reference (reference),
  UNIQUE KEY uk_orders_recu (recu_numero),
  UNIQUE KEY uk_orders_livreur (livreur_token),
  KEY idx_orders_customer (customer_id),
  KEY idx_orders_statut (statut, created_at),
  KEY idx_orders_created (created_at),
  KEY idx_orders_tel (client_tel),
  CONSTRAINT fk_orders_zone FOREIGN KEY (zone_id)
    REFERENCES delivery_zones (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id)
    REFERENCES customers (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id      INT UNSIGNED NOT NULL,
  product_id    INT UNSIGNED NULL,
  variant_id    INT UNSIGNED NULL,
  nom           VARCHAR(140) NOT NULL,
  taille        VARCHAR(30)  NOT NULL,
  couleur       VARCHAR(40)  NOT NULL DEFAULT '',
  prix_unitaire INT UNSIGNED NOT NULL,
  quantite      INT UNSIGNED NOT NULL,
  total         INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_items_order (order_id),
  KEY idx_items_product (product_id),
  CONSTRAINT fk_items_order FOREIGN KEY (order_id)
    REFERENCES orders (id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_items_variant FOREIGN KEY (variant_id)
    REFERENCES product_variants (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_status_history (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id   INT UNSIGNED NOT NULL,
  statut     VARCHAR(20)  NOT NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_history_order (order_id),
  CONSTRAINT fk_history_order FOREIGN KEY (order_id)
    REFERENCES orders (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Essais de connexion ratés : freine les attaques par force brute
-- (par numéro ou identifiant, et par adresse IP), même si l'attaquant efface ses cookies.
CREATE TABLE login_attempts (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cle        VARCHAR(140) NOT NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_attempts_cle (cle, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- « Préviens-moi au retour » : un client attend une taille épuisée.
-- Quand le stock revient, l'alerte apparaît toute seule dans « À faire » du tableau de bord.
CREATE TABLE stock_alerts (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  variant_id  INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  notified_at DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_alert (variant_id, customer_id),
  CONSTRAINT fk_alert_variant FOREIGN KEY (variant_id) REFERENCES product_variants (id) ON DELETE CASCADE,
  CONSTRAINT fk_alert_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
