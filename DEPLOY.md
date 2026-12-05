# Deploying JorizMac online

## Important: GitHub Pages cannot run this site

This project uses **PHP + MySQL**. GitHub Pages only serves static files
(HTML, CSS, JavaScript). It cannot execute PHP, keep PHP sessions, or connect
to a MySQL database.

So **GitHub is used to store and share the code**, but the live site must run
on a host that supports PHP and MySQL.

Options:

| Option | Cost | Difficulty | Good for |
|---|---|---|---|
| InfinityFree (or similar free PHP host) | Free | Easy | Demos, school projects |
| Paid cPanel hosting | ~₱100–300/month | Easy | Stable public site |
| Render / Railway (Docker + MySQL) | Free tier / paid | Medium | Developer-style deploy |
| GitHub Codespaces + tunnel | Free hours | Medium | Temporary demo only |

The steps below use **InfinityFree** because it is free and supports PHP +
MySQL. The same idea works on any cPanel host.

---

## Option 1: Free hosting (InfinityFree)

### 1. Create the account
1. Go to <https://infinityfree.com> and sign up.
2. Create a hosting account and choose a free subdomain
   (for example `jorizmac.infinityfreeapp.com`).
3. Open the control panel and note the **MySQL host name** (it is usually
   something like `sqlXXX.infinityfree.com`, **not** `localhost`).

### 2. Create the database
1. In the control panel, open **MySQL Databases**.
2. Create a database, for example `jorizmac`.
3. Note the full values:
   - Database name (often `if0_12345678_jorizmac`)
   - Database user (often `if0_12345678`)
   - Database password
   - Database host

### 3. Import the tables
1. Open **phpMyAdmin** from the control panel.
2. Select the database you created.
3. Go to **Import** and upload `database/hosting.sql` from this repo.
4. Click **Go**.

`hosting.sql` is the same as `schema.sql` but without `CREATE DATABASE` /
`USE`, so it works on shared hosting.

### 4. Upload the site files
Upload everything **inside** this project folder to the host's web root
(`htdocs` on InfinityFree, `public_html` on most cPanel hosts).

Do **not** upload the `.git` folder.

Ways to upload:
- **File Manager** in the control panel → Upload a ZIP → Extract.
- **FTP** with FileZilla using the FTP details from the control panel.

### 5. Edit the database settings on the server
Edit `config/config.php` **on the hosting server** and set the values from
step 2:

```php
define('DB_HOST', 'sqlXXX.infinityfree.com');
define('DB_PORT', '3306');
define('DB_NAME', 'if0_12345678_jorizmac');
define('DB_USER', 'if0_12345678');
define('DB_PASS', 'your-database-password');
```

Do not commit these real credentials to GitHub.

### 6. Finish setup
1. Open your site URL.
2. Log in as `admin` / `admin123`.
3. **Change the admin password immediately.**
4. **Delete `install.php`** from the server. It only works on localhost, but
   removing it is still safer.
5. Test registration, admin approval, top-up, and PC reservation.

---

## Option 2: Paid cPanel hosting

The steps are the same as Option 1. Use the host's **MySQL Databases**,
**phpMyAdmin**, and **File Manager**. Upload to `public_html`.

---

## Option 3: Render / Railway (GitHub deploy)

These hosts can deploy directly from the GitHub repo. Because the app needs
MySQL, you also need a MySQL service (for example Aiven, PlanetScale, or the
host's own database add-on).

1. Push the repo to GitHub (already done).
2. Create a new **Web Service** and connect
   `jmlazarte1483ant-bit/jorizmac-webdev2`.
3. Runtime: **PHP** (or use a small Dockerfile with `php:8.2-apache`).
4. Add a MySQL database and set the `DB_*` environment values.
5. Import `database/hosting.sql` with phpMyAdmin or the MySQL client.
6. Update `config/config.php` to read the environment values, or set the
   constants to the hosted database values.

> Free tiers may sleep or expire. For a stable class demo, free cPanel
> hosting is usually simpler.

---

## Keeping GitHub as the source of truth

After any local change:

```bash
git add .
git commit -m "Describe the change"
git push
```

Groupmates can then download or clone the repo:

```bash
git clone https://github.com/jmlazarte1483ant-bit/jorizmac-webdev2.git
```

To update a live site, re-upload the changed files (or use the host's Git
deployment feature if it has one).

---

## Security checklist before going public

- [ ] Change the default admin password (`admin` / `admin123`).
- [ ] Delete `install.php` from the server.
- [ ] Keep real DB credentials only in `config/config.php` on the server.
- [ ] Never commit real player data or database dumps.
- [ ] Use HTTPS (free hosts provide it automatically).
- [ ] Keep `display_errors` off in production if your host allows it.
- [ ] Back up the database from phpMyAdmin regularly.

---

## Quick troubleshooting

**"Database connection failed"**
- Check `DB_HOST` — shared hosts rarely use `127.0.0.1`.
- Check the full database name and user name (they often include a prefix).
- Re-check the password.

**"Access denied"**
- The database user may not be assigned to the database. Assign it in the
  control panel with all privileges.

**Blank page**
- Enable PHP error display temporarily on the host, or check the host's error
  log.

**CSS or images missing**
- Make sure the `assets/` folder was uploaded and that the site is in the
  web root, not inside an extra subfolder.
