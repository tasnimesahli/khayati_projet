# Khayati

Moroccan platform connecting clients with tailors: a **marketplace**
(discovery, requests, reviews, WhatsApp) plus a tailor **workshop/CRM**
(client cards, orders, public tracking by code).

Built with Laravel 13, Blade, Tailwind CSS, Preline UI and MySQL/MariaDB.
Arabic/French/English with Arabic RTL; French is the default language.
Visual identity: **Atelier Moderne** with **The Dress Form** logo.

## Status

Rebuild complete on branch `rebuild/laravel` (Stages 0–10), ready for review.
Not merged into `master`, not deployed to production, and no real customer
data has been imported — development uses demo data only. The legacy project
(`back_end/`, `front_end/`, `database/khayati.sql`) is preserved untouched on
this branch and remains on `master`. See `docs/FINAL_REPORT.md` for the full
report and open approvals, and `docs/DEPLOYMENT.md` before any deployment.

## Features

- Client and tailor accounts (username-or-email login, remember-me,
  password reset/change, profile/avatar, settings, account deletion)
- Landing with featured tailors; explore/search/filter/sort/pagination
- Tailor profiles with portfolio, reviews, WhatsApp/call (email and raw
  phone never shown publicly)
- Tailoring requests with accept/decline and in-app notifications
- Real reviews (one per client per tailor) with rating cache
- Portfolio upload/edit/delete; client profile and measurements (cm)
- Tailor dashboard; CRM client cards with manual account linking
- Orders/commandes: atomic `KHY-####` / `TRK-####-XXXXXX` codes,
  price/advance/balance, delivery date, status workflow and history
- Public order tracking by code (privacy-limited, rate-limited)
- In-app notifications with read/unread (no email/SMS notifications)
- French (default), English, Arabic RTL; dark mode; responsive

## Architecture

Laravel MVC with Eloquent models, Form Requests, policies, a service layer
(requests, reviews, portfolio, orders, code sequences, discovery), named
routes, reusable Blade components, and database sessions/cache/queue.
Verified legacy importer for both legacy schemas: `docs/STAGE8_MIGRATION.md`.

## Local setup

Requirements: PHP 8.3+, Composer 2, Node 20+, MySQL 8 / MariaDB 10.11+
(or SQLite for a quick demo).

```bash
git clone -b rebuild/laravel https://github.com/tasnimesahli/khayati_projet.git khayati
cd khayati
composer install
cp .env.example .env
php artisan key:generate
# Configure DB_* in .env (MySQL/MariaDB), or for SQLite set
# DB_CONNECTION=sqlite and: touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
php artisan storage:link
php artisan serve
```

Open http://127.0.0.1:8000 — French by default; switch language in the navbar.

## Demo accounts (local only)

Set a local `DEMO_USER_PASSWORD` in `.env`, then run
`php artisan db:seed --class=DemoSeeder` and log in with that password as:

- Tailor: `salma@demo.khayati.test` (or username `salma-atelier`)
- Client: `nadia@demo.khayati.test`

Demo tracking code: `TRK-1001-DEMO01` (try it on `/track`).
No demo password is committed; the seeder refuses to run in production.

## Tests

```bash
php artisan test
npm run build
composer audit
```

## Documentation

- `docs/FINAL_REPORT.md` — stages, decisions, verification, open approvals
- `docs/DEPLOYMENT.md` — deployment/cutover runbook
- `docs/KHAYATI_FINAL_IMPLEMENTATION_PLAN.md` — approved plan
- `docs/STAGE1_DATABASE.md` … `docs/STAGE9_HARDENING.md` — per-stage notes
