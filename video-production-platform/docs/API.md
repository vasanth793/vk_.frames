# REST API Reference

Single entry point: `api/index.php?resource=<name>`.
Authentication is the PHP session cookie (sign in via `login.php` or
`POST resource=auth {"action":"login"}`).

## Conventions

| Rule | Detail |
|---|---|
| Methods | `GET` list/read · `POST` create/actions · `PUT` update · `DELETE` delete |
| Mutations | Require the `X-CSRF-Token` header (value shown in `<meta name="csrf-token">`) |
| List params | `q` (search), `page`, `per_page`, `sort`, `dir`, plus any filter column |
| Single read | `GET …&id=123` returns that record inside `rows[0]` |
| Responses | `{"ok":true, ...}` or `{"ok":false,"error":"…"} `with proper HTTP status |
| Permissions | Enforced per resource against the signed-in user's role |
| Client users | Hard-scoped to their own `client_id`; read-only except approvals |

## Resources

### Authentication & profile
- `auth` — POST `{"action":"login","email","password","remember","portal"}`
- `profile` — GET own profile + login history · PUT name/phone/theme/timezone/password

### CRM & projects
- `leads` — CRUD · POST `{"action":"convert","id"}` converts lead → client
- `lead_history` — GET by `lead_id` · POST add note
- `clients` — CRUD
- `projects` — CRUD (filters: `p.status`, `p.priority`, `p.client_id`)
- `project_services` — GET by `project_id` · POST · DELETE

### Production
- `videos` — CRUD; setting `stage` auto-syncs `editing_status`
- `editing_logs` — GET by `video_id` · POST (adds hours, updates `actual_hours`)

### Team & work
- `team_members` — CRUD
- `tasks` — CRUD (kanban moves = PUT `status`)
- `task_comments` — GET by `task_id` · POST
- `checklists` — GET/POST/PUT/DELETE
- `schedules` — CRUD

### Delivery & approvals
- `deliveries` — CRUD; a secure `access_token` is generated on create;
  review link: `client-portal/delivery.php?token=…`
- `approvals` — GET history · POST `{"delivery_id","decision":"approved|revision_requested","feedback"}`
  (creates revision rows, increments counters, applies extra fees past the limit)
- `revisions` — CRUD

### Finance (totals recalculated server-side — client numbers are never trusted)
- `quotations` — GET · POST/PUT with `items[]` · POST `{"action":"send|approve|reject|convert","id"}`
- `quotation_items` — GET by `quotation_id`
- `invoices` — GET · POST/PUT with `items[]` · POST `{"action":"send|duplicate|cancel","id"}`
- `invoice_items` — GET by `invoice_id`
- `payments` — GET · POST (validates against balance, updates invoice via transaction) · DELETE (recalculates)
- `expenses` — CRUD

### Automation & system
- `reminders` — CRUD (`alert_offsets` = array of `exact|15m|1h|1d`; `repeat_rule`)
- `notifications` — GET own · PUT read · DELETE · POST `{"action":"mark_all_read"}`
- `files` — GET (with storage usage) · POST multipart `action=upload` · DELETE (removes from disk)
- `users` — GET/POST/PUT/DELETE (admins)
- `settings` — GET · PUT whitelisted keys
- `dashboard` — KPIs, revenue series, widgets
- `reports` — `type` = `monthly_revenue | annual_revenue | client_growth | project_performance | video_production | team_productivity | expense_analysis | payment_collection | outstanding | profitability`
- `activity` — recent audit log
- `search` — global search groups
- `options` — dropdown data (clients, projects, team, videos, invoices…)
- `backup` — GET history · POST `{"action":"export","kind":"json|sql"}` (download) ·
  POST multipart `action=restore_upload` (JSON restore, destructive, admins only)
- `cron` — token-authenticated: fires due reminders, marks overdue invoices

## Example

```bash
# login, keep cookies
curl -c jar -X POST 'https://site/api/index.php?resource=auth' \
  -H 'Content-Type: application/json' \
  -d '{"action":"login","email":"owner@vkframes.test","password":"Owner@123"}'

CSRF=$(curl -b jar -s 'https://site/login.php' | grep -o 'csrf-token" content="[^"]*' | cut -d'"' -f3)

# create a client
curl -b jar -X POST 'https://site/api/index.php?resource=clients' \
  -H "Content-Type: application/json" -H "X-CSRF-Token: $CSRF" \
  -d '{"name":"Test Client","phone":"+919800000000","status":"active"}'
```
