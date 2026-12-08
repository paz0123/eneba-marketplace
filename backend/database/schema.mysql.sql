-- Eneba-style marketplace schema, MySQL 5.7+/8 and MariaDB 10.3+ (XAMPP).
-- Money is ALWAYS integer cents. Floats and money do not mix (0.1 + 0.2 != 0.3).
-- Statements are separated by ";" at end of line (bin/seed.php splits on that).

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS game_keys;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS offers;
DROP TABLE IF EXISTS sellers;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS banners;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(190) NOT NULL UNIQUE,          -- utf8mb4_unicode_ci = case-insensitive uniqueness
    name          VARCHAR(80)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,                  -- password_hash() output, never plain text
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A product is the "thing" (a game / gift card / subscription). It has no price of its own:
-- the price lives on offers, because that is how a marketplace works.
CREATE TABLE products (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    slug         VARCHAR(190) NOT NULL UNIQUE,
    title        VARCHAR(190) NOT NULL,
    title_norm   VARCHAR(190) NOT NULL,                   -- lowercase, accent-free, used by search
    description  TEXT         NOT NULL,
    platform     VARCHAR(40)  NOT NULL,
    genre        VARCHAR(60)  NOT NULL,
    publisher    VARCHAR(80)  NOT NULL,
    release_year SMALLINT     NOT NULL,
    rating       DECIMAL(2,1) NOT NULL,                   -- 0.0 .. 5.0
    cover_hue    SMALLINT     NOT NULL,                   -- 0..359, frontend paints a cover from this
    sales_count  INT UNSIGNED NOT NULL DEFAULT 0,         -- feeds the "Best sellers" block
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_products_platform (platform),
    KEY idx_products_genre (genre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sellers (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(80)  NOT NULL UNIQUE,
    rating        DECIMAL(2,1) NOT NULL,
    sales_count   INT UNSIGNED NOT NULL,
    response_mins SMALLINT     NOT NULL                    -- average delivery time shown on the offer
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- An offer = one seller selling one product, in one region, at one price.
-- Region is on the OFFER (not the product) because a key is region-locked and sellers differ.
CREATE TABLE offers (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    product_id           INT UNSIGNED NOT NULL,
    seller_id            INT UNSIGNED NOT NULL,
    region               VARCHAR(30)  NOT NULL,           -- GLOBAL, EUROPE, NORTH AMERICA, ...
    price_cents          INT UNSIGNED NOT NULL,
    original_price_cents INT UNSIGNED NOT NULL,           -- > price_cents means "on sale" (Deals block)
    UNIQUE KEY uq_offer (product_id, seller_id, region),
    KEY idx_offers_region (region),
    CONSTRAINT fk_offers_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_offers_seller  FOREIGN KEY (seller_id)  REFERENCES sellers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    total_cents INT UNSIGNED NOT NULL,
    status      VARCHAR(10)  NOT NULL DEFAULT 'paid',
    payment_ref VARCHAR(60)  NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_orders_user (user_id),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per purchased unit (each unit gets its own key). Price is COPIED here so later price
-- changes never rewrite history.
CREATE TABLE order_items (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    order_id    INT UNSIGNED NOT NULL,
    offer_id    INT UNSIGNED NOT NULL,
    price_cents INT UNSIGNED NOT NULL,
    KEY idx_items_order (order_id),
    CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_items_offer FOREIGN KEY (offer_id) REFERENCES offers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inventory: one row per digital key. Stock = count of unsold keys (order_item_id IS NULL).
-- UNIQUE(order_item_id) guarantees one key can never be attached to two purchases.
CREATE TABLE game_keys (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    offer_id      INT UNSIGNED NOT NULL,
    key_code      VARCHAR(60)  NOT NULL,
    order_item_id INT UNSIGNED NULL UNIQUE,
    KEY idx_keys_offer (offer_id, order_item_id),
    CONSTRAINT fk_keys_offer FOREIGN KEY (offer_id)      REFERENCES offers(id) ON DELETE CASCADE,
    CONSTRAINT fk_keys_item  FOREIGN KEY (order_item_id) REFERENCES order_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Homepage banner block: content is data, not code.
CREATE TABLE banners (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title     VARCHAR(120) NOT NULL,
    subtitle  VARCHAR(255) NOT NULL,
    cta_label VARCHAR(40)  NOT NULL,
    cta_link  VARCHAR(190) NOT NULL,
    hue_from  SMALLINT     NOT NULL,
    hue_to    SMALLINT     NOT NULL,
    position  SMALLINT     NOT NULL,
    active    TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
