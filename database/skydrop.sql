-- SKYDROP: the whole database (user management: tables, then demo rows).
-- Run: php database/install.php   (or import this file in phpMyAdmin into the database skydrop_mvc)

-- ============================================================
-- TABLES
-- ============================================================

-- Module User (S1 Achref): accounts. Run by `php database/install.php`.
-- Based on the security workshop's users table (id, username, email, password, role, created_at), with the extra
-- columns SKYDROP needs. "password" holds the password_hash() result, never the password itself.
-- Other modules link to users.id with their own foreign keys (shops.owner_id, orders.customer_id, ads.advertiser_id...).

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username      VARCHAR(50)  NOT NULL,
    email         VARCHAR(150) NOT NULL,
    password      VARCHAR(255) NOT NULL,
    role          ENUM('customer', 'shop_owner', 'advertiser', 'admin') NOT NULL DEFAULT 'customer',
    full_name     VARCHAR(120) NOT NULL,
    phone         VARCHAR(20)  NULL,
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at DATETIME     NULL,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0, -- set when an admin gives a new password
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Failed logins (security: password guessing). 5 failures on one email within 15 minutes block that email for 15 minutes.
CREATE TABLE IF NOT EXISTS login_attempts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email        VARCHAR(150) NOT NULL,
    ip_address   VARCHAR(45)  NOT NULL DEFAULT '',
    attempted_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_login_attempts_email (email, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Delivery types, vehicles and addresses (S6 Hedi)
-- A delivery type (Drone, Smart electric car): what it can carry, how far, and its price.
CREATE TABLE IF NOT EXISTS delivery_types (
    id               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    name             VARCHAR(60)   NOT NULL,
    kind             ENUM('drone','electric_car') NOT NULL,
    max_weight_grams INT UNSIGNED  NOT NULL,
    max_distance_km  DECIMAL(6,2)  NOT NULL,
    base_fee         DECIMAL(10,3) NOT NULL,
    fee_per_km       DECIMAL(10,3) NOT NULL,
    is_active        TINYINT(1)    NOT NULL DEFAULT 1,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_delivery_types_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A vehicle of the fleet (D-01, C-01...). type_id links it to its delivery type (the JOIN of the vehicles list).
CREATE TABLE IF NOT EXISTS vehicles (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type_id         INT UNSIGNED NOT NULL,
    code            VARCHAR(12)  NOT NULL,
    status          ENUM('idle','busy','maintenance') NOT NULL DEFAULT 'idle',
    battery_percent TINYINT UNSIGNED NOT NULL DEFAULT 100,
    base_name       VARCHAR(60)  NOT NULL,
    base_lat        DECIMAL(9,6) NOT NULL,
    base_lng        DECIMAL(9,6) NOT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vehicles_code (code),
    KEY idx_vehicles_type (type_id),
    CONSTRAINT fk_vehicles_type FOREIGN KEY (type_id) REFERENCES delivery_types (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- An address of a customer (at most 5, exactly one default). Deleting the account deletes its addresses.
CREATE TABLE IF NOT EXISTS addresses (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    label      VARCHAR(40)  NOT NULL,
    street     VARCHAR(120) NOT NULL,
    city       VARCHAR(60)  NOT NULL,
    lat        DECIMAL(9,6) NOT NULL,
    lng        DECIMAL(9,6) NOT NULL,
    is_default TINYINT(1)   NOT NULL DEFAULT 0,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_addresses_user (user_id),
    CONSTRAINT fk_addresses_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Shops and plan tiers (S2 Mili)
-- shop_plans: the tiers a shop can choose. rank_weight orders the front list (higher = shown first).
CREATE TABLE IF NOT EXISTS shop_plans (
    id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    name          VARCHAR(40)   NOT NULL,
    monthly_price DECIMAL(10,3) NOT NULL DEFAULT 0.000,
    rank_weight   INT           NOT NULL DEFAULT 1,
    max_products  INT           NOT NULL DEFAULT 20,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1,
    created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_shop_plans_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- shops: one shop per owner (uq_shops_owner), linked to its plan (shops.plan_id -> shop_plans.id).
-- A new shop is 'pending' and appears in the front office only once an admin approves it.
-- Its opening hours are in shop_hours (one row per open day).
CREATE TABLE IF NOT EXISTS shops (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    owner_id    INT UNSIGNED  NOT NULL,
    plan_id     INT UNSIGNED  NOT NULL,
    name        VARCHAR(80)   NOT NULL,
    description VARCHAR(500)  NULL,
    address     VARCHAR(160)  NULL,
    phone       VARCHAR(20)   NULL,
    logo        VARCHAR(100)  NULL,
    lat         DECIMAL(9,6)  NULL,
    lng         DECIMAL(9,6)  NULL,
    status      ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    review_note VARCHAR(255)  NULL,
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_shops_name (name),
    UNIQUE KEY uq_shops_owner (owner_id),
    KEY idx_shops_status (status),
    CONSTRAINT fk_shops_owner FOREIGN KEY (owner_id) REFERENCES users (id),
    CONSTRAINT fk_shops_plan FOREIGN KEY (plan_id) REFERENCES shop_plans (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- logo: file name of the shop's logo in uploads/shops/ (never committed). This line adds the column to a database
-- installed before the logos existed (MariaDB / XAMPP).
ALTER TABLE shops ADD COLUMN IF NOT EXISTS logo VARCHAR(100) NULL AFTER phone;

-- shop_hours: the hours of each open day of a shop (one-to-many: shops.id -> shop_hours.shop_id).
-- day: 1 = Monday ... 7 = Sunday, as WEEKDAY(date) + 1 in MySQL. A day without a row is a closed day.
-- The rows go with their shop (ON DELETE CASCADE); MariaDB checks the day and that closing is after opening.
CREATE TABLE IF NOT EXISTS shop_hours (
    shop_id   INT UNSIGNED     NOT NULL,
    day       TINYINT UNSIGNED NOT NULL,
    opens_at  TIME             NOT NULL,
    closes_at TIME             NOT NULL,
    PRIMARY KEY (shop_id, day),
    CONSTRAINT fk_shop_hours_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE,
    CONSTRAINT chk_shop_hours_day CHECK (day BETWEEN 1 AND 7),
    CONSTRAINT chk_shop_hours_order CHECK (closes_at > opens_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The hours used to be one opens_at / closes_at for every day: this removes them from a database installed before.
ALTER TABLE shops DROP COLUMN IF EXISTS opens_at, DROP COLUMN IF EXISTS closes_at;

-- Products and categories (S3 Islem)
-- categories: the product families (Groceries, Dairy...). An inactive category is not offered in the product form.
CREATE TABLE IF NOT EXISTS categories (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(60)  NOT NULL,
    description VARCHAR(255) NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- products: one product of one shop (products.shop_id -> shops.id) in one category (products.category_id -> categories.id).
-- ON DELETE RESTRICT on the category: MySQL itself refuses to delete a category that still has products.
CREATE TABLE IF NOT EXISTS products (
    id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    shop_id      INT UNSIGNED  NOT NULL,
    category_id  INT UNSIGNED  NOT NULL,
    name         VARCHAR(120)  NOT NULL,
    description  VARCHAR(1000) NULL,
    price        DECIMAL(10,3) NOT NULL,
    stock        INT           NOT NULL DEFAULT 0,
    weight_grams INT           NOT NULL,
    is_active    TINYINT(1)    NOT NULL DEFAULT 1,
    created_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_products_shop (shop_id),
    KEY idx_products_category (category_id),
    CONSTRAINT fk_products_shop FOREIGN KEY (shop_id) REFERENCES shops (id),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- product_reviews: one review (1 to 5 stars + comment) of one customer on one product; one per product and customer.
-- is_hidden: set by an administrator (moderation); a hidden review is left out of the list and of the average.
CREATE TABLE IF NOT EXISTS product_reviews (
    id         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    product_id INT UNSIGNED     NOT NULL,
    user_id    INT UNSIGNED     NOT NULL,
    rating     TINYINT UNSIGNED NOT NULL,
    comment    VARCHAR(600)     NOT NULL DEFAULT '',
    is_hidden  TINYINT(1)       NOT NULL DEFAULT 0,
    created_at TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_product_reviews_product_user (product_id, user_id),
    KEY idx_product_reviews_user (user_id),
    CONSTRAINT fk_product_reviews_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
    CONSTRAINT fk_product_reviews_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- product_images: up to 5 photos of a product, files in uploads/products/ (never committed). position 0 = main photo,
-- shown on the product cards; the others are the thumbnails of the product page.
CREATE TABLE IF NOT EXISTS product_images (
    id         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    product_id INT UNSIGNED     NOT NULL,
    file       VARCHAR(100)     NOT NULL,
    position   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_product_images_product (product_id, position),
    CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Shop page (S3 Islem, on Mili's shops table): a wide cover photo above the logo, in uploads/shops/ like the logo.
ALTER TABLE shops ADD COLUMN IF NOT EXISTS cover VARCHAR(100) NULL AFTER logo;

-- Messages between a customer and a shop: one conversation per customer and shop; the shop owner answers.
-- messages.product_id: the product the message is about (asked from a product page), or NULL.
-- is_read: set when the OTHER side opens the conversation (unread badges).
CREATE TABLE IF NOT EXISTS conversations (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id         INT UNSIGNED NOT NULL,
    customer_id     INT UNSIGNED NOT NULL,
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_message_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_conversations_shop_customer (shop_id, customer_id),
    KEY idx_conversations_customer (customer_id, last_message_at),
    CONSTRAINT fk_conversations_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE,
    CONSTRAINT fk_conversations_customer FOREIGN KEY (customer_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
    id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    conversation_id INT UNSIGNED  NOT NULL,
    sender_id       INT UNSIGNED  NOT NULL,
    product_id      INT UNSIGNED  NULL,
    body            VARCHAR(1000) NOT NULL,
    is_read         TINYINT(1)    NOT NULL DEFAULT 0,
    created_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_messages_conversation (conversation_id, created_at),
    CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations (id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Forgotten password (S5 Karim, grid item 1.3): one reset link per row. Only the SHA-256 hash of the token is stored,
-- never the token itself. A link expires after 30 minutes and works once (used_at is set when it is used).
-- user_id is INT UNSIGNED like users.id: a foreign key needs the same type on both sides.
CREATE TABLE IF NOT EXISTS password_resets (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    token_hash CHAR(64)     NOT NULL,
    expires_at DATETIME     NOT NULL,
    used_at    DATETIME     NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_password_resets_token (token_hash),
    KEY idx_password_resets_user (user_id),
    CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- S3 Islem: activity log of the administrators' actions on accounts (who did what, to which account, when).
-- actor_id = the administrator, target_id = the account. Both become NULL when that account is deleted, so the log stays.
-- INT UNSIGNED like users.id (a foreign key needs the same type on both sides).
CREATE TABLE IF NOT EXISTS user_activity (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_id   INT UNSIGNED NULL,
    target_id  INT UNSIGNED NULL,
    action     VARCHAR(40)  NOT NULL,
    details    VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_user_activity_target (target_id),
    KEY idx_user_activity_created (created_at),
    CONSTRAINT fk_user_activity_actor FOREIGN KEY (actor_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_user_activity_target FOREIGN KEY (target_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Coupons and coupon types (S1 Achref)
-- coupon_types: what a coupon does. key_name is the fixed kind the code understands (percent, fixed amount, free
-- delivery); needs_value says whether a coupon of this kind needs a value (free delivery has none).
CREATE TABLE IF NOT EXISTS coupon_types (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    key_name    ENUM('percent','fixed','free_delivery') NOT NULL,
    name        VARCHAR(60)  NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    needs_value TINYINT(1)   NOT NULL DEFAULT 1,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_coupon_types_key (key_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- coupons: one code customers type at checkout. type_id links each coupon to its type (the JOIN of this part).
-- max_uses NULL = no total limit; per_user_limit NULL = no limit per customer.
CREATE TABLE IF NOT EXISTS coupons (
    id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    code           VARCHAR(20)   NOT NULL,
    type_id        INT UNSIGNED  NOT NULL,
    value          DECIMAL(10,3) NULL,
    min_order      DECIMAL(10,3) NOT NULL DEFAULT 0,
    starts_at      DATE          NOT NULL,
    ends_at        DATE          NOT NULL,
    max_uses       INT UNSIGNED  NULL,
    per_user_limit INT UNSIGNED  NULL DEFAULT 1,
    is_active      TINYINT(1)    NOT NULL DEFAULT 1,
    created_by     INT UNSIGNED  NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_coupons_code (code),
    KEY idx_coupons_type (type_id),
    CONSTRAINT fk_coupons_type FOREIGN KEY (type_id) REFERENCES coupon_types (id),
    CONSTRAINT fk_coupons_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- coupon_uses: one row each time a customer uses a coupon (written by the order part through CouponController::recordUse).
CREATE TABLE IF NOT EXISTS coupon_uses (
    id        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    coupon_id INT UNSIGNED  NOT NULL,
    user_id   INT UNSIGNED  NOT NULL,
    order_id  INT UNSIGNED  NULL,
    discount  DECIMAL(10,3) NOT NULL DEFAULT 0,
    used_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_coupon_uses_coupon_user (coupon_id, user_id),
    CONSTRAINT fk_coupon_uses_coupon FOREIGN KEY (coupon_id) REFERENCES coupons (id),
    CONSTRAINT fk_coupon_uses_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cart and orders (S4 Zamel): one order = one customer and one shop; its lines are in order_items (the cart itself
-- lives in the session, no table). The name and price of each product are copied into order_items when the order is
-- placed, so an old order keeps showing what was really bought even if the product changes later.
CREATE TABLE IF NOT EXISTS orders (
    id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    customer_id    INT UNSIGNED  NOT NULL,
    shop_id        INT UNSIGNED  NOT NULL,
    status         ENUM('placed', 'preparing', 'ready', 'delivered', 'cancelled') NOT NULL DEFAULT 'placed',
    subtotal       DECIMAL(10,3) NOT NULL,
    discount       DECIMAL(10,3) NOT NULL DEFAULT 0,
    total          DECIMAL(10,3) NOT NULL,
    coupon_code    VARCHAR(30)   NULL,
    payment_status ENUM('unpaid', 'paid') NOT NULL DEFAULT 'unpaid',
    note           VARCHAR(300)  NULL,
    placed_at      DATETIME      NOT NULL,
    updated_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_orders_customer (customer_id),
    KEY idx_orders_shop (shop_id, status),
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES users (id),
    CONSTRAINT fk_orders_shop FOREIGN KEY (shop_id) REFERENCES shops (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    order_id     INT UNSIGNED  NOT NULL,
    product_id   INT UNSIGNED  NOT NULL,
    product_name VARCHAR(120)  NOT NULL,
    unit_price   DECIMAL(10,3) NOT NULL,
    quantity     INT           NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_items_order (order_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DEMO DATA
-- ============================================================

-- Module User (S1 Achref): demo accounts (test values only, listed in database/test-accounts.php).
-- Password of every demo account: Skydrop2026 (stored as a password_hash() value).
-- 7 to 13: owners of the demo shops 3 to 9 of the Shop module (owner7@skydrop.test ... owner13@skydrop.test).
INSERT IGNORE INTO users (id, username, email, password, role, full_name, phone, is_active, created_at) VALUES
(1, 'admin',      'admin@skydrop.test',      '$2y$10$CEf2IyxlyZA4L5IhNZy.buVfkQPR/.hJM/SDAdXUdi3gubsHeaCp.', 'admin',      'Demo Admin',        NULL,       1, '2026-10-01 09:00:00'),
(2, 'owner',      'owner@skydrop.test',      '$2y$10$CEf2IyxlyZA4L5IhNZy.buVfkQPR/.hJM/SDAdXUdi3gubsHeaCp.', 'shop_owner', 'Demo Shop Owner',   '20123456', 1, '2026-10-12 10:30:00'),
(3, 'customer',   'customer@skydrop.test',   '$2y$10$CEf2IyxlyZA4L5IhNZy.buVfkQPR/.hJM/SDAdXUdi3gubsHeaCp.', 'customer',   'Demo Customer',     '50123456', 1, '2026-11-02 18:15:00'),
(4, 'advertiser', 'advertiser@skydrop.test', '$2y$10$CEf2IyxlyZA4L5IhNZy.buVfkQPR/.hJM/SDAdXUdi3gubsHeaCp.', 'advertiser', 'Demo Advertiser',   '70123456', 1, '2026-11-05 11:00:00'),
(5, 'owner2',     'owner2@skydrop.test',     '$2y$10$CEf2IyxlyZA4L5IhNZy.buVfkQPR/.hJM/SDAdXUdi3gubsHeaCp.', 'shop_owner', 'Second Shop Owner', NULL,       1, '2026-10-20 14:00:00'),
(6, 'blocked',    'blocked@skydrop.test',    '$2y$10$CEf2IyxlyZA4L5IhNZy.buVfkQPR/.hJM/SDAdXUdi3gubsHeaCp.', 'customer',   'Deactivated Customer', NULL,     0, '2026-11-08 09:30:00'),
(7, 'owner7', 'owner7@skydrop.test', '$2y$10$CEf2IyxlyZA4L5IhNZy.buVfkQPR/.hJM/SDAdXUdi3gubsHeaCp.', 'shop_owner', 'Owner of Boulangerie Ennasr', NULL, 1, '2026-10-10 09:00:00'),
(8, 'owner8', 'owner8@skydrop.test', '$2y$10$CEf2IyxlyZA4L5IhNZy.buVfkQPR/.hJM/SDAdXUdi3gubsHeaCp.', 'shop_owner', 'Owner of Librairie du Lac', NULL, 1, '2026-10-10 09:00:00'),
(9, 'owner9', 'owner9@skydrop.test', '$2y$10$CEf2IyxlyZA4L5IhNZy.buVfkQPR/.hJM/SDAdXUdi3gubsHeaCp.', 'shop_owner', 'Owner of Bio Market La Marsa', NULL, 1, '2026-10-10 09:00:00'),
(10, 'owner10', 'owner10@skydrop.test', '$2y$10$CEf2IyxlyZA4L5IhNZy.buVfkQPR/.hJM/SDAdXUdi3gubsHeaCp.', 'shop_owner', 'Owner of Fleurs du Bardo', NULL, 1, '2026-10-10 09:00:00'),
(11, 'owner11', 'owner11@skydrop.test', '$2y$10$CEf2IyxlyZA4L5IhNZy.buVfkQPR/.hJM/SDAdXUdi3gubsHeaCp.', 'shop_owner', 'Owner of Tech Corner', NULL, 1, '2026-10-10 09:00:00'),
(12, 'owner12', 'owner12@skydrop.test', '$2y$10$CEf2IyxlyZA4L5IhNZy.buVfkQPR/.hJM/SDAdXUdi3gubsHeaCp.', 'shop_owner', 'Owner of Pharmacie Carthage', NULL, 1, '2026-10-10 09:00:00'),
(13, 'owner13', 'owner13@skydrop.test', '$2y$10$CEf2IyxlyZA4L5IhNZy.buVfkQPR/.hJM/SDAdXUdi3gubsHeaCp.', 'shop_owner', 'Owner of Primeur Ariana', NULL, 1, '2026-10-10 09:00:00');

-- Shops and plan tiers (S2 Mili): plans 1 to 3, shop 1 (user 2, approved) and shop 2 (user 5, pending).
-- The other parts use shop 1 owned by user 2: keep these ids.
INSERT IGNORE INTO shop_plans (id, name, monthly_price, rank_weight, max_products, is_active, created_at) VALUES
(1, 'Silver',   0.000,  1, 20,  1, '2026-10-01 09:00:00'),
(2, 'Gold',     29.000, 2, 100, 1, '2026-10-01 09:00:00'),
(3, 'Platinum', 59.000, 3, 500, 1, '2026-10-01 09:00:00');

INSERT IGNORE INTO shops (id, owner_id, plan_id, name, description, address, phone, lat, lng, status, review_note, created_at) VALUES
(1, 2,  2, 'Epicerie Lac',          'Groceries, dairy and fresh bread every morning.', 'Rue du Lac Leman, Les Berges du Lac, Tunis', '71123456', 36.838100, 10.242000, 'approved', NULL, '2026-10-12 11:00:00'),
(2, 5,  1, 'Boulangerie Nour',      'Traditional bread and pastries.', 'Avenue de la Liberte, Tunis', '71654321', 36.806500, 10.181500, 'pending', NULL, '2026-10-20 14:30:00');

-- Epicerie Lac: Monday to Saturday 07:30-21:00, Sunday morning only. Boulangerie Nour: closed on Monday.
INSERT IGNORE INTO shop_hours (shop_id, day, opens_at, closes_at) VALUES
(1, 1, '07:30:00', '21:00:00'), (1, 2, '07:30:00', '21:00:00'), (1, 3, '07:30:00', '21:00:00'), (1, 4, '07:30:00', '21:00:00'),
(1, 5, '07:30:00', '21:00:00'), (1, 6, '07:30:00', '21:00:00'), (1, 7, '08:00:00', '13:00:00'),
(2, 2, '06:00:00', '20:00:00'), (2, 3, '06:00:00', '20:00:00'), (2, 4, '06:00:00', '20:00:00'),
(2, 5, '06:00:00', '20:00:00'), (2, 6, '06:00:00', '20:00:00'), (2, 7, '06:00:00', '14:00:00');

-- Products and categories (S3 Islem): 4 categories and 6 products of shop 1 (the demo shop of user 2).
-- Products 1 to 3 are used by the demo orders: keep their ids. Product 4 has a low stock, product 6 is out of stock.
INSERT IGNORE INTO categories (id, name, description, is_active, created_at) VALUES
(1, 'Groceries', 'Pasta, rice, flour, oil and other dry food.', 1, '2026-10-01 09:00:00'),
(2, 'Dairy',     'Milk, yoghurt, cheese, butter and eggs.',     1, '2026-10-01 09:00:00'),
(3, 'Bakery',    'Bread and pastries baked every morning.',     1, '2026-10-01 09:00:00'),
(4, 'Drinks',    'Water, juice and soft drinks.',               1, '2026-10-01 09:00:00');

INSERT IGNORE INTO products (id, shop_id, category_id, name, description, price, stock, weight_grams, is_active, created_at) VALUES
(1, 1, 2, 'Fresh milk 1 L',      'Pasteurised whole milk from a Tunisian dairy.', 1.350, 40, 1030, 1, '2026-10-13 08:00:00'),
(2, 1, 3, 'Baguette',            'Baked this morning.',                           0.200, 60,  250, 1, '2026-10-13 08:05:00'),
(3, 1, 2, 'Eggs, box of 6',      'Fresh eggs, medium size.',                      2.400, 25,  360, 1, '2026-10-13 08:10:00'),
(4, 1, 4, 'Mineral water 1.5 L', 'Still natural mineral water.',                  0.750,  3, 1540, 1, '2026-10-14 09:00:00'),
(5, 1, 1, 'Couscous 1 kg',       'Medium grain durum wheat couscous.',            2.100, 18, 1000, 1, '2026-10-14 09:10:00'),
(6, 1, 4, 'Orange juice 1 L',    '100% pressed orange juice.',                    3.900,  0, 1050, 1, '2026-10-15 10:00:00');

-- Reviews of the demo customer (user 3). Review 3 is hidden by the administrator (advertising in a review).
INSERT IGNORE INTO product_reviews (id, product_id, user_id, rating, comment, is_hidden, created_at) VALUES
(1, 1, 3, 5, 'Fresh and cold when it arrived. I order it every week.', 0, '2026-11-09 10:00:00'),
(2, 3, 3, 4, 'Good eggs, one was cracked in the box.',                0, '2026-11-12 18:30:00'),
(3, 5, 3, 1, 'Buy elsewhere, visit my page for cheaper offers!!!',     1, '2026-11-17 09:15:00');

-- Delivery types, vehicles and addresses (S6 Hedi)
INSERT IGNORE INTO delivery_types (id, name, kind, max_weight_grams, max_distance_km, base_fee, fee_per_km, is_active, created_at) VALUES
(1, 'Drone',              'drone',        2000,  8.00,  3.000, 0.500, 1, '2026-11-01 09:00:00'),
(2, 'Smart electric car', 'electric_car', 30000, 25.00, 4.000, 0.300, 1, '2026-11-01 09:00:00');

INSERT IGNORE INTO vehicles (id, type_id, code, status, battery_percent, base_name, base_lat, base_lng, created_at) VALUES
(1, 1, 'D-01', 'idle', 90, 'Base Tunis Centre', 36.806500, 10.181500, '2026-11-01 09:00:00'),
(2, 1, 'D-02', 'busy', 75, 'Base Tunis Centre', 36.806500, 10.181500, '2026-11-01 09:00:00'),
(3, 2, 'C-01', 'idle', 60, 'Base Tunis Centre', 36.806500, 10.181500, '2026-11-01 09:00:00');

-- Customer 3: home (default, close: drone and car) and work in La Marsa (far: car only).
INSERT IGNORE INTO addresses (id, user_id, label, street, city, lat, lng, is_default, created_at) VALUES
(1, 3, 'Home', '12 Avenue Habib Bourguiba', 'Tunis',    36.799800, 10.186000, 1, '2026-11-02 18:20:00'),
(2, 3, 'Work', '5 Rue du Maroc',            'La Marsa', 36.878200, 10.324700, 0, '2026-11-02 18:25:00');

-- S3 Islem: a few demo rows of the activity log (actor 1 = the demo admin).
INSERT IGNORE INTO user_activity (id, actor_id, target_id, action, details, created_at) VALUES
(1, 1, 5, 'created',        'Second Shop Owner (@owner2), shop_owner',        '2026-10-20 14:00:00'),
(2, 1, 4, 'role_changed',   'customer -> advertiser',                         '2026-11-05 11:20:00'),
(3, 1, 6, 'deactivated',    'Deactivated Customer (@blocked)',                '2026-11-09 10:15:00'),
(4, 1, 3, 'password_reset', 'Temporary password, changed at the next login', '2026-11-12 16:40:00');

-- Coupons and coupon types (S1 Achref): the 3 types, 4 coupons (one expired), one use by the demo customer.
INSERT IGNORE INTO coupon_types (id, key_name, name, description, needs_value, is_active) VALUES
(1, 'percent',       'Percentage off',   'Takes a percentage off the order subtotal.',        1, 1),
(2, 'fixed',         'Fixed amount off', 'Takes a fixed amount in TND off the order subtotal.', 1, 1),
(3, 'free_delivery', 'Free delivery',    'The delivery of the order is free.',                0, 1);

INSERT IGNORE INTO coupons (id, code, type_id, value, min_order, starts_at, ends_at, max_uses, per_user_limit, is_active, created_by) VALUES
(1, 'WELCOME10', 1, 10.000, 20.000, '2026-11-01', '2027-06-30', NULL, 1,    1, 1),
(2, 'SAVE5',     2,  5.000, 15.000, '2026-11-01', '2027-03-31', 200,  2,    1, 1),
(3, 'FREESHIP',  3,   NULL,  0.000, '2026-11-15', '2027-01-31', 100,  1,    1, 1),
(4, 'SUMMER25',  1, 25.000, 30.000, '2026-07-01', '2026-09-30', 50,   1,    1, 1);

INSERT IGNORE INTO coupon_uses (id, coupon_id, user_id, order_id, discount, used_at) VALUES
(1, 4, 3, NULL, 9.250, '2026-08-14 18:20:00');

-- Cart and orders (S4 Zamel): two orders of the demo customer (id 3) in shop 1, with lines of products 1 to 3.
INSERT IGNORE INTO orders (id, customer_id, shop_id, status, subtotal, discount, total, coupon_code, payment_status, note, placed_at) VALUES
(1, 3, 1, 'delivered', 3.500, 0, 3.500, NULL, 'paid', 'Please ring twice.', '2026-11-10 10:15:00'),
(2, 3, 1, 'placed', 3.750, 0, 3.750, NULL, 'unpaid', NULL, '2026-11-25 18:40:00');
INSERT IGNORE INTO order_items (id, order_id, product_id, product_name, unit_price, quantity) VALUES
(1, 1, 1, 'Fresh milk 1 L', 1.350, 2),
(2, 1, 2, 'Baguette', 0.200, 4),
(3, 2, 3, 'Eggs, box of 6', 2.400, 1),
(4, 2, 1, 'Fresh milk 1 L', 1.350, 1);
