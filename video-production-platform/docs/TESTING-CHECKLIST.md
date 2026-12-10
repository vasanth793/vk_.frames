# Testing Checklist

Run through this after installation (with demo data) and before go-live.

## Authentication & permissions
- [ ] Login with each demo role (owner, admin, editor, finance, client)
- [ ] Wrong password → clear error; 8+ failures → rate-limited message
- [ ] "Remember me" keeps the session after closing the browser
- [ ] Editor account cannot open Invoices/Settings (sidebar hidden + direct URL → 403)
- [ ] Client portal login rejects staff emails (`portal` flag)
- [ ] Change password in Settings → old password stops working; new one works
- [ ] Logout clears the session; back button requires re-login

## Dashboard
- [ ] All 12 KPI cards show numbers matching the demo data
- [ ] Revenue vs expenses chart and project donut render
- [ ] Recent payments, upcoming schedule, team workload, activity feed populate

## CRM
- [ ] Create / edit / delete a lead; filter by status; search by name
- [ ] Convert a lead → client appears in Clients, lead status = converted
- [ ] WhatsApp button opens wa.me with the pre-filled message
- [ ] Client detail shows project counts, billed and pending balance

## Projects & videos
- [ ] Create project with client + category; edit; delete
- [ ] Add videos; advance a video through the 12 stages (stage pill updates)
- [ ] Assign an editor in Editing Workspace; log hours; totals update
- [ ] Revisions counter increments past limit → "extra fees" indicator

## Tasks & schedule
- [ ] Create task; drag across kanban columns; status persists after reload
- [ ] Checklist item add/toggle/delete; comment post
- [ ] Calendar: create event, click day creates pre-filled event, edit, delete
- [ ] Agenda shows next 14 days

## Deliveries & approvals
- [ ] Create delivery → access token generated → "Share link" shows URL
- [ ] Open the token link in a private window → video review page loads
- [ ] Approve via link → delivery becomes approved, staff notified
- [ ] Request revision via client portal → revision row + notification + counter
- [ ] Expiry: set a past expiry → link shows "expired"

## Finance
- [ ] Quotation: add items → totals update; send → approve → convert to project
- [ ] Invoice: create with items; grand total = subtotal − discount + tax (server-computed)
- [ ] Print view matches on-screen numbers; GSTIN shown only when GST enabled
- [ ] Record partial payment → status `partial`, balance decreases
- [ ] Pay full balance → status `paid`
- [ ] Payment exceeding balance is rejected
- [ ] Refund → amount reduces paid, balance increases
- [ ] Duplicate invoice → new number, draft status
- [ ] Overdue cron: set a past due date, run `php cron.php` → status `overdue` + notification

## Expenses & P&L
- [ ] Add/edit/delete expense with category and receipt-less flow
- [ ] Revenue & Profit: collected − expenses = net profit (verify against records)
- [ ] Project profitability margins compute correctly

## Reminders & notifications
- [ ] Create reminder with `15m` offset; run `php cron.php` at due-15m → notification created
- [ ] Snooze 1 h; mark complete; recurring reminder advances its date
- [ ] Bell shows unread count; click marks read; "mark all read" works

## Files
- [ ] Upload a `.mp4`, `.pdf`, `.jpg` — appears with size
- [ ] Upload a `.php` file → rejected
- [ ] Oversized file → rejected with the size limit message
- [ ] Delete removes DB row and disk file

## Client portal isolation
- [ ] Client A cannot see client B's projects/invoices (only own data renders)
- [ ] Direct API call as client to `?resource=expenses` → 403
- [ ] Client POST to any non-approval resource → 403

## Settings & backup
- [ ] Change business name/prefixes → reflected in new invoice numbers
- [ ] Enable/disable GST → invoice print changes
- [ ] Download JSON + SQL backups; check backup history table
- [ ] Restore a JSON backup into a scratch database → data matches
- [ ] Users: create user with each role; disable → login blocked

## Responsive & browser
- [ ] 1366 px laptop, 1024 px tablet, 390 px phone — no horizontal overflow
- [ ] Mobile sidebar opens/closes; tables scroll horizontally
- [ ] Dark and light themes both readable; theme choice persists
- [ ] Invoice print preview on paper (A4) fits correctly
