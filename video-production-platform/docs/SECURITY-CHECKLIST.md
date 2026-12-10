# Security Checklist

## Implemented in the application

- [x] Passwords hashed with bcrypt (`password_hash`), auto-rehashed on login
- [x] Minimum 8-character passwords enforced on create/change
- [x] Session cookie: `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, custom name
- [x] `session_regenerate_id(true)` on every login
- [x] Idle-session timeout (12 h) + config-lifetime sessions
- [x] "Remember me" uses selector/validator pair; only the SHA-256 hash is stored
- [x] CSRF token required on every POST/PUT/DELETE (header or field), hash-compared
- [x] 100% PDO prepared statements; `ATTR_EMULATE_PREPARES = false`
- [x] All output escaped (`e()` = `htmlspecialchars` with quotes) in PHP views
- [x] All dynamic HTML escaped in JavaScript (`esc()`)
- [x] Sort columns and filter columns whitelisted — no raw column names from requests
- [x] Uploads: extension whitelist, size limit, randomized stored names,
      `uploads/.htaccess` disables PHP execution
- [x] File delete path-traversal guard (`realpath` containment check)
- [x] Login rate limiting (per IP + email, configurable window/attempts)
- [x] Login history + audit activity log (IP + user agent)
- [x] RBAC: 8 roles × 22 permissions, enforced per API resource and per page
- [x] Client portal: every query hard-scoped by `client_id`; portal login refuses
      staff accounts; staff login refuses portal-only
- [x] Financial totals (invoice/quotation) always recalculated server-side from
      line items inside transactions; payment amounts validated against balances
- [x] Backup/restore restricted to `backup.manage` (super admin / business owner)
- [x] Restore requires explicit confirmation in the UI
- [x] `config/`, `includes/`, `database/` blocked from the web (`RedirectMatch` +
      per-directory `Require all denied`)
- [x] Security headers: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`
- [x] Database credentials only in server-side config — never in front-end JS
- [x] Production mode hides all error details; errors are logged server-side
- [x] Cron endpoint token-authenticated

## Operations checklist (do these after install)

- [ ] Change every demo password; delete unused demo users
- [ ] Set a long random `cron_token` in `config/config.php`
- [ ] Serve over HTTPS only; consider redirecting HTTP → HTTPS in `.htaccess`
- [ ] Keep `APP_DEBUG=0` in production
- [ ] Restrict DB user to only the app database
- [ ] Schedule backups (JSON or SQL) and verify a restore once
- [ ] Review the audit log (`activity_logs`) periodically
- [ ] Keep PHP and MySQL patched (8.2+ / 8.0+)

## Threat notes

- **SQL injection** — prevented by prepared statements everywhere, including ORDER BY
  (whitelisted) and LIMIT (cast to int).
- **XSS** — all user content is escaped at render time in both PHP and JS.
- **CSRF** — token per session; every mutating API call and form validates it.
- **IDOR** — staff endpoints check role permissions; client endpoints always add
  `client_id = ?` to the WHERE clause server-side.
- **File upload RCE** — execution disabled in `uploads/`, extensions whitelisted,
  files renamed, original names never used as paths.
- **Brute force** — login throttling + audit trail; use strong passwords and HTTPS.
