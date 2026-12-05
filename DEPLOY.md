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

## Option 1: Free hosting (InfinityFree) — full walkthrough

You need:

- A free InfinityFree account
- The project files (a ZIP of this folder, without `.git`)
- About 20–30 minutes

### Step 1: Create the InfinityFree account

1. Go to <https://www.infinityfree.com>.
2. Click **Sign Up** and register with your email (or Google/GitHub).
3. Verify your email if they ask.
4. Log in to the client area at <https://dash.infinityfree.com>.

### Step 2: Create a hosting account

1. In the client area, click **Create Account** (or **New Account**).
2. Choose the **free subdomain** option.
3. Pick a name, for example `jorizmac`.
   Your site will be at `https://jorizmac.infinityfreeapp.com`.
   If the name is taken, add numbers (`jorizmac2026`).
4. Choose a password for the hosting account and save it somewhere safe.
5. Click **Create Account**.
6. Wait until the account status becomes **Active**. This can take a few
   minutes (sometimes longer). You will get an email when it is ready.

### Step 3: Open the control panel

1. In the client area, click **Manage** next to your account.
2. Click **Control Panel**.
3. The control panel has the tools you need: **File Manager**,
   **MySQL Databases**, **phpMyAdmin**, **FTP Accounts**, and PHP settings.

### Step 4: Create the MySQL database

1. In the control panel, open **MySQL Databases**.
2. Create a database named `jorizmac` (or any name you like).
3. InfinityFree will show something like:

   | Setting | Example value |
   |---|---|
   | Database name | `if0_12345678_jorizmac` |
   | Database user | `if0_12345678` |
   | Database password | the password you set |
   | Database host | `sqlXXX.infinityfree.com` |

4. **Write these down exactly.** The database name and username usually have
   the `if0_...` prefix, and the host is **not** `localhost`.
5. If the panel asks you to assign a user to the database, assign the user
   with **All Privileges**.

### Step 5: Import the database tables

1. In the control panel, open **phpMyAdmin**.
2. In the left sidebar, click the database you created
   (`if0_12345678_jorizmac`).
3. Click the **Import** tab.
4. Click **Choose File** and select `database/hosting.sql` from this project.
5. Leave the other options at their defaults and click **Go**.
6. You should see “Import has been successfully finished”. The tables
   `users`, `pcs`, `reservations`, and `topups` will be created, with the
   default admin and 50 PCs.

> Use `hosting.sql`, **not** `schema.sql`. `hosting.sql` does not run
> `CREATE DATABASE` or `USE`, which shared hosting blocks.

### Step 6: Upload the site files

There are two ways. File Manager is easier.

#### Way A: File Manager (recommended)

1. In the control panel, open **File Manager**.
2. Open the **`htdocs`** folder. This is your website root.
3. Delete the default `index.html` / placeholder file if one exists.
4. Click **Upload**, choose your project ZIP, and wait for it to finish.
5. Right-click the uploaded ZIP and choose **Extract**.
6. Make sure the site files are **directly inside `htdocs`**:
   - `htdocs/index.php`
   - `htdocs/login.php`
   - `htdocs/config/config.php`
   - `htdocs/assets/...`
7. If extraction created a folder like `htdocs/webdev1/`, open it, select
   everything, and **Move** it up into `htdocs`.
8. Delete the ZIP file after extracting.

Do **not** upload the `.git` folder.

#### Way B: FTP with FileZilla

1. In the control panel, open **FTP Accounts** and note:
   - FTP host (for example `ftpupload.net`)
   - FTP username (`if0_...`)
   - FTP password
   - Port `21`
2. Open FileZilla and connect with those details.
3. On the right side, open the `htdocs` folder.
4. Drag the project files from your computer into `htdocs`.
5. Wait until all files finish uploading.

### Step 7: Edit the database settings on the server

Now put the Step 4 values into `config/config.php` **on the server**:

1. In **File Manager**, open `htdocs/config`.
2. Right-click `config.php` → **Edit**.
3. Change these lines:

```php
define('DB_HOST', 'sqlXXX.infinityfree.com');
define('DB_PORT', '3306');
define('DB_NAME', 'if0_12345678_jorizmac');
define('DB_USER', 'if0_12345678');
define('DB_PASS', 'your-database-password');
```

4. Save the file.

If File Manager's editor is awkward, edit `config.php` locally, upload it to
`htdocs/config/`, and choose **Overwrite**.

> Never commit these real credentials to GitHub.

### Step 8: Check the PHP version

1. In the control panel, find **PHP Configuration** / **Select PHP Version**.
2. Choose **PHP 8.2** or **PHP 8.3** (this project needs PHP 8.1+).
3. Save.

### Step 9: Open the site and finish setup

1. Visit `https://your-subdomain.infinityfreeapp.com`.
2. If you see the JorizMac landing page, the upload worked.
3. Log in with:
   - Username: `admin`
   - Password: `admin123`
4. **Change the admin password immediately** in the admin panel.
5. In File Manager, **delete `install.php`** from `htdocs`. (It already
   refuses to run from non-localhost addresses, but deleting it is safer.)
6. Test:
   - Register a new player.
   - Approve them in the admin panel.
   - Log in as that player.
   - Try a top-up and a PC reservation.

### Step 10: Optional — enable free HTTPS

1. In the control panel, look for **SSL Certificates** / **Free SSL**.
2. Add your subdomain and follow the prompts.
3. Wait for the certificate to be issued, then open the site with `https://`.

If the host does not offer SSL, put the site behind **Cloudflare** (free plan)
and enable “Flexible” SSL.

### Common InfinityFree problems

**"Database connection failed"**
- `DB_HOST` must be the `sqlXXX.infinityfree.com` value, not `localhost`.
- Database name and username usually need the `if0_...` prefix.
- Re-check the password (no extra spaces).

**"Access denied for user ..."**
- The database user is not assigned to the database. In **MySQL Databases**,
  assign the user with **All Privileges**.

**The page is blank or shows a 500 error**
- Check the control panel's **Error Logs**.
- Make sure PHP is 8.1 or newer.
- Make sure `config/config.php` has no syntax errors (missing quote/semicolon).

**404 Not Found**
- `index.php` is not directly inside `htdocs`. Move the files up one level.

**CSS, JS, or images are missing**
- Upload the whole `assets/` folder and keep the same folder structure.

**"The installer can only be opened from localhost"**
- That is expected on the live site. Use phpMyAdmin to import the database,
  then delete `install.php`.

**The site does not load right after creating the account**
- Wait a few minutes for DNS/account activation, then refresh.

### InfinityFree free-plan limits

- About 5 GB disk space.
- Daily hit/CPU limits; the site may be throttled on very busy days.
- No outgoing email (`mail()` is disabled) — this project does not need it.
- No built-in cron — this project does not need it.
- One free subdomain per account; custom domains are possible but need
  nameserver changes.

For a class demo these limits are fine. For a long-term public site, paid
cPanel hosting is more reliable.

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
