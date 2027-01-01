# Khayati — خياطي

**Khayati** is a Moroccan platform that connects **clients** with **tailors**
(khayatin). A client discovers a tailor, sends a complete tailoring request
with measurements, and follows the resulting order by tracking code. A tailor
manages an atelier: requests, CRM client cards, orders, publications, and
reviews — all in one place.

The platform unites the two original Khayati product models:

- **Marketplace** — client + tailor accounts, tailor discovery, public
  Instagram-style tailor profiles, requests, verified reviews, WhatsApp/call.
- **Workshop / CRM** — tailor dashboard (Atelier), client measurement cards,
  orders/commandes with codes and balances, public order tracking by code.

Design: **Maison Minimaliste** — bright white/stone, emerald typography,
saffron as a small accent, clean sans typography, and **The Dress Form** logo
(a tailor's mannequin in a Moroccan arch). Languages: **French (default)**,
**Arabic (full RTL)**, and **English**. Dark mode uses the same system
inverted.

> **Branch note:** this Laravel application lives on the `rebuild/laravel`
> branch. The legacy project (`back_end/`, `front_end/`, `database/khayati.sql`)
> is preserved untouched alongside it and remains on `master`. Nothing has
> been merged into `master`, deployed to production, or imported with real
> customer data — development uses demo data only.

## For clients

- Create an account and land on **Découvrir les tailleurs**.
- Browse/search tailors with live filters (ville, spécialité, note) directly
  on the homepage and the Découvrir page — no separate search page.
- Open a tailor's profile: photo, bio, ville, spécialités, highlights,
  publications grid, reviews, and contact actions (WhatsApp / call, respecting
  the tailor's privacy settings).
- **Send a complete request**: nom, prénom, ville, date souhaitée, téléphone,
  type de vêtement (caftan, takchita, djellaba, costume, retouches…),
  description, an optional inspiration photo, and measurements auto-filled
  from your profile (editable before sending).
- While the request is **En attente**, edit it freely (**Modifier la demande**)
  or cancel it (**Annuler la demande**).
- Keep your measurements (cm) in your profile for future requests.
- Follow your orders with their tracking codes and statuses; ask for a change
  on an in-progress order with **Demander une modification**.
- After delivery, **Laisser un avis** (one verified review per tailor, editable).

## For tailors

- Create an account and land directly on your **Atelier** dashboard.
- Instagram-style public profile with **Modifier le profil** (photo, nom,
  prénom, nom de l'atelier, @username, ville, spécialités/highlights, bio,
  téléphone/WhatsApp, adresse) and publications you can add, edit (⋯ →
  Modifier), delete (⋯ → Supprimer), and reorder.
- Receive complete client requests in **Demandes**; accept or decline.
- Dashboard **tables** for Commandes / Clients / Demandes with
  **Modifier / Supprimer** on every row and **+ Ajouter une commande /
  + Ajouter un client** actions. Prices in MAD, balance computed automatically.
- CRM client cards (manual clients badged "Client manuel", account-linked
  clients badged "Compte lié") with measurement cards; manual linking to a
  client account only by exact email + explicit confirmation.
- Settings: Compte, Profil public, Sécurité, Notifications toggles,
  Préférences (langue, thème), Confidentialité (afficher téléphone / WhatsApp /
  appel / ville), and Zone dangereuse (account deletion).

## Request → order workflow

1. The client sends the complete request form to a chosen tailor.
2. The tailor is notified in-app and sees everything the client submitted.
3. **Accept** creates the order automatically in the tailor's dashboard,
   pre-filled with the client's identity, phone, ville, garment, description,
   desired date, and a frozen measurement snapshot. A CRM client card is
   created or linked, and codes are generated (`KHY-####` order code,
   `TRK-####-XXXXXX` tracking code, status **À faire**). Accepting twice never
   creates a duplicate order.
4. The client receives an in-app notification containing the tracking code and
   can open the order to see its progress. **Declining** also notifies.
5. Contact info (nom, prénom, téléphone, ville) stays in sync: if the client
   updates it, linked CRM cards update and the tailor is notified. Order
   measurements/description/date stay frozen; changing an in-progress order
   goes through a modification request the tailor accepts or declines.

## Tracking, notifications, reviews

- **Public tracking** by code at `/track` (new `TRK-####-XXXXXX` and legacy
  `TRK-####` codes), privacy-limited (no client identity, contact, or
  measurements) and rate-limited.
- **In-app notifications only** (no email/SMS notifications): new / modified /
  cancelled request, accepted (with tracking code) / declined request, order
  status updates, modification requests and answers, client info updates, new
  reviews. Bell icon with unread badge in the navbar for clients and tailors;
  click a notification to open the relevant page; mark read / mark all read.
  Notification categories can be toggled in settings.
- **Verified reviews**: only a client with a delivered order from that tailor
  can review; one review per client/tailor, editable, shown newest-first in
  the profile's Avis tab with a "Commande vérifiée" badge; the average rating
  updates on the profile and in Découvrir.

## Tech stack

- **Laravel 13** (PHP 8.3), MVC: controllers, Eloquent models, Form Requests,
  policies, service layer, named routes
- **Blade + Tailwind CSS 4 + Preline UI**, Vite; custom dropdowns everywhere
  (no native select lists)
- **MySQL 8 / MariaDB 10.11+** (SQLite works for a quick demo)
- Database sessions/cache/queue; in-app database notifications
- FR / AR (RTL) / EN language files with parity tests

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
# DB_CONNECTION=sqlite and run: touch database/database.sqlite
php artisan migrate --seed
npm install && npm run build
php artisan storage:link
php artisan serve
```

Open http://127.0.0.1:8000 — French by default; switch language in the navbar.
Never commit your `.env`: it holds local secrets and is git-ignored, like
`vendor/`, `node_modules/`, `public/build/`, storage logs/caches/uploads,
local databases, and backups.

## Demo accounts (local only)

No demo password is committed. Set a local `DEMO_USER_PASSWORD` value in your
`.env`, then run `php artisan db:seed --class=DemoSeeder` and log in with that
password as:

- Tailor: `salma@demo.khayati.test` (or username `salma-atelier`) — lands on the Atelier
- Client: `nadia@demo.khayati.test` — lands on Découvrir les tailleurs

Demo tracking codes: `TRK-1001-DEMO01` (in progress) and `TRK-1002-DEMO02`
(delivered, so the demo client can leave a verified review). The seeder
refuses to run in production.

## Project structure

```text
app/            Controllers, models, policies, services, notifications
config/         Laravel configuration (secrets come from .env only)
database/       Migrations, factories, seeders (incl. DemoSeeder)
docs/           Implementation plan, per-stage notes, deployment runbook
lang/           fr / ar / en translations
public/         Front controller, Dress Form logo SVGs, favicon
resources/      Blade views, Tailwind CSS, JavaScript (Preline)
routes/         Web routes
tests/          Feature + unit tests (SQLite and MariaDB verified)
back_end/       Legacy project — preserved untouched (do not edit)
front_end/      Legacy project — preserved untouched (do not edit)
database/khayati.sql  Legacy schema dump — preserved untouched
```

## Testing

```bash
php artisan test        # full suite (SQLite in-memory by default)
npm run build           # production assets
composer audit
```

The suite covers auth/landings, discovery, the complete request → order
workflow (idempotent accept, pending edit/cancel, modification requests,
contact sync, frozen snapshots), verified reviews, workshop tables/CRM,
tracking privacy, i18n/RTL parity, notification/privacy preferences, and
security hardening. It is verified on both SQLite and MariaDB.

## Documentation

- `docs/FINAL_REPORT.md` — stages, decisions, verification, open approvals
- `docs/STAGE11_DEMO_WORKFLOW.md` — Maison Minimaliste + demo workflow stage
- `docs/DEPLOYMENT.md` — deployment/cutover runbook (read before deploying)
- `docs/KHAYATI_FINAL_IMPLEMENTATION_PLAN.md` — approved implementation plan
- `docs/STAGE1_DATABASE.md` … `docs/STAGE9_HARDENING.md` — per-stage notes
