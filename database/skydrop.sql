-- SKYDROP: the whole database (user management: tables, then demo rows).
-- Run: php database/install.php   (or import this file in phpMyAdmin into the database skydrop_v2)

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
