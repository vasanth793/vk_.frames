# Deployment Guide (shared hosting)

## Recommended layout

```
public_html/
├── index.html                  ← your existing site (untouched)
└── video-production-platform/  ← the platform (this folder)
```

The platform ships `.htaccess` rules that:

- disable directory listing
- block direct web access to `config/`, `includes/`, `database/`
- block serving of `.sql`, `.env`, `.log` files
- disable PHP execution inside `uploads/`
- send `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` headers

## Go-live checklist

1. **HTTPS** — install a certificate (Let's Encrypt is free). Cookies are marked
   `Secure` automatically when the request is HTTPS.
2. **Config** — production values in `config/config.php`; `APP_ENV=production`,
   `APP_DEBUG=0` (default). Change `security.cron_token` to a long random string.
3. **Database** — dedicated MySQL user with privileges only on the app database.
4. **Install** — `php database/migrate.php` (no `--with-demo` in production).
5. **Passwords** — create real users in Settings → Users & roles; delete or disable
   every demo account.
6. **Cron** — the 5-minute reminder job (see INSTALL.md §7).
7. **Backups** — Settings → Backup: download a JSON backup after setup and weekly
   thereafter; also enable your host's database backups.
8. **PHP version** — set PHP 8.2 in cPanel MultiPHP Manager.
9. **php.ini** — raise `upload_max_filesize` / `post_max_size` if you upload large
   footage (the app's own limit is controlled by the `upload_max_mb` setting).

## Performance notes

- All list queries are indexed, paginated (server-side) and searched with
  `LIKE` on indexed/limited columns — the dataset can grow for years.
- Charts render as lightweight inline SVG; there are no third-party JS libraries
  and no CDN dependencies.
- Enable OPcache (`opcache.enable=1`) and MySQL query cache for best results.

## Updating

1. Download a JSON backup (Settings → Backup).
2. Replace the application files (keep `config/config.php` and `uploads/`).
3. Apply any new schema changes manually (the schema in `database/schema.sql` is
   the canonical reference).
4. Reload and smoke-test: login, one CRUD action per module, invoice print.

## Mobile & responsive

The whole application (staff + client portal) is responsive: collapsible sidebar,
touch-friendly controls, responsive tables, no horizontal overflow down to 360 px.
