-- Eneba-style marketplace schema (SQLite)
-- Money is ALWAYS stored as integer cents. Floats and money do not mix (0.1 + 0.2 != 0.3).

PRAGMA foreign_keys = ON;

CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    email         TEXT NOT NULL UNIQUE COLLATE NOCASE,
    name          TEXT NOT NULL,
    password_hash TEXT NOT NULL,                       -- password_hash() output, never plain text
    created_at    TEXT NOT NULL DEFAULT (datetime('now'))
);

-- A product is the "thing" (a game / gift card / subscription). It has no price of its own:
-- the price lives on offers, because that is how a marketplace works.
CREATE TABLE products (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    slug         TEXT NOT NULL UNIQUE,
    title        TEXT NOT NULL,
    title_norm   TEXT NOT NULL,                        -- lowercase, accent-free, for search
    description  TEXT NOT NULL,
    platform     TEXT NOT NULL,                        -- Steam, PlayStation, Xbox, ...
    genre        TEXT NOT NULL,
    publisher    TEXT NOT NULL,
    release_year INTEGER NOT NULL,
    rating       REAL NOT NULL,                        -- 0..5
    cover_hue    INTEGER NOT NULL,                     -- 0..359, frontend paints a cover from this
    sales_count  INTEGER NOT NULL DEFAULT 0,           -- feeds the "Best sellers" block
    created_at   TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX idx_products_platform ON products(platform);

CREATE TABLE sellers (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT NOT NULL UNIQUE,
    rating        REAL NOT NULL,                       -- 0..5
    sales_count   INTEGER NOT NULL,
    response_mins INTEGER NOT NULL                     -- avg delivery time shown on offer
);

-- An offer = one seller selling one product, in one region, at one price.
-- Region is on the OFFER (not the product) because a key is region-locked, and sellers differ.
CREATE TABLE offers (
    id                   INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id           INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    seller_id            INTEGER NOT NULL REFERENCES sellers(id),
    region               TEXT NOT NULL,                -- GLOBAL, EUROPE, NORTH AMERICA, ...
    price_cents          INTEGER NOT NULL CHECK (price_cents > 0),
    original_price_cents INTEGER NOT NULL,             -- > price_cents means "on sale" (Deals block)
    UNIQUE (product_id, seller_id, region)
);
CREATE INDEX idx_offers_product ON offers(product_id);
CREATE INDEX idx_offers_region  ON offers(region);

-- Inventory: one row per digital key. Stock = count of unsold keys.
-- Selling a key = setting order_item_id, inside a transaction, so two buyers can never get the same key.
CREATE TABLE game_keys (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    offer_id      INTEGER NOT NULL REFERENCES offers(id) ON DELETE CASCADE,
    key_code      TEXT NOT NULL,
    order_item_id INTEGER UNIQUE REFERENCES order_items(id)   -- NULL = still for sale
);
CREATE INDEX idx_keys_offer_unsold ON game_keys(offer_id) WHERE order_item_id IS NULL;

CREATE TABLE orders (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL REFERENCES users(id),
    total_cents INTEGER NOT NULL,
    status      TEXT NOT NULL CHECK (status IN ('paid', 'failed')),
    payment_ref TEXT,
    created_at  TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX idx_orders_user ON orders(user_id);

-- Price is copied into the order item: later price changes must never rewrite history.
CREATE TABLE order_items (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id    INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    offer_id    INTEGER NOT NULL REFERENCES offers(id),
    price_cents INTEGER NOT NULL
);

-- Homepage banner block has its own table: content is data, not code.
CREATE TABLE banners (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    title      TEXT NOT NULL,
    subtitle   TEXT NOT NULL,
    cta_label  TEXT NOT NULL,
    cta_link   TEXT NOT NULL,
    hue_from   INTEGER NOT NULL,
    hue_to     INTEGER NOT NULL,
    position   INTEGER NOT NULL,
    active     INTEGER NOT NULL DEFAULT 1
);
