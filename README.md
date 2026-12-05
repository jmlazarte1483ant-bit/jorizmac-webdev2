# JorizMac Extreme Internet Cafe

Frontend + PHP/MySQL backend for the JorizMac internet cafe site, built to run on **XAMPP**.

## What the backend does

- **Accounts live in MySQL** (the old `localStorage` demo accounts are gone).
- **Registration requires admin approval.** A new sign-up is stored as `pending` with a 1-hour
  expiry. The player cannot log in until an admin approves it.
  - After 1 hour the request automatically becomes `expired`.
  - Expired or rejected players can register again with the same username.
  - Admins can approve, reject (with an optional reason), or delete a request.
- **Admin panel** (`admin.php`) shows pending/expired/rejected requests with a live countdown,
  and lets the admin ban/unban/delete players and add balance.
- **Player dashboard** (`dashboard.php`) reads the balance and PC list from MySQL.
  - GCash / PayMaya top up is still a demo, but the amount is saved in the `topups` table.
  - Reserving a PC deducts the hourly rate, marks the PC `busy`, and stores the reservation.
  - A reservation ends automatically after 1 hour and the PC becomes available again.
  - One active reservation per player.
- **Computer status** can be set to Available / Maintenance / Not available in the admin panel.

## Requirements

- XAMPP with **Apache** and **MySQL** running
- PHP 8.1+ (XAMPP ships 8.2, which is fine)
- MySQL / MariaDB from XAMPP

## Setup (2 minutes)

1. Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.
2. Install the database using either option:
   - **Option A (easiest):** open <http://localhost/webdev1/install.php> and click
     **Install database**. (The installer only opens from `localhost`.)
   - **Option B (phpMyAdmin):** open <http://localhost/phpmyadmin>, click **Import**, choose
     `database/schema.sql`, then **Go**.
3. Open <http://localhost/webdev1/>.

Default admin account:

| Username | Password |
|----------|----------|
| `admin`  | `admin123` |

> Log in as admin and change the password from **Admin panel → Change admin password**.
> Then delete `install.php` from the project folder.

If your MySQL user/password is different, edit `config/config.php`:

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'jorizmac');
define('DB_USER', 'root');
define('DB_PASS', '');
```

## Put the site online

**GitHub Pages cannot host this project** because it only serves static files.
This site needs PHP and MySQL, so the live site must run on a PHP host
(InfinityFree, cPanel, Render, etc.). GitHub is only used to store and share
the code.

See **[DEPLOY.md](DEPLOY.md)** for step-by-step hosting instructions,
including importing `database/hosting.sql` on shared hosting.

## How the approval flow works

1. Player submits `register.php`.
2. Row is inserted in `users` with:
   - `status = 'pending'`
   - `approval_expires_at = NOW() + 60 minutes`
3. Trying to log in while pending shows the remaining minutes.
4. Admin opens `admin.php` and clicks **Approve** or **Reject**.
5. If 1 hour passes, `sync_system_state()` marks the request `expired`.
   The player must register again. Their old request can be deleted by the admin.
6. Approved players log in and are redirected to `dashboard.php`.
   Admins are redirected to `admin.php`.

The window is configurable in `config/config.php`:

```php
define('APPROVAL_WINDOW_MINUTES', 60);
```

## Project structure

```
webdev1/
├── index.php               Public landing page
├── register.php            Sign-up -> pending approval
├── login.php               Login with pending/rejected/banned checks
├── logout.php              Destroys the session
├── dashboard.php           Player area (requires active player)
├── admin.php               Admin panel (requires active admin)
├── header.php              Shared nav + flash messages
├── install.php             One-click DB installer (delete after setup)
│
├── config/
│   ├── config.php          DB settings, approval window, default admin
│   ├── db.php              PDO connection
│   └── bootstrap.php       Sessions, CSRF, auth, helpers, housekeeping
│
├── api/
│   ├── pcs.php             GET  – PC list, balance, active reservation
│   ├── topup.php           POST – add balance (demo payment)
│   └── reserve.php         POST – reserve a PC for 1 hour
│
├── database/
│   ├── schema.sql          Import in phpMyAdmin on localhost (creates DB)
│   ├── hosting.sql         Import on shared hosting (DB already created)
│   └── .htaccess           Blocks HTTP access to SQL files
│
├── DEPLOY.md               How to put the site online
│
└── assets/
    ├── css/style.css
    ├── js/main.js          CSRF/API helpers + flash messages
    ├── js/home.js          Dashboard clock, top up, PC grid
    ├── js/admin.js         Countdowns, search, confirmations
    └── img/
```

## Database tables

| Table | Purpose |
|-------|---------|
| `users` | Players and admins, status, balance, approval/rejection fields |
| `pcs` | 50 stations (1–30 regular ₱20/hr, 31–50 VIP ₱30/hr) |
| `reservations` | 1-hour bookings, auto-completed after `ends_at` |
| `topups` | GCash/PayMaya demo top up history |

Useful status values:

- `pending` – waiting for admin, valid for 1 hour
- `active` – approved player or admin
- `banned` – blocked by admin
- `rejected` – denied by admin (reason is shown on login)
- `expired` – 1-hour approval window passed

## Security notes

- Passwords use `password_hash()` / `password_verify()`.
- All SQL uses prepared statements.
- All POST forms and API calls use a CSRF token.
- Sessions are HttpOnly/SameSite and regenerated on login.
- Admin-only and player-only pages are guarded on the server, not only in JavaScript.
- The login/registration pages validate again on the server; JavaScript is only for convenience.

## Troubleshooting

**“Database not ready”** – Start MySQL in XAMPP, then run `install.php`.

**Access denied for user 'root'** – Set the MySQL password in `config/config.php`.

**Installer says it is locked** – The database already exists. Use phpMyAdmin to manage it.
Delete `install.php` after setup.

**Admin password forgotten** – In phpMyAdmin run:

```sql
UPDATE jorizmac.users
SET password_hash = '<new bcrypt hash>'
WHERE username = 'admin';
```

Generate a hash with:

```bat
C:\xampp\php\php.exe -r "echo password_hash('your-new-password', PASSWORD_DEFAULT);"
```
