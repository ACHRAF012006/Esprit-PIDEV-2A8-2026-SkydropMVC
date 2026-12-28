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

-- coupon_reminders: one email per coupon and customer, sent during the last 7 days of the coupon
-- (AdminCouponReminderController::sendDue). The unique key stops a second email; a failed one is tried again.
CREATE TABLE IF NOT EXISTS coupon_reminders (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    coupon_id INT UNSIGNED NOT NULL,
    user_id   INT UNSIGNED NOT NULL,
    email     VARCHAR(150) NOT NULL,
    subject   VARCHAR(150) NOT NULL,
    message   TEXT         NOT NULL,
    status    ENUM('sent','simulated','failed') NOT NULL,
    error     VARCHAR(255) NOT NULL DEFAULT '',
    sent_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_coupon_reminders_coupon_user (coupon_id, user_id),
    CONSTRAINT fk_coupon_reminders_coupon FOREIGN KEY (coupon_id) REFERENCES coupons (id) ON DELETE CASCADE,
    CONSTRAINT fk_coupon_reminders_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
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

-- Ads and placements (S5 Karim)
-- A placement is a place of the site where ads are shown (home banner, search results, product page, sidebar), with its price per day
-- and the number of ads shown there at the same time (max_ads).
CREATE TABLE IF NOT EXISTS ad_placements (
    id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    name          VARCHAR(60)   NOT NULL,
    description   VARCHAR(255)  NOT NULL DEFAULT '',
    price_per_day DECIMAL(10,3) NOT NULL,
    max_ads       INT UNSIGNED  NOT NULL DEFAULT 1,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1,
    created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ad_placements_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- An ad of an advertiser (or shop owner) on one placement (one placement -> many ads), in one area, for 7, 15 or 30 days.
-- total_price is computed by the server (duration_days x price_per_day). image is the file name in uploads/ads/.
-- status: pending (waiting for the administrator), approved (accepted, not shown yet), active (shown now: approved, paid
-- and today between its dates), rejected, expired (its last day is over), suspended (stopped by the administrator).
-- review_note holds the reason of a rejection or a suspension. The payment is simulated (payment_ref "SIM-...").
-- views and clicks are counted when the ad is shown on the site and when a visitor opens its link.
CREATE TABLE IF NOT EXISTS ads (
    id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    advertiser_id  INT UNSIGNED  NOT NULL,
    placement_id   INT UNSIGNED  NOT NULL,
    title          VARCHAR(80)   NOT NULL,
    description    VARCHAR(300)  NOT NULL,
    image          VARCHAR(100)  NULL,
    link           VARCHAR(255)  NULL,
    area           VARCHAR(40)   NOT NULL DEFAULT 'All Tunisia',
    duration_days  TINYINT UNSIGNED NOT NULL,
    starts_at      DATE          NOT NULL,
    ends_at        DATE          NOT NULL,
    total_price    DECIMAL(10,3) NOT NULL,
    status         ENUM('pending', 'approved', 'active', 'rejected', 'expired', 'suspended') NOT NULL DEFAULT 'pending',
    review_note    VARCHAR(255)  NULL,
    payment_status ENUM('unpaid', 'paid') NOT NULL DEFAULT 'unpaid',
    payment_method VARCHAR(20)   NULL,
    payment_ref    VARCHAR(20)   NULL,
    paid_at        DATETIME      NULL,
    views          INT UNSIGNED  NOT NULL DEFAULT 0,
    clicks         INT UNSIGNED  NOT NULL DEFAULT 0,
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ads_advertiser (advertiser_id),
    KEY idx_ads_placement_running (placement_id, status, starts_at, ends_at),
    CONSTRAINT fk_ads_advertiser FOREIGN KEY (advertiser_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_ads_placement FOREIGN KEY (placement_id) REFERENCES ad_placements (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The governorate where a signed-in user lives, chosen on the home page or the profile (one row per user), so that the
-- site shows the ads of their area. A table of the Ads module: the users table of the User module is not changed.
CREATE TABLE IF NOT EXISTS user_areas (
    user_id    INT UNSIGNED NOT NULL,
    area       VARCHAR(40)  NOT NULL,
    updated_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_user_areas_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Wallet (S2 Mili): the money of every account (customer, shop owner, advertiser, administrator). Top-ups are
-- simulated, like every payment of SKYDROP. The balance can never go below 0 (CHECK, and the UPDATE checks it too).
-- A wallet row is created the first time the account uses its wallet.
CREATE TABLE IF NOT EXISTS wallets (
    user_id    INT UNSIGNED  NOT NULL,
    balance    DECIMAL(10,3) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_wallets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_wallets_balance CHECK (balance >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Every movement of a wallet: + money in, - money out, and the balance after it (the history of the account).
-- kind: top_up (simulated card or D17), order_payment (a customer pays an order of Zamel's orders table),
<<<<<<< HEAD
-- order_refund (that order was cancelled: the money comes back), order_income (a shop owner receives a delivered
-- order paid online), ad_payment (an advertiser or a shop owner pays an ad of Karim's ads table),
-- ad_fee (S5 Karim: the creation fee of an ad, taken when the ad is created).
-- The UNIQUE keys stop the same order (or ad) from being paid, refunded or received twice: MariaDB allows many NULLs,
-- so top-ups (no order, no ad) are never blocked. Deleting an order or an ad keeps the movement (SET NULL).
CREATE TABLE IF NOT EXISTS wallet_movements (
    id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED  NOT NULL,
    kind          ENUM('top_up', 'order_payment', 'order_refund', 'order_income', 'ad_payment', 'ad_fee') NOT NULL,
=======
-- order_refund (refund for a cancelled order), order_income (retained for historical entries only),
-- ad_payment (an advertiser or a shop owner pays an ad of Karim's ads table),
-- ad_fee (S5 Karim: the creation fee of an ad), plan_renewal (S2 Mili: monthly shop subscription).
-- The UNIQUE keys prevent duplicate payments and refunds. Deleting an order or ad keeps the movement (SET NULL).
CREATE TABLE IF NOT EXISTS wallet_movements (
    id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED  NOT NULL,
    kind          ENUM('top_up', 'order_payment', 'order_refund', 'order_income', 'ad_payment', 'ad_fee', 'plan_renewal') NOT NULL,
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
    amount        DECIMAL(10,3) NOT NULL,
    balance_after DECIMAL(10,3) NOT NULL,
    order_id      INT UNSIGNED  NULL,
    ad_id         INT UNSIGNED  NULL,
    reference     VARCHAR(20)   NULL,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_wallet_movements_user (user_id, created_at),
    UNIQUE KEY uq_wallet_movements_order (kind, order_id),
    UNIQUE KEY uq_wallet_movements_ad (kind, ad_id),
    CONSTRAINT fk_wallet_movements_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_wallet_movements_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE SET NULL,
    CONSTRAINT fk_wallet_movements_ad FOREIGN KEY (ad_id) REFERENCES ads (id) ON DELETE SET NULL,
    CONSTRAINT chk_wallet_movements_amount CHECK (amount <> 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

<<<<<<< HEAD
-- Ads (S5 Karim): a database installed before the creation fee existed gets the kind 'ad_fee' too (running it again changes nothing).
ALTER TABLE wallet_movements MODIFY kind ENUM('top_up', 'order_payment', 'order_refund', 'order_income', 'ad_payment', 'ad_fee') NOT NULL;
=======
-- S2 Mili: upgrade existing wallets and store only opt-in schedules. Keep historical movement kinds.
ALTER TABLE wallet_movements MODIFY kind ENUM('top_up', 'order_payment', 'order_refund', 'order_income', 'ad_payment', 'ad_fee', 'plan_renewal') NOT NULL;

CREATE TABLE IF NOT EXISTS shop_renewals (
    shop_id INT UNSIGNED NOT NULL PRIMARY KEY,
    plan_id INT UNSIGNED NOT NULL,
    agreed_price DECIMAL(10,3) NOT NULL,
    billing_day TINYINT UNSIGNED NOT NULL,
    next_due DATE NOT NULL,
    KEY idx_shop_renewals_due (next_due),
    CONSTRAINT fk_renewal_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE,
    CONSTRAINT fk_renewal_plan FOREIGN KEY (plan_id) REFERENCES shop_plans (id) ON DELETE CASCADE,
    CONSTRAINT chk_shop_renewal CHECK (agreed_price > 0 AND billing_day BETWEEN 1 AND 31)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed

-- Ads (S5 Karim): every click on an ad's link, and the verdict of the click-fraud check (AdController::click()).
-- counted = a real click (ads.clicks + 1); own = the advertiser on their own ad; repeat = the same visitor again in the
-- same session; suspicious = the same IP already clicked this ad CLICK_LIMIT times within CLICK_WINDOW minutes.
-- Only counted clicks are paid for and shown as clicks; the others stay here so the administrator can see them.
CREATE TABLE IF NOT EXISTS ad_clicks (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ad_id      INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NULL,
    ip_address VARCHAR(45)  NOT NULL DEFAULT '',
    verdict    ENUM('counted', 'own', 'repeat', 'suspicious') NOT NULL,
    clicked_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ad_clicks_window (ad_id, ip_address, clicked_at),
    KEY idx_ad_clicks_verdict (verdict, ad_id),
    CONSTRAINT fk_ad_clicks_ad FOREIGN KEY (ad_id) REFERENCES ads (id) ON DELETE CASCADE,
    CONSTRAINT fk_ad_clicks_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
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

-- Shops and plan tiers (S2 Mili): plans 1 to 3, shop 1 (user 2, approved) and shop 2 (user 5, pending) used by the
-- other parts, shops 3 to 9 for the owners 7 to 13 (several plans and statuses, to show the ranking, the distances
-- of "Shops near me" and the approval rules). The other parts use shop 1 owned by user 2: keep these ids.
INSERT IGNORE INTO shop_plans (id, name, monthly_price, rank_weight, max_products, is_active, created_at) VALUES
(1, 'Silver',   0.000,  1, 20,  1, '2026-10-01 09:00:00'),
(2, 'Gold',     29.000, 2, 100, 1, '2026-10-01 09:00:00'),
(3, 'Platinum', 59.000, 3, 500, 1, '2026-10-01 09:00:00');

INSERT IGNORE INTO shops (id, owner_id, plan_id, name, description, address, phone, lat, lng, status, review_note, created_at) VALUES
(1, 2,  2, 'Epicerie Lac',          'Groceries, dairy and fresh bread every morning.', 'Rue du Lac Leman, Les Berges du Lac, Tunis', '71123456', 36.838100, 10.242000, 'approved', NULL, '2026-10-12 11:00:00'),
(2, 5,  1, 'Boulangerie Nour',      'Traditional bread and pastries.', 'Avenue de la Liberte, Tunis', '71654321', 36.806500, 10.181500, 'pending', NULL, '2026-10-20 14:30:00'),
(3, 7,  1, 'Boulangerie Ennasr',    'Bread, cakes and breakfast pastries.', 'Avenue Hedi Nouira, Ennasr 2, Ariana', '70123456', 36.857000, 10.165000, 'approved', NULL, '2026-10-10 10:00:00'),
(4, 8,  2, 'Librairie du Lac',      'Books, school supplies and stationery.', 'Rue du Lac Biwa, Les Berges du Lac, Tunis', '71234567', 36.842500, 10.240000, 'approved', NULL, '2026-10-10 10:10:00'),
(5, 9,  3, 'Bio Market La Marsa',   'Organic fruit, vegetables and local products.', 'Rue Habib Bourguiba, La Marsa', '71345678', 36.878200, 10.324700, 'approved', NULL, '2026-10-10 10:20:00'),
(6, 10, 1, 'Fleurs du Bardo',       'Flowers and plants, bouquets on order.', 'Avenue du 20 Mars, Le Bardo', '71456789', 36.809200, 10.134000, 'approved', NULL, '2026-10-10 10:30:00'),
(7, 11, 2, 'Tech Corner',           'Phone accessories, chargers and small electronics.', 'Avenue Habib Bourguiba, Tunis', '+21671567890', 36.800000, 10.180000, 'pending', NULL, '2026-10-10 10:40:00'),
(8, 12, 2, 'Pharmacie Carthage',    'Pharmacy and parapharmacy.', 'Avenue Habib Bourguiba, Carthage', '71678901', 36.852800, 10.323300, 'approved', NULL, '2026-10-10 10:50:00'),
(9, 13, 1, 'Primeur Ariana',        'Fruit and vegetables.', 'Ariana', '70789012', 36.862500, 10.195600, 'rejected', 'The address is incomplete: add the street and the number.', '2026-10-10 11:00:00');

-- Epicerie Lac: Monday to Saturday 07:30-21:00, Sunday morning only. Boulangerie Nour: closed on Monday.
-- Shops 3 to 9: their old single opening and closing time, Monday to Saturday; Bio Market and Pharmacie Carthage
-- also open on Sunday.
INSERT IGNORE INTO shop_hours (shop_id, day, opens_at, closes_at) VALUES
(1, 1, '07:30:00', '21:00:00'), (1, 2, '07:30:00', '21:00:00'), (1, 3, '07:30:00', '21:00:00'), (1, 4, '07:30:00', '21:00:00'),
(1, 5, '07:30:00', '21:00:00'), (1, 6, '07:30:00', '21:00:00'), (1, 7, '08:00:00', '13:00:00'),
(2, 2, '06:00:00', '20:00:00'), (2, 3, '06:00:00', '20:00:00'), (2, 4, '06:00:00', '20:00:00'),
(2, 5, '06:00:00', '20:00:00'), (2, 6, '06:00:00', '20:00:00'), (2, 7, '06:00:00', '14:00:00'),
(3, 1, '06:00:00', '19:30:00'), (3, 2, '06:00:00', '19:30:00'), (3, 3, '06:00:00', '19:30:00'),
(3, 4, '06:00:00', '19:30:00'), (3, 5, '06:00:00', '19:30:00'), (3, 6, '06:00:00', '19:30:00'),
(4, 1, '09:00:00', '19:00:00'), (4, 2, '09:00:00', '19:00:00'), (4, 3, '09:00:00', '19:00:00'),
(4, 4, '09:00:00', '19:00:00'), (4, 5, '09:00:00', '19:00:00'), (4, 6, '09:00:00', '19:00:00'),
(5, 1, '08:00:00', '20:30:00'), (5, 2, '08:00:00', '20:30:00'), (5, 3, '08:00:00', '20:30:00'), (5, 4, '08:00:00', '20:30:00'),
(5, 5, '08:00:00', '20:30:00'), (5, 6, '08:00:00', '20:30:00'), (5, 7, '08:00:00', '20:30:00'),
(6, 1, '09:00:00', '18:00:00'), (6, 2, '09:00:00', '18:00:00'), (6, 3, '09:00:00', '18:00:00'),
(6, 4, '09:00:00', '18:00:00'), (6, 5, '09:00:00', '18:00:00'), (6, 6, '09:00:00', '18:00:00'),
(7, 1, '10:00:00', '20:00:00'), (7, 2, '10:00:00', '20:00:00'), (7, 3, '10:00:00', '20:00:00'),
(7, 4, '10:00:00', '20:00:00'), (7, 5, '10:00:00', '20:00:00'), (7, 6, '10:00:00', '20:00:00'),
(8, 1, '08:00:00', '23:00:00'), (8, 2, '08:00:00', '23:00:00'), (8, 3, '08:00:00', '23:00:00'), (8, 4, '08:00:00', '23:00:00'),
(8, 5, '08:00:00', '23:00:00'), (8, 6, '08:00:00', '23:00:00'), (8, 7, '08:00:00', '23:00:00'),
(9, 1, '07:00:00', '19:00:00'), (9, 2, '07:00:00', '19:00:00'), (9, 3, '07:00:00', '19:00:00'),
(9, 4, '07:00:00', '19:00:00'), (9, 5, '07:00:00', '19:00:00'), (9, 6, '07:00:00', '19:00:00');

-- Products and categories (S3 Islem): 9 categories, 6 products of shop 1 (the demo shop of user 2) and the products
-- of the other approved shops 3, 4, 5, 6 and 8 (only an approved shop can have products: shops 2, 7 and 9 have none).
-- Products 1 to 3 are used by the demo orders: keep their ids. Product 4 has a low stock, product 6 is out of stock.
INSERT IGNORE INTO categories (id, name, description, is_active, created_at) VALUES
(1, 'Groceries', 'Pasta, rice, flour, oil and other dry food.', 1, '2026-10-01 09:00:00'),
(2, 'Dairy',     'Milk, yoghurt, cheese, butter and eggs.',     1, '2026-10-01 09:00:00'),
(3, 'Bakery',    'Bread and pastries baked every morning.',     1, '2026-10-01 09:00:00'),
(4, 'Drinks',    'Water, juice and soft drinks.',               1, '2026-10-01 09:00:00'),
(5, 'Fruit and vegetables', 'Fresh and organic fruit and vegetables.',   1, '2026-10-01 09:00:00'),
(6, 'Books and stationery', 'Books, notebooks, pens and school supplies.', 1, '2026-10-01 09:00:00'),
(7, 'Flowers and plants',   'Bouquets, potted plants and gift boxes.',    1, '2026-10-01 09:00:00'),
(8, 'Health and hygiene',   'Pharmacy, parapharmacy and first aid.',      1, '2026-10-01 09:00:00'),
(9, 'Electronics',          'Phone accessories, chargers and cables.',    1, '2026-10-01 09:00:00');

INSERT IGNORE INTO products (id, shop_id, category_id, name, description, price, stock, weight_grams, is_active, created_at) VALUES
(1, 1, 2, 'Fresh milk 1 L',      'Pasteurised whole milk from a Tunisian dairy.', 1.350, 40, 1030, 1, '2026-10-13 08:00:00'),
(2, 1, 3, 'Baguette',            'Baked this morning.',                           0.200, 60,  250, 1, '2026-10-13 08:05:00'),
(3, 1, 2, 'Eggs, box of 6',      'Fresh eggs, medium size.',                      2.400, 25,  360, 1, '2026-10-13 08:10:00'),
(4, 1, 4, 'Mineral water 1.5 L', 'Still natural mineral water.',                  0.750,  3, 1540, 1, '2026-10-14 09:00:00'),
(5, 1, 1, 'Couscous 1 kg',       'Medium grain durum wheat couscous.',            2.100, 18, 1000, 1, '2026-10-14 09:10:00'),
(6, 1, 4, 'Orange juice 1 L',    '100% pressed orange juice.',                    3.900,  0, 1050, 1, '2026-10-15 10:00:00'),
-- Shop 3, Boulangerie Ennasr
(7,  3, 3, 'Tabouna bread',              'Traditional bread baked in a clay oven.',          0.800, 30,  300, 1, '2026-10-16 07:00:00'),
(8,  3, 3, 'Croissant',                  'Butter croissant, baked this morning.',            0.900, 40,   70, 1, '2026-10-16 07:05:00'),
(9,  3, 3, 'Pain au chocolat',           'Puff pastry with two bars of dark chocolate.',     1.100, 35,   80, 1, '2026-10-16 07:10:00'),
(10, 3, 3, 'Chocolate cake, 6 parts',    'Moist chocolate cake to order the day before.',   18.000,  2,  900, 1, '2026-10-16 07:15:00'),
-- Shop 4, Librairie du Lac
(11, 4, 6, 'A4 notebook, 96 pages',      'Squared paper, hard cover.',                       3.500, 50,  350, 1, '2026-10-17 09:00:00'),
(12, 4, 6, 'Blue ballpoint pens, x10',   'Medium point, blue ink.',                          4.200, 30,  120, 1, '2026-10-17 09:05:00'),
(13, 4, 6, 'Geometry set',               'Ruler, set squares, protractor and compass.',      6.800, 12,  250, 1, '2026-10-17 09:10:00'),
(14, 4, 6, 'Arabic-French dictionary',   'Pocket dictionary, 40 000 words.',                24.500,  4,  650, 1, '2026-10-17 09:15:00'),
-- Shop 5, Bio Market La Marsa
(15, 5, 5, 'Organic tomatoes 1 kg',      'Grown without pesticides near Cap Bon.',           3.200, 20, 1000, 1, '2026-10-18 08:00:00'),
(16, 5, 5, 'Deglet Nour dates 500 g',    'Dates from Tozeur, on the branch.',                7.800, 15,  520, 1, '2026-10-18 08:05:00'),
(17, 5, 1, 'Extra virgin olive oil 1 L', 'First cold pressing, from Sfax.',                 18.500, 24, 1100, 1, '2026-10-18 08:10:00'),
(18, 5, 1, 'Thyme honey 250 g',          'Raw honey from the hills of Zaghouan.',           14.000,  3,  300, 1, '2026-10-18 08:15:00'),
-- Shop 6, Fleurs du Bardo
(19, 6, 7, 'Bouquet of 12 red roses',    'Fresh roses with a ribbon and a card.',           35.000, 10,  600, 1, '2026-10-19 09:00:00'),
(20, 6, 7, 'Potted jasmine',             'Tunisian jasmine in a 14 cm pot.',                12.000,  8, 1500, 1, '2026-10-19 09:05:00'),
(21, 6, 7, 'Succulent in a small pot',   'Easy to keep, needs little water.',                6.500, 25,  300, 1, '2026-10-19 09:10:00'),
-- Shop 8, Pharmacie Carthage
(22, 8, 8, 'Paracetamol 500 mg, 16 tablets', 'For pain and fever. Read the leaflet.',       2.300, 40,   30, 1, '2026-10-20 08:00:00'),
(23, 8, 8, 'Sunscreen SPF 50, 50 ml',    'Very high protection, face and body.',            32.900, 10,   80, 1, '2026-10-20 08:05:00'),
(24, 8, 8, 'First aid kit',              'Plasters, compresses, bandage and disinfectant.', 24.500,  4,  450, 1, '2026-10-20 08:10:00'),
(25, 8, 8, 'Vitamin C 1000 mg, 20 tablets', 'Effervescent tablets, orange taste.',          11.200, 20,  120, 1, '2026-10-20 08:15:00');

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

-- Coupons and coupon types (S1 Achref): the 3 types, 5 coupons (one expired, one ending in 6 days), one use by the demo customer.
INSERT IGNORE INTO coupon_types (id, key_name, name, description, needs_value, is_active) VALUES
(1, 'percent',       'Percentage off',   'Takes a percentage off the order subtotal.',        1, 1),
(2, 'fixed',         'Fixed amount off', 'Takes a fixed amount in TND off the order subtotal.', 1, 1),
(3, 'free_delivery', 'Free delivery',    'The delivery of the order is free.',                0, 1);

INSERT IGNORE INTO coupons (id, code, type_id, value, min_order, starts_at, ends_at, max_uses, per_user_limit, is_active, created_by) VALUES
(1, 'WELCOME10', 1, 10.000, 20.000, '2026-11-01', '2027-06-30', NULL, 1,    1, 1),
(2, 'SAVE5',     2,  5.000, 15.000, '2026-11-01', '2027-03-31', 200,  2,    1, 1),
(3, 'FREESHIP',  3,   NULL,  0.000, '2026-11-15', '2027-01-31', 100,  1,    1, 1),
(4, 'SUMMER25',  1, 25.000, 30.000, '2026-07-01', '2026-09-30', 50,   1,    1, 1);
-- ENDSOON15 ends 6 days after the install, for the demo of the email reminders (7 days before the end).
INSERT IGNORE INTO coupons (id, code, type_id, value, min_order, starts_at, ends_at, max_uses, per_user_limit, is_active, created_by) VALUES
(5, 'ENDSOON15', 1, 15.000, 10.000, DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_ADD(CURDATE(), INTERVAL 6 DAY), NULL, 1, 1, 1);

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

-- Ads and placements (S5 Karim): five placements, then one demo ad for each status (advertiser 4, and owner 7 who
-- advertises the bakery). The dates follow the day of the install, so ads 1 and 7 are always shown now.
-- Views and clicks are test data (statistics are simulated); the demo ads have no image (no image in the repository).
INSERT IGNORE INTO ad_placements (id, name, description, price_per_day, max_ads, is_active, created_at) VALUES
(1, 'Home banner',    'Ads under the search box of the home page.',        12.000, 3, 1, '2026-11-01 09:00:00'),
(2, 'Search results', 'Ads above the products found by a search.',          8.000, 3, 1, '2026-11-01 09:00:00'),
(3, 'Product page',   'Ads beside the details of a product.',              10.000, 2, 1, '2026-11-01 09:00:00'),
(4, 'Sidebar',        'Small ads in the side column of the shop pages.',    5.000, 4, 1, '2026-11-01 09:00:00'),
(5, 'Home discovery', 'Mosaic under the shops of the home page: ads of the visitor''s governorate first, then others in random order.', 6.000, 10, 1, '2026-11-01 09:00:00');

INSERT IGNORE INTO ads (id, advertiser_id, placement_id, title, description, image, link, area, duration_days, starts_at, ends_at,
    total_price, status, review_note, payment_status, payment_method, payment_ref, paid_at, views, clicks, created_at) VALUES
(1, 4, 1, 'Pizza Napoli: two pizzas for the price of one', 'Every Tuesday, the second pizza is free at Pizza Napoli, Lafayette. Order on SKYDROP and pick it up hot.',
    NULL, 'https://pizza-napoli.skydrop.test', 'Tunis', 30, CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 19 DAY,
    360.000, 'active', NULL, 'paid', 'card', 'SIM-7Q2K9D4M', NOW() - INTERVAL 11 DAY, 500, 45, NOW() - INTERVAL 12 DAY),
(2, 4, 1, 'Winter school supplies', 'Notebooks, pens and school bags for the second term at Librairie du Lac. Ten percent off the full list.',
    NULL, NULL, 'Ariana', 15, CURDATE() + INTERVAL 5 DAY, CURDATE() + INTERVAL 19 DAY,
    180.000, 'pending', NULL, 'unpaid', NULL, NULL, NULL, 0, 0, NOW() - INTERVAL 2 DAY),
(3, 4, 2, 'Best prices in Tunisia', 'The cheapest phones of the whole country, guaranteed, with free delivery everywhere today only.',
    NULL, 'https://tech-corner.skydrop.test', 'All Tunisia', 7, CURDATE() + INTERVAL 2 DAY, CURDATE() + INTERVAL 8 DAY,
    56.000, 'rejected', 'The text promises prices and a free delivery that the shop cannot prove. Write the real offer and send it again.',
    'unpaid', NULL, NULL, NULL, 0, 0, NOW() - INTERVAL 5 DAY),
(4, 4, 4, 'Family pizza menu', 'One large pizza, two drinks and a dessert for 29 TND at Pizza Napoli, every evening.',
    NULL, 'https://pizza-napoli.skydrop.test', 'Ariana', 7, CURDATE() + INTERVAL 1 DAY, CURDATE() + INTERVAL 7 DAY,
    35.000, 'approved', NULL, 'unpaid', NULL, NULL, NULL, 0, 0, NOW() - INTERVAL 3 DAY),
(5, 4, 1, 'Summer ice creams', 'Twelve flavours made every morning at Pizza Napoli Sousse. The second cone is half price.',
    NULL, NULL, 'Sousse', 15, CURDATE() - INTERVAL 40 DAY, CURDATE() - INTERVAL 26 DAY,
    180.000, 'expired', NULL, 'paid', 'd17', 'SIM-3H8P1X6T', NOW() - INTERVAL 42 DAY, 820, 61, NOW() - INTERVAL 43 DAY),
(6, 4, 3, 'Phone repair in one hour', 'Screens and batteries changed in one hour at Tech Corner Sfax, with a three-month guarantee.',
    NULL, 'https://tech-corner.skydrop.test', 'Sfax', 15, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 12 DAY,
    150.000, 'suspended', 'Customers report that the shop is closed this week. The ad is stopped until the shop opens again.',
    'paid', 'transfer', 'SIM-9B5N2R7C', NOW() - INTERVAL 4 DAY, 120, 4, NOW() - INTERVAL 5 DAY),
(7, 7, 1, 'Croissants warm from 6 am', 'Boulangerie Ennasr bakes bread, croissants and cakes every morning. Order before 9 am and pick them up warm.',
    NULL, 'https://boulangerie-ennasr.skydrop.test', 'All Tunisia', 7, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 5 DAY,
    84.000, 'active', NULL, 'paid', 'card', 'SIM-4K7W8E2J', NOW() - INTERVAL 2 DAY, 140, 9, NOW() - INTERVAL 3 DAY);

-- Ads (S5 Karim): 22 ads with real images for the demo, ids 101 to 122 (high ids, so they never meet an ad someone
-- created by hand). 3 on the Home banner (Ariana, Tunis for La Marsa, Sousse) and 19 on Home discovery, one or two per
-- governorate. Their images are the demo-*.* files of uploads/ads (committed on purpose, unlike the images advertisers
-- upload). Each install renews their dates, so they are always shown for 27 more days; views and clicks are test data.
INSERT INTO ads (id, advertiser_id, placement_id, title, description, image, link, area, duration_days, starts_at, ends_at,
    total_price, status, review_note, payment_status, payment_method, payment_ref, paid_at, views, clicks, created_at) VALUES
(101, 4, 1, 'BTK Bank Ariana is now modern', 'The BTK Bank branch of Ariana, 76 avenue Habib Bourguiba, opens again in its renewed building. Come and see the new space.',
    'demo-ariana-btk-bank.jpg', 'https://btk-ariana.skydrop.test', 'Ariana', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    360.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO101', NOW() - INTERVAL 3 DAY, 120, 4, NOW() - INTERVAL 4 DAY),
(102, 4, 1, 'The Hood arrives in La Marsa', 'The Hood opens a new point of sale in La Marsa, only on Glovo. Order your burger and get it delivered in La Marsa.',
    'demo-tunis-the-hood-la-marsa.jpg', 'https://the-hood-marsa.skydrop.test', 'Tunis', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    360.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO102', NOW() - INTERVAL 3 DAY, 157, 11, NOW() - INTERVAL 4 DAY),
(103, 4, 1, 'Discover Sousse with Booking360', 'The charm of the coast and the history of the medina of Sousse: trips and stays organised by Booking360 travel agency.',
    'demo-sousse-booking360.jpg', 'https://booking360-sousse.skydrop.test', 'Sousse', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    360.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO103', NOW() - INTERVAL 3 DAY, 194, 18, NOW() - INTERVAL 4 DAY),
(104, 4, 5, 'Le Bon Grain: the secret of Beja bread', 'Artisanal flour from Le Bon Grain, milled in Beja from local wheat. Taste the land in every loaf.',
    'demo-beja-le-bon-grain-beja.webp', 'https://le-bon-grain-beja.skydrop.test', 'Beja', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO104', NOW() - INTERVAL 3 DAY, 231, 25, NOW() - INTERVAL 4 DAY),
(105, 4, 5, 'Kaskrout Bizerte chez Haj Mohamed', 'The real Bizerte snack: tuna, egg, olives and harissa in fresh bread, at Haj Mohamed by the old port.',
    'demo-bizerte-haj-mohamed-bizerte.webp', 'https://haj-mohamed-bizerte.skydrop.test', 'Bizerte', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO105', NOW() - INTERVAL 3 DAY, 268, 9, NOW() - INTERVAL 4 DAY),
(106, 4, 5, 'Maison Fatima: handmade crafts of Djerba', 'Clothes and decoration made by hand in Houmt Souk, Djerba. Delivery everywhere in Tunisia.',
    'demo-medenine-maison-fatima-djerba.webp', 'https://maison-fatima-djerba.skydrop.test', 'Medenine', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO106', NOW() - INTERVAL 3 DAY, 305, 16, NOW() - INTERVAL 4 DAY),
(107, 4, 5, 'Douz sand roses from Souk Douz', 'Desert souvenirs: handmade sand roses from Souk Douz. The spirit of the south.',
    'demo-kebili-souk-douz.webp', 'https://souk-douz.skydrop.test', 'Kebili', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO107', NOW() - INTERVAL 3 DAY, 342, 23, NOW() - INTERVAL 4 DAY),
(108, 4, 5, 'Gabes Cuir et Laiton: made by hand in the south', 'Leather sandals and brass lamps crafted by the artisans of Gabes.',
    'demo-gabes-gabes-cuir-laiton.webp', 'https://gabes-cuir-laiton.skydrop.test', 'Gabes', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO108', NOW() - INTERVAL 3 DAY, 379, 7, NOW() - INTERVAL 4 DAY),
(109, 4, 5, 'Dar Lella: fish couscous in Hammamet', 'Couscous with the fresh fish of the day at Dar Lella restaurant, with a view on the sea of Hammamet.',
    'demo-nabeul-dar-lella-hammamet.webp', 'https://dar-lella-hammamet.skydrop.test', 'Nabeul', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO109', NOW() - INTERVAL 3 DAY, 156, 14, NOW() - INTERVAL 4 DAY),
(110, 4, 5, 'L''Abeille Kroumir: wild forest honey', 'Forest honey from the Kroumirie mountains of Jendouba. Pure, natural and authentic.',
    'demo-jendouba-abeille-kroumir.webp', 'https://abeille-kroumir.skydrop.test', 'Jendouba', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO110', NOW() - INTERVAL 3 DAY, 193, 21, NOW() - INTERVAL 4 DAY),
(111, 4, 5, 'Patisserie Zlassia: the sweetness of Kairouan', 'Artisanal mlabes from the Zlassia pastry shop in Kairouan. Tradition and quality.',
    'demo-kairouan-patisserie-zlassia.webp', 'https://patisserie-zlassia.skydrop.test', 'Kairouan', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO111', NOW() - INTERVAL 3 DAY, 230, 5, NOW() - INTERVAL 4 DAY),
(112, 4, 5, 'Kasserine apples from Verger Chaambi', 'Crunchy, juicy apples full of sun, straight from the Verger Chaambi orchard.',
    'demo-kasserine-verger-chaambi.webp', 'https://verger-chaambi.skydrop.test', 'Kasserine', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO112', NOW() - INTERVAL 3 DAY, 267, 12, NOW() - INTERVAL 4 DAY),
(113, 4, 5, 'Tacos Le Kef: hot and generous', 'Generous tacos, hot and without limits, near the Jugurtha Tableland in Le Kef.',
    'demo-kef-tacos-le-kef.webp', 'https://tacos-le-kef.skydrop.test', 'Kef', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO113', NOW() - INTERVAL 3 DAY, 304, 19, NOW() - INTERVAL 4 DAY),
(114, 4, 5, 'Peche Kerkenna: the blue gold of Kerkennah', 'Grilled octopus from the fishermen of the Kerkennah islands. Absolute freshness.',
    'demo-sfax-peche-kerkenna.webp', 'https://peche-kerkenna.skydrop.test', 'Sfax', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO114', NOW() - INTERVAL 3 DAY, 341, 26, NOW() - INTERVAL 4 DAY),
(115, 4, 5, 'Atelier Faten: the charm of Mahdia', 'Traditional weaving and crafts from Atelier Faten in Mahdia. Elegance and tradition.',
    'demo-mahdia-atelier-faten-mahdia.png', 'https://atelier-faten-mahdia.skydrop.test', 'Mahdia', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO115', NOW() - INTERVAL 3 DAY, 378, 10, NOW() - INTERVAL 4 DAY),
(116, 4, 5, 'Terre de Medenine: the red gold of the south', 'Pure saffron grown and picked by hand in Medenine. The taste of the desert.',
    'demo-medenine-terre-de-medenine.webp', 'https://terre-de-medenine.skydrop.test', 'Medenine', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO116', NOW() - INTERVAL 3 DAY, 155, 17, NOW() - INTERVAL 4 DAY),
(117, 4, 5, 'Palmeraie Monastir: premium Deglet Nour dates', 'Fresh and sweet Deglet Nour dates from Palmeraie Monastir.',
    'demo-monastir-palmeraie-monastir.webp', 'https://palmeraie-monastir.skydrop.test', 'Monastir', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO117', NOW() - INTERVAL 3 DAY, 192, 24, NOW() - INTERVAL 4 DAY),
(118, 4, 5, 'Monastir Smash Burger: the taste that hits hard', 'Double smashed burgers with melted cheese, by the ribat of Monastir.',
    'demo-monastir-smash-burger-monastir.webp', 'https://smash-burger-monastir.skydrop.test', 'Monastir', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO118', NOW() - INTERVAL 3 DAY, 229, 8, NOW() - INTERVAL 4 DAY),
(119, 4, 5, 'Artisanat Nabeul: pottery and harissa', 'Nabeul potters and artisanal harissa: the market of traditional crafts.',
    'demo-nabeul-artisanat-nabeul.webp', 'https://artisanat-nabeul.skydrop.test', 'Nabeul', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO119', NOW() - INTERVAL 3 DAY, 266, 15, NOW() - INTERVAL 4 DAY),
(120, 4, 5, 'Saffron du Capitole: the red gold of Sbeitla', 'Pure saffron from Saffron du Capitole in Sbeitla. The taste of luxury.',
    'demo-kasserine-saffron-du-capitole.webp', 'https://saffron-du-capitole.skydrop.test', 'Kasserine', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO120', NOW() - INTERVAL 3 DAY, 303, 22, NOW() - INTERVAL 4 DAY),
(121, 4, 5, 'El Manara: the olive oil of Sfax', 'Extra virgin olive oil from Sfax: local, natural and authentic. Order now.',
    'demo-sfax-el-manara-sfax.jpg', 'https://el-manara-sfax.skydrop.test', 'Sfax', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO121', NOW() - INTERVAL 3 DAY, 340, 6, NOW() - INTERVAL 4 DAY),
(122, 4, 5, 'Siliana Pistache: natural crunch of the land', 'Pistachios and pistachio pastries from the hills of Siliana.',
    'demo-siliana-siliana-pistache.webp', 'https://siliana-pistache.skydrop.test', 'Siliana', 30, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 27 DAY,
    180.000, 'active', NULL, 'paid', 'card', 'SIM-DEMO122', NOW() - INTERVAL 3 DAY, 377, 13, NOW() - INTERVAL 4 DAY)
ON DUPLICATE KEY UPDATE starts_at = VALUES(starts_at), ends_at = VALUES(ends_at), status = 'active', payment_status = 'paid';

-- Ads (S5 Karim): demo clicks for the click-fraud check. Ad 105 (Bizerte) was clicked 10 times in 6 minutes from one IP:
-- 3 counted, then 7 suspicious, so the administrator sees an alert on it. Ad 117 (Monastir) has 2 repeats.
INSERT IGNORE INTO ad_clicks (id, ad_id, user_id, ip_address, verdict, clicked_at) VALUES
(1, 105, NULL, '41.226.17.88', 'counted',    NOW() - INTERVAL 66 MINUTE),
(2, 105, NULL, '41.226.17.88', 'counted',    NOW() - INTERVAL 65 MINUTE),
(3, 105, NULL, '41.226.17.88', 'counted',    NOW() - INTERVAL 65 MINUTE),
(4, 105, NULL, '41.226.17.88', 'suspicious', NOW() - INTERVAL 64 MINUTE),
(5, 105, NULL, '41.226.17.88', 'suspicious', NOW() - INTERVAL 64 MINUTE),
(6, 105, NULL, '41.226.17.88', 'suspicious', NOW() - INTERVAL 63 MINUTE),
(7, 105, NULL, '41.226.17.88', 'suspicious', NOW() - INTERVAL 62 MINUTE),
(8, 105, NULL, '41.226.17.88', 'suspicious', NOW() - INTERVAL 62 MINUTE),
(9, 105, NULL, '41.226.17.88', 'suspicious', NOW() - INTERVAL 61 MINUTE),
(10, 105, NULL, '41.226.17.88', 'suspicious', NOW() - INTERVAL 60 MINUTE),
(11, 117, 3, '197.15.2.140', 'counted',     NOW() - INTERVAL 2 DAY),
(12, 117, 3, '197.15.2.140', 'repeat',      NOW() - INTERVAL 2 DAY),
(13, 117, 3, '197.15.2.140', 'repeat',      NOW() - INTERVAL 2 DAY);

-- Wallet (S2 Mili): the demo customer (3) and the demo advertiser (4) start with a simulated top-up.
INSERT IGNORE INTO wallets (user_id, balance) VALUES
(3, 50.000),
(4, 100.000);
INSERT IGNORE INTO wallet_movements (id, user_id, kind, amount, balance_after, order_id, ad_id, reference, created_at) VALUES
(1, 3, 'top_up', 50.000, 50.000, NULL, NULL, 'SIM-DEMO0001', '2026-11-20 09:00:00'),
(2, 4, 'top_up', 100.000, 100.000, NULL, NULL, 'SIM-DEMO0002', '2026-11-20 09:05:00');
