# Khayati

Moroccan platform connecting clients with tailors: marketplace (discovery, requests, reviews, WhatsApp) plus tailor workshop/CRM (client cards, orders, tracking by code).

Built with Laravel, Blade, Tailwind CSS, Preline UI and MySQL. Arabic/French/English with Arabic RTL; French is the default language. Visual identity: Atelier Moderne with The Dress Form logo.

## Status

Stage 2 — auth & accounts (register/login/reset, profile/avatar, settings,
in-app notifications UI) on top of Stage 1 union database and Stage 0
foundations. Development preview uses demo data only; this is not production.

## Demo login (local only)

Copy `.env.example` to `.env`, set a local `DEMO_USER_PASSWORD`, run
migrations and `php artisan db:seed --class=DemoSeeder`, then log in as e.g.
`salma@demo.khayati.test` (or username `salma-atelier`) / `nadia@demo.khayati.test`
with that password. See `docs/STAGE2_AUTH.md`.

## Legacy

The original project (`back_end/`, `front_end/`, `database/khayati.sql`) is preserved untouched on this branch during the rebuild and remains available on `master`.

## Plan

See `docs/KHAYATI_FINAL_IMPLEMENTATION_PLAN.md`.
