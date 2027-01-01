# Stage 1 — Union database, models, factories, legacy importer

Implemented per `KHAYATI_FINAL_IMPLEMENTATION_PLAN.md` §2 (union Marketplace + Workshop/CRM).

## Schema
- `users` extended: `username` (unique, tailors only), `phone`, `role` (`client`/`tailor`),
  `avatar_path`, `locale` (default `fr`), `theme` (default `system`).
- Profiles: `tailor_profiles` (slug, shop, city, specialty, bio, cached rating),
  `client_profiles`, `measurements` (numeric cm incl. shoulders/sleeve).
- Workshop: `tailor_clients` (CRM cards, measurements preserved as entered text,
  optional `linked_user_id`), `orders` (canonical statuses, generated `balance`,
  MAD, `delivered_at`), `order_status_history`, `code_sequences`.
- Marketplace: `tailoring_requests` (incl. preserved `ai_image_path`), `reviews`
  (no DB unique pair — legacy duplicates preserved; service enforces new ones),
  `portfolio_items` (title + caption + description + sort order, local path or external URL).
- `notifications`: Laravel database notifications, in-app only.
- `legacy_import_map`: staging-only importer bookkeeping.
- Framework: `password_reset_tokens`, `sessions`, `cache`, `jobs` (from Stage 0 skeleton).
- No soft deletes. CHECK constraints are added on MySQL/MariaDB; equivalent
  model-level guards protect SQLite (tests) — money, stars, role, locale, status.

## Notifications contract (v1, in-app only)
Events: `request.received` → tailor; `request.accepted`/`request.declined` → client;
`review.received` → tailor; `order.status_changed`/`order.updated`/`order.ready` →
linked client account only (CRM-only clients have no account); `account.welcome` → new user.
Payload stores translation keys + params + related type/id + named action route + actor id.
`read_at = NULL` means unread. No email/SMS channels. UI in Stage 2, event wiring Stages 4–5.

## Initial data
`KhayatiSeeder` is idempotent, refuses production, and seeds initial tailors/clients,
CRM card, order `KHY-1001` (tracking `TRK-1001-KHAY01`), request, review,
portfolio items, and a sample notification. Initial login password is read from the
local `SEED_USER_PASSWORD` environment value; when unset, initial accounts receive a
random unusable password. Set it only in the local `.env` (never commit it), then
re-run `php artisan db:seed` before Stage 2 login testing.

## Legacy importer (skeleton)
`php artisan khayati:legacy-import repo|zip --file=<json-export> --dry-run`
reports per-table mapping counts and issues (duplicates, orphans, unknown
statuses/roles, invalid stars, advance > price). It writes nothing and drops
nothing. Real importing is Stage 8 with a confirmed data source.
