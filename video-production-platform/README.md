# VK.Frames — Video Production Business Management Platform

A complete, production-ready business operating platform for a video production and
editing company — from first enquiry to final delivery, invoicing, payment collection
and profit analytics.

Built with **PHP 8.2+, MySQL 8+, vanilla JavaScript (ES6+) and CSS3** — no frameworks,
installable on any Apache + PHP + MySQL shared hosting.

> This platform lives in the `video-production-platform/` folder and does not affect
> the static GitHub Pages site at the repository root.

## What's inside

| Area | Highlights |
|---|---|
| Dashboard | 12 KPIs, revenue vs expenses, project mix, team workload, activity feed |
| CRM | Leads (7-stage pipeline + conversion), Clients (profiles, financial history) |
| Projects | 11 project types, 11 statuses, services, team assignment, timelines |
| Video Production | 12-stage pipeline per video, editor assignment, priority, deadlines |
| Editing Workspace | Assignments, status board, editor notes, time tracking, revision counters |
| Team & Tasks | Employees/freelancers with payment models, kanban tasks with checklists & comments |
| Schedule | Month calendar + agenda for shoots, meetings, deadlines, deliveries |
| Deliveries | Versioned deliveries with secure token links and configurable expiry |
| Approvals | Client approve / request-revision flow, revision history, extra revision fees |
| Finance | Quotations (convert to project), invoices (GST, discounts, part payments), payments (UPI/cash/bank/card), expenses |
| Analytics | Revenue & Profit module + 9 reports with CSV export |
| Automation | Server-side cron reminders (exact/15m/1h/1d, recurring), browser + Web Audio alerts, notification center |
| Client Portal | Isolated login, progress, approvals, invoices, payments, token-based review links |
| System | Backup (JSON/SQL) + restore, settings, users & roles (8 roles, 22 permissions), audit log |

## Quick start

1. Create a MySQL database.
2. Edit `config/config.php` (or set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` env vars).
3. Run the installer:
   ```bash
   php database/migrate.php --with-demo
   ```
4. Sign in at `login.php` — demo: `owner@vkframes.test` / `Owner@123`.

Full instructions: [docs/INSTALL.md](docs/INSTALL.md) · Deployment: [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) ·
API: [docs/API.md](docs/API.md) · Security: [docs/SECURITY-CHECKLIST.md](docs/SECURITY-CHECKLIST.md) ·
Testing: [docs/TESTING-CHECKLIST.md](docs/TESTING-CHECKLIST.md)

## Demo accounts (from `database/seed.sql`)

| Role | Email | Password |
|---|---|---|
| Business Owner | owner@vkframes.test | Owner@123 |
| Super Admin | admin@vkframes.test | Admin@123 |
| Finance Manager | finance@vkframes.test | Finance@123 |
| Video Editor | editor@vkframes.test | Editor@123 |
| Client (portal) | client@airestudio.test | Client@123 |

**Change these immediately after installing.**

## Design system

Deep burgundy surfaces (`#260707 → #70121C`), accent red `#D92332`, cream typography
`#FFF0D1`, editorial serif headings with premium sans-serif UI. Centralized CSS design
tokens in `assets/css/app.css` with full dark **and** light themes, responsive down to
mobile, and dedicated print stylesheets for invoices, quotations and receipts.

## Security model

- Password hashing (bcrypt via `password_hash`), transparent rehash on login
- Session hardening: HttpOnly/SameSite cookies, regeneration on login, idle timeout
- CSRF tokens on every mutation; role/permission checks on every API resource
- 100% PDO prepared statements; output escaping; strict upload validation
- Client portal users are hard-scoped to their own `client_id` in SQL
- Login rate limiting, audit log, login history, secure password reset flow
- `uploads/` executes nothing; `config/`, `includes/`, `database/` are web-blocked

See [docs/SECURITY-CHECKLIST.md](docs/SECURITY-CHECKLIST.md) for the operations checklist.

## Reliable reminders (not just browser tabs)

Reminders are processed server-side by `cron.php` (or the token-authenticated API
endpoint), so alerts fire even when nobody has the app open. Browsers add an extra
on-screen layer with notifications and a Web Audio ping when the app **is** open.

```cron
*/5 * * * * /usr/local/bin/php /home/USER/public_html/video-production-platform/cron.php
```

## Honest integrations

- **WhatsApp**: generates pre-filled `wa.me` chat links — the message is opened in
  WhatsApp for you to send. The app never claims a message was sent automatically.
- **Email**: architecture + templates are ready; enable by configuring SMTP
  (`smtp_enabled` setting) with your provider's credentials.
