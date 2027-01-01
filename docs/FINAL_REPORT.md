# Khayati — Final Rebuild Report (Stage 10)

The Laravel rebuild is complete on branch `rebuild/laravel` and ready for
Tasnime's review. **Nothing has been merged into `master`, deployed to
production, or imported with real data.** Legacy files and the original ZIP
are preserved untouched.

> **Stage 11 update (2027-01-01):** the approved Maison Minimaliste design and
> initial workflow (complete request form → automatic order + tracking
> notification, pending edit/cancel, modification requests, contact sync,
> verified reviews, settings toggles, dashboard tables) were applied to this
> branch. See `docs/STAGE11_WORKFLOW.md`. Suite: 101 tests / 1008
> assertions on SQLite and MariaDB. Still not merged/deployed; no real data.

## What Khayati is

A Moroccan platform connecting clients with tailors, rebuilt as the approved
**union** of the two legacy product models found in the audit:

- **Marketplace** (from the ZIP): client + tailor accounts, discovery/search,
  tailor profiles, tailoring requests, reviews, measurements, WhatsApp.
- **Workshop/CRM** (from the GitHub repo): tailor dashboard, CRM client
  measurement cards, orders/commandes with codes and balances, public order
  tracking by code, portfolio management.

Visual identity: **Atelier Moderne** (deep emerald, saffron, warm ivory;
Fraunces/Manrope/IBM Plex Sans Arabic) with **The Dress Form** logo.
Languages: French (default), English, Arabic with full RTL.

## Stack

Laravel 13 (PHP 8.3), Blade, Tailwind CSS 4, Preline UI, MySQL/MariaDB,
Eloquent, Form Requests, policies, service layer, named routes (55 app
routes), database sessions/cache/queue, in-app database notifications only
(no email/SMS notifications; email is used solely for password reset).

## Stages and commits (`rebuild/laravel`)

| Stage | Commit | Summary |
|---|---|---|
| 0 | `8ad13c2` | Laravel scaffold, Atelier Moderne design system, logo SVGs, FR-default i18n/RTL, preview gate |
| 1 | `e9fbfd` | Union schema/models/factories, code sequences, notifications contract, importer skeleton |
| 2 | `1b30b1a` | Client/tailor auth, profile/settings, avatar, deletion, notifications UI |
| 3 | `ca16b7e` | Landing, explore/search/filter/sort, tailor profiles (privacy-safe contact) |
| 4 | `f92267b` | Requests accept/decline, real reviews, portfolio upload, client measurements |
| 5 | `c4b4dd6` | Dashboard, CRM client cards + manual account linking, orders, linked-client orders |
| 6 | `08f99c9` | Public tracking by code (legacy + new codes, privacy, rate limiting) |
| 7 | `6031c1e` | Full FR/EN/AR (519 keys/locale, parity tests), localized validation/currency/cities, RTL pass |
| 8 | `c8a6264` | Verified legacy importer + verifier (synthetic fixtures only, no real data) |
| 9 | `808b2a1` | Security headers, throttling, LIKE escaping, safe upload deletion, accessibility |
| 10 | this commit | Deployment runbook, final README/report, neutral product copy, final verification |

Full SHAs and per-stage docs: `docs/STAGE*.md`,
`docs/KHAYATI_FINAL_IMPLEMENTATION_PLAN.md`, `docs/DEPLOYMENT.md`.

## Key decisions honored

- Union scope; no feature silently removed; no unapproved optional features
  (no admin, chat, payments, favorites, availability, price ranges,
  request→order conversion, review edit/delete, enforced email verification).
- Accepting a request does not create an order.
- In-app notifications only: request received/accepted/declined, review
  received, order created/updated/status/ready (linked client account only),
  welcome. Read/unread with navbar badge.
- Privacy: public pages never show email or raw phone; tracking never shows
  client name/contact/measurements; unknown tracking codes are generic and
  rate-limited; new tracking codes carry an unguessable suffix.
- Initial data only; each seeded account has its own local-only password
  (listed in `START_HERE.md`), to be changed before any real deployment.
  No secrets, `.env`, dumps, or binaries were pushed.
- Legacy (`back_end/`, `front_end/`, `database/khayati.sql`) and `master`
  untouched; original ZIP untouched. Snapshot pushes were text-only.

## Verification (final)

- Full test suite passes on SQLite and MariaDB (see Stage 10 report for the
  exact counts), `npm run build` succeeds, `composer audit` clean,
  route inventory reviewed, legacy checksums and ZIP verified unchanged.
- Known gap: `npm audit` was blocked by the development workspace registry
  (403) and must be re-run from a normal network before launch
  (build-time dependencies only). Full CSP/HSTS/secure-cookie are deployment
  steps in `docs/DEPLOYMENT.md`. No visual screenshot pass was possible in
  the workspace (no headless browser); Tasnime's local run is the visual check.

## How to run locally

See `README.md`. Initial tracking code: `TRK-1001-KHAY01`.

## Open approvals (Tasnime decides; nothing proceeds without them)

1. **Merge** `rebuild/laravel` into `master` (or keep developing on the branch).
2. **Legacy removal**: fate of `back_end/`, `front_end/`,
   `database/khayati.sql` and the original ZIP backup.
3. **Real data**: identify the authoritative source (live MySQL dump, repo
   seed, ZIP seed, or stay initial-only), approve staging import, verification,
   and cutover per `docs/STAGE8_MIGRATION.md`.
4. **Deployment**: staging and/or production hosting, domain, HTTPS,
   mail provider — per `docs/DEPLOYMENT.md`. No external hosting has been
   purchased and nothing is publicly deployed.
5. **Preview**: interactive in-Muse preview of the Laravel app is not
   supported and workspace tunnels are blocked; current options are local
   run, approved protected staging, or screenshots/test reports.
6. **Optional features** for a future version, only if approved:
   availability/working hours, price ranges, favorites, request→order
   conversion, payments ledger, review edit/delete, email verification,
   email/SMS notifications.
