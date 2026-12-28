# SKYDROP (SkydropMVC)

A local-commerce platform built for **PIDEV 2A8 — Esprit 2026-2027**. Customers shop, shop owners and
advertisers manage their shops and ads, and an administrator manages the whole platform.

Plain PHP 8 with an MVC structure, MySQL/MariaDB through PDO. No framework and no Composer.

## Run it locally

1. Copy `config/config.example.php` to `config/config.php` and set your MySQL account
   (XAMPP default: user `root`, empty password). `config/config.php` is ignored by git.
2. Create the database and its demo data:
   ```
   php database/install.php
   ```
3. Start the server:
   ```
   php -S 127.0.0.1:8000 index.php
   ```
4. Open http://127.0.0.1:8000

On XAMPP, put the folder in `htdocs/` and open `http://localhost/<folder>/index.php` instead of step 3.

### Demo accounts

Password for every account: `Skydrop2026`

| Role | Email |
|---|---|
| Administrator | admin@skydrop.test |
| Shop owner | owner@skydrop.test |
| Customer | customer@skydrop.test |
| Advertiser | advertiser@skydrop.test |

<<<<<<< HEAD
=======
## Shops, sales and renewals (Mili)

- In **Shops**, select **Smart ranking** to factor in proximity, plan weight, opening status and delivered orders over 90 days. Choose two or three shops to compare today's hours, straight-line distances, ratings and products in stock. The QR button downloads a PNG for the current site's shop URL. For phone scans, open the directory using a site address reachable from the phone.
- **My sales** compares revenue after discounts and excludes cancelled orders. Week and month shortcuts compare the same elapsed days of the previous week or month. Other dates use the preceding period of equal length. Product revenue includes its proportional share of order discounts. Peak hours and weekdays count orders independently.
- The forecast multiplies mean daily revenue over up to 90 complete calendar days by the number of days next month. Days with no orders count. Fewer than ten orders triggers a limited data notice. The date filter controls the charts. The product and minimum order filters also apply to the forecast.
- **My shop** recommends the lowest priced active plan with enough slots for the catalogue plus one spare per five recent delivered orders, capped at half the catalogue. The owner can review the plan before saving.

### Monthly renewal setup

New installs include the renewal schema. For an existing database, run only the `ALTER TABLE wallet_movements` and `CREATE TABLE IF NOT EXISTS shop_renewals` statements together under the S2 wallet upgrade comment in `database/skydrop.sql`.

Schedule `php cron/shop-renewals.php` daily using the same PHP configuration and database as the site. For example, a Linux crontab entry for 08:00 is

```cron
0 8 * * * /usr/bin/php /path/to/SkydropMVC/cron/shop-renewals.php
```

Owners opt in under **My shop**. The first simulated charge is due one calendar month later. A short month uses its last day. The scheduler retries insufficient balances daily, checks the agreed price and shop status, and records successful charges in wallet history. It charges only one instalment after missed runs. Switching tiers clears consent. Turning renewal off stops future charges without changing the plan.

>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
## Coupon setup for teammates

For a shared deployment, configure the PHP server once. For local installs, each
teammate needs their own settings in the ignored `config/config.php`. Copy the
template only on a fresh install. Keep existing database settings when updating.
Use a password manager to share project credentials privately.

- Enable PHP cURL and set `GEMINI_API_KEY` or the local `gemini_api_key` entry.
  The environment variable takes priority. Optionally set `GEMINI_MODEL`.
- For reminders, fill in the local `mail` array or use the template with
  `SKYDROP_SMTP_HOST`, `SKYDROP_SMTP_PORT`, `SKYDROP_SMTP_ENCRYPTION`,
  `SKYDROP_SMTP_USER`, `SKYDROP_SMTP_PASS` and `SKYDROP_SMTP_FROM`.
  Without host and sender settings the app simulates delivery.
- Make sure the PHP process can read the local file. If using environment
  variables, configure them for the web server and reminder cron job.
- In Admin → Coupons → Add a coupon, describe the discount and generate a draft.
  The description goes to Gemini. Review the fields and click Add the coupon
  to save. Run `php tests/gemini_coupon.php` for offline validation tests.

## How it works

```
URL -> index.php -> Router -> config/routes.php -> Controller::action()
    -> prepared SQL (PDO) -> Model::fromArray() -> view -> layout (navbar / sidebar / footer)
```

| Folder | Content |
|---|---|
| `index.php` | The only entry point: secure session, security headers, autoloader, routing. |
| `config/` | Database connection (singleton), routes and menus, shared helpers. |
| `controllers/` | All the logic and all the SQL (prepared statements, validation, role checks, CSRF). |
| `models/` | One class per table row: private attributes, getters/setters, `fromArray()`. No SQL. |
| `views/` | `front/`, `owner/`, `admin/` pages, `layouts/` and shared `partials/`. |
| `assets/` | CSS and JavaScript (form validation, page scripts). |
| `database/` | `skydrop.sql` (all tables and demo rows) and `install.php`. |

Pages open at `index.php?page=<key>` or at their clean path (for example `/admin/coupons`).

### Security

- Every query is a PDO prepared statement with named parameters (no SQL injection).
- Every printed value goes through `e()` (no XSS).
- Every POST form carries a CSRF token, checked by `Csrf::check()`.
- Every protected page checks the role with `Auth::requireRole()`.
- Passwords are stored with `password_hash()`. Five failed logins in 15 minutes block the email for 15 minutes.
- Every form is validated in JavaScript and again in PHP, with the same messages.

## Modules

| Module | Member |
|---|---|
| Coupons and coupon types | Achref |
| Shops, plan tiers, wallet | Mili |
| Products, categories, messages, activity log | Islem |
| Cart and orders | Zamel |
| Ads, placements, password reset | Karim |
| Delivery types, vehicles, addresses | Hedi |

### Coupons and coupon types

- **Tables:** `coupon_types`, `coupons` (`type_id` → `coupon_types.id`), `coupon_uses` (one row per use).
- **Back office (admin):** coupon list with a JOIN on the types and the number of uses, filters by status and code;
  add, edit, activate / deactivate, delete. Coupon types: list, add, edit, delete.
- **Front office:** Offers page (coupons valid today) and a "My coupons" block on the profile page.
- **Checkout:** `CouponController::check()` validates a code and computes the discount;
  `recordUse()` saves the use once the order is placed.
- **Rules:** unique code of 3 to 20 letters or digits; percent 1 to 100, fixed amount above 0, free delivery has no
  value; end date on or after the start date; a used coupon or a type still in use cannot be deleted.
