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

## Shops and wallet

Customers can search approved shops or sort them by distance from a saved address or GPS position. Distances are straight-line estimates. Owners manage their shop, opening hours and plan, and can see revenue and units sold by product. Administrators review changes before publication.

Wallet top-ups, order payments, refunds and ad payments are simulated. A wallet movement and its balance update are recorded together.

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
