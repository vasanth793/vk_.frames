# Installation Guide

## Requirements

- Apache 2.4+ (or any server that runs PHP; Apache configs included)
- PHP 8.1+ (8.2+ recommended) with extensions: `pdo_mysql`, `mbstring`, `json`, `fileinfo`
- MySQL 8.0+ (MariaDB 10.6+ works)
- HTTPS certificate (strongly recommended — sessions and cookies are marked Secure on HTTPS)

## 1. Upload the files

Copy the `video-production-platform/` folder to your web root, e.g.:

```
public_html/
├── index.html            (existing site — untouched)
└── video-production-platform/
    ├── index.php
    ├── login.php
    ├── api/
    └── …
```

The app can live in a subfolder (as above) or at the domain root.

## 2. Create the database

In cPanel / phpMyAdmin / CLI:

```sql
CREATE DATABASE vkframes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'vkf_user'@'localhost' IDENTIFIED BY 'STRONG-PASSWORD';
GRANT ALL PRIVILEGES ON vkframes.* TO 'vkf_user'@'localhost';
FLUSH PRIVILEGES;
```

## 3. Configure

Edit `config/config.php`:

```php
'db' => [
    'host' => 'localhost',
    'name' => 'vkframes',
    'user' => 'vkf_user',
    'pass' => 'STRONG-PASSWORD',
],
'security' => [
    'cron_token' => 'generate-a-long-random-string',
    // …
],
```

Environment variables override the file: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`,
`DB_PASS`, `APP_URL`, `APP_ENV`, `APP_DEBUG`, `CRON_TOKEN`.

If the site lives in a subfolder you may set `base_url`
(e.g. `https://vkframes.test/video-production-platform`) — otherwise it is auto-detected.

## 4. Install the schema

```bash
php database/migrate.php              # schema only
php database/migrate.php --with-demo  # schema + demo data
```

Or import manually in phpMyAdmin: `database/schema.sql`, then `database/seed.sql`
(demo data is optional — never import it into a database that already has real data).

## 5. Permissions

Make the uploads directory writable by PHP:

```bash
chmod -R 755 uploads
# if PHP runs as a different user:
chown -R www-data:www-data uploads
```

## 6. Sign in and harden

1. Open `https://your-domain/video-production-platform/login.php`
2. Sign in as `owner@vkframes.test` / `Owner@123` (demo) — **change the password now**
   (Settings → My account).
3. Fill in business settings (name, address, GSTIN, prefixes, tax %).
4. Delete demo records you don't want (leads/quotations etc.), or reinstall without
   demo data.
5. Set up the cron job (next section).
6. Follow [SECURITY-CHECKLIST.md](SECURITY-CHECKLIST.md).

## 7. Reminder cron

cPanel → Cron Jobs → every 5 minutes:

```
/usr/local/bin/php /home/USER/public_html/video-production-platform/cron.php >/dev/null 2>&1
```

Or via HTTP (works even without CLI access):

```
curl -s "https://your-domain/video-production-platform/api/index.php?resource=cron&token=YOUR_CRON_TOKEN" >/dev/null
```

## 8. SMTP email (optional)

Email templates and the notification pipeline are wired; sending activates once you
enable SMTP with your provider (set `smtp_enabled` to `1` in Settings and configure
your mailer credentials in the environment — never in front-end code).

## Troubleshooting

| Problem | Fix |
|---|---|
| Blank page | Set `APP_DEBUG=1` temporarily to see the error; usually DB credentials |
| "Access denied" on login | DB user privileges; re-run `GRANT` |
| Uploads fail | `uploads/` not writable, or file exceeds `upload_max_mb` / `upload_max_filesize` in php.ini |
| Reminders not firing | Cron not installed or `cron_token` mismatch |
| 404 on all module pages | Files must keep their folder structure (`modules/<name>/index.php`) |
