# HEAT Points System

A PHP/MySQL loyalty point management system with CSV import/export, brand-by-brand point tracking, append-only ledger, and 4-tier role-based access control.

---

## What's inside

- **5 brands** tracked separately: Celtac, Celtac Lab, Troya, WURX, HEAT
- **CSV import/export** matching the original Excel structure (Thai headers preserved)
- **Append-only ledger** — every import creates new transactions, never overwrites totals
- **Period tagging** — each batch is labeled by month/year so you can filter and export by period
- **4 user roles**:
  - `superadmin` — everything, including user management
  - `admin` — customers + transactions + imports/exports
  - `staff` — customers + manual transactions only
  - `user` — view their own profile only
- **Laravel-style routing** with non-obvious URLs (no `/admin`, no `login.php`)

---

## Folder structure

```
heatpoints/
├── App/                  # Application code (controllers, models, middleware)
├── Config/               # Database & app config
├── Database/
│   └── schema.sql        # ← Import this first
├── Public/               # ← The ONLY web-accessible folder
│   ├── index.php         # Front controller
│   └── assets/
├── Resources/Views/      # Templates
├── Routes/web.php        # All route definitions
├── Storage/              # Uploads, exports, logs (web-blocked)
└── .htaccess             # Routes everything through Public/
```

All non-`Public` folders have `Deny from all` .htaccess rules to block direct browser access.

---

## URL map (intentionally non-obvious)

| URL          | What it is                |
| ------------ | ------------------------- |
| `/portal`    | Login page                |
| `/console`   | Dashboard (after login)   |
| `/ledger`    | Customers + transactions  |
| `/intake`    | CSV imports               |
| `/payload`   | CSV exports               |
| `/vault`    | User management (superadmin only) |
| `/profile`   | Your own account          |
| `/leave`     | Logout                    |

---

## Installation

### 1. Database

```bash
mysql -u root -p
CREATE DATABASE heatpoints CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
exit;

mysql -u root -p heatpoints < Database/schema.sql
```

### 2. Configure DB credentials

Edit `Config/database.php`:

```php
return [
    'host'     => 'localhost',
    'database' => 'heatpoints',
    'username' => 'YOUR_DB_USER',
    'password' => 'YOUR_DB_PASS',
    'port'     => 3306,
    'charset'  => 'utf8mb4',
];
```

### 3. Apache vhost

Point `DocumentRoot` at the project root (NOT at `Public/` directly — the root `.htaccess` handles routing into `Public/` and protects the rest of the tree).

```apache
<VirtualHost *:80>
    ServerName heatpoints.local
    DocumentRoot /var/www/heatpoints
    <Directory /var/www/heatpoints>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Make sure `mod_rewrite` is enabled:
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### 4. File permissions

```bash
sudo chown -R www-data:www-data Storage/
sudo chmod -R 775 Storage/
```

### 5. Log in

Visit `http://heatpoints.local/portal` and log in with:

| Username     | Role        |
| ------------ | ----------- |
| `superadmin` | Superadmin  |
| `admin`      | Admin       |
| `staff`      | Staff       |
| `demo_user`  | User        |

**Default password for ALL accounts: `ChangeMe@2026`**

⚠️ **Change every password immediately after first login.** Go to `/profile` to update yours, and `/vault` to manage the others.

---

## CSV import format

The importer reads the **exact same column structure** as the original Excel:

| ลำดับ | ลูกค้า | จำนวนคะแนน Celtac | จำนวนคะแนน Celtac Lab | จำนวนคะแนน Troya | จำนวนคะแนน WURX | จำนวนคะแนน HEAT | รวมจำนวนคะแนนทั้งหมด |
| ----- | ------ | ----------------- | --------------------- | ---------------- | --------------- | --------------- | -------------------- |
| 1     | Customer Name | 2,580 | - | - | 10,844 | - | 13,424 |

- `-` and empty cells = 0 points (no transaction created)
- Numbers can have commas (`1,234`) — they get parsed cleanly
- The `รวม` (total) column is **ignored on import** because we recompute it from the per-brand columns
- English headers also work: `Customer`, `Celtac`, `Celtac Lab`, `Troya`, `WURX`, `HEAT`

Download a fresh template from `/payload/template`.

---

## How "append" works

When you import a CSV:

1. Each row's customer is matched (case-insensitive, whitespace-collapsed) or created
2. For each brand column with a non-zero value, **one transaction row** is inserted into `point_transactions` tagged with the batch's period (year + month)
3. Customer totals are always computed by `SUM(points)` over their transactions — never stored as a single number that gets overwritten

This means:
- Importing the same CSV twice **doubles the points** (you've been warned at the upload screen)
- You can remove a whole batch from `/intake/{id}` and all its transactions vanish, totals recalculate automatically
- You can add manual adjustments from any customer's profile page

---

## Filtering by period

Both `/ledger` (customer list) and `/payload/customers` (CSV export) support `?year=YYYY&month=MM` query params. When set, the brand totals shown/exported are filtered to **only transactions in that period**. Drop the params to see all-time totals.

---

## Security notes

- Passwords use `password_hash()` with bcrypt (cost 10)
- All POST forms include CSRF tokens, validated automatically by the router
- Sessions regenerate on login, are destroyed on logout
- Front controller pattern means there's only **one** PHP entry point reachable from the web
- All non-public folders block direct access via `.htaccess`
- Login URL is `/portal`, dashboard is `/console` — neither shows up to attackers grepping for `/admin` or `login.php`

For production:
1. Run over HTTPS only (add `Header always set Strict-Transport-Security` and set `session.cookie_secure = 1`)
2. Set strong DB credentials in `Config/database.php`
3. Set `display_errors = Off` in `php.ini`
4. Rotate the default passwords on day one

---

## Tech stack

- PHP 8.0+ (uses `??`, typed props, arrow funcs)
- MySQL 5.7+ / MariaDB 10.3+
- Apache with `mod_rewrite` (or Nginx with equivalent rewrite rules)
- No Composer dependencies — pure PHP, custom autoloader
- No JS framework — vanilla JS for the few interactive bits

---

Built for the HEAT loyalty program. Questions? Check the inline comments in `App/Controllers/ImportController.php` (the heart of the system) or `App/Core/Router.php` (routing & CSRF).
