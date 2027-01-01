# Khayati

Moroccan platform connecting clients with tailors: marketplace (discovery, requests, reviews, WhatsApp) plus tailor workshop/CRM (client cards, orders, tracking by code).

Built with Laravel, Blade, Tailwind CSS, Preline UI and MySQL. Arabic/French/English with Arabic RTL; French is the default language. Visual identity: Atelier Moderne with The Dress Form logo.

## Status

Stage 9 — security hardening and QA (headers, throttling, authorization
matrices, XSS/SQLi/upload tests, accessibility pass; see
`docs/STAGE9_HARDENING.md`). Marketplace, workshop/CRM, tracking, in-app
notifications, Arabic/French/English RTL, and verified legacy migration
tooling (synthetic fixtures only) are implemented on `rebuild/laravel`.
Development preview uses demo data only; no real customer data has been
imported and this is not production. See `docs/STAGE8_MIGRATION.md` before
any future data migration.

## Demo login (local only)

Copy `.env.example` to `.env`, set a local `DEMO_USER_PASSWORD`, run
migrations and `php artisan db:seed --class=DemoSeeder`, then log in as e.g.
`salma@demo.khayati.test` (or username `salma-atelier`) / `nadia@demo.khayati.test`
with that password. See `docs/STAGE2_AUTH.md`.

## Legacy

The original project (`back_end/`, `front_end/`, `database/khayati.sql`) is preserved untouched on this branch during the rebuild and remains available on `master`.

## Plan

See `docs/KHAYATI_FINAL_IMPLEMENTATION_PLAN.md`.
