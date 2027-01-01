# Khayati — Deployment and Cutover Runbook

Status: **cutover readiness only.** Nothing in this document authorizes a
production deployment, a merge into `master`, legacy-folder removal, or a real
data import. Each of those needs Tasnime's explicit approval first. The current
branch is `rebuild/laravel`; `master` and the legacy folders
(`back_end/`, `front_end/`, `database/khayati.sql`) are preserved untouched.

## 1. Requirements

- PHP **8.3+** with extensions: `pdo_mysql`, `mbstring`, `openssl`,
  `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `intl`
  (currency/number localization), `gd` or `imagick` recommended for uploads.
- **MySQL 8.0+** or **MariaDB 10.11+** (developed/tested on MariaDB 10.11;
  schema uses generated columns and CHECK constraints, both supported).
  Database charset `utf8mb4`, collation `utf8mb4_unicode_ci`.
- Composer 2, Node 20+ (build-time only; the server only needs the built
  assets in `public/build`).
- HTTPS termination (required before real users; see §3).
- Writable `storage/` and `bootstrap/cache/`; `public/storage` symlink for
  uploaded avatars/portfolio images.

## 2. Environment checklist (`.env`, never committed)

Copy `.env.example` and set real values only on the server:

| Variable | Production value |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | **`false`** (never true with real users) |
| `APP_KEY` | generated once via `php artisan key:generate`, backed up securely |
| `APP_URL` | `https://<real-domain>` |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` | `fr` / `fr` |
| `DB_CONNECTION` | `mysql`, with a least-privilege DB user (no root) |
| `SESSION_DRIVER` | `database` (default) |
| `SESSION_SECURE_COOKIE` | **`true`** once HTTPS is live |
| `SESSION_ENCRYPT` | `true` recommended |
| `CACHE_STORE` / `QUEUE_CONNECTION` | `database` (default; Redis optional later) |
| `LOG_LEVEL` | `warning` or `error` (not `debug`) |
| `MAIL_*` | real SMTP/provider — required for password reset (see §6) |
| `PREVIEW_GATE_ENABLED` | `false` **only** for an approved public launch; keep `true` for any protected staging/preview |
| `SEED_USER_PASSWORD` | leave empty in production |

Never commit `.env`, database dumps, uploads, or credentials. `.gitignore`
already excludes them; verify with `git status` before any push.

## 3. HTTPS, HSTS and CSP

- Serve only over HTTPS; redirect HTTP → HTTPS at the web server.
- After HTTPS works, add HSTS at the web server, e.g.
  `Strict-Transport-Security: max-age=31536000; includeSubDomains`
  (add `preload` only after weeks of stable HTTPS).
- The app already sends `X-Content-Type-Options: nosniff`,
  `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, COOP and a
  safe CSP subset (`frame-ancestors 'none'; base-uri 'self';
  form-action 'self'; object-src 'none'`).
- Full script/style CSP is a deployment task: the inline theme bootstrap and
  Vite assets need nonces or hashes. Roll out as
  `Content-Security-Policy-Report-Only` first, fix violations, then enforce.
  Do not weaken it with `'unsafe-inline'` for scripts without review.

## 4. Build and release steps

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build          # or build in CI and ship public/build
php artisan migrate --force      # after a backup, see §7
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

- Point the web root at `public/` only. Never expose the project root,
  `.env`, `storage/` or `vendor/` directly.
- Permissions: web user owns `storage/` and `bootstrap/cache/`
  (e.g. `775` with group write); code files read-only for the web user.
- Upload limits: PHP `upload_max_filesize`/`post_max_size` ≥ 8M
  (app validates avatars ≤ 2 MB, portfolio ≤ 4 MB).

## 5. Queue and scheduler

- No queued jobs are dispatched by current features (notifications are
  database-only, written synchronously), and no scheduled tasks are defined.
  `QUEUE_CONNECTION=database` is configured for future use; if a future
  feature queues work, run a supervised worker:
  `php artisan queue:work --tries=3` under systemd/supervisor.
- Still install the standard scheduler cron so future tasks work:
  `* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1`

## 6. Mail (password reset)

Password reset is the only email the app sends (in-app notifications never
email). Configure a real mailer (`MAIL_MAILER=smtp` or a provider), set
`MAIL_FROM_ADDRESS` on the real domain, and configure SPF/DKIM/DMARC.
Test a full reset flow on staging before launch. The reset email is
localized to the recipient's stored language.

## 7. Backups and restore test

- Back up **both** the database (`mysqldump --single-transaction`) and
  uploaded files (`storage/app/public`) on a schedule, off-server, encrypted.
- Keep the untouched original ZIP and legacy database backups separately.
- **Test-restore** into a scratch database regularly; an untested backup is
  not a backup. Record restore time.
- Before every migration/import: fresh backup + verified restore point.

## 8. Data: initial seeder and legacy import prohibitions

- `KhayatiSeeder` is **initial data only** and refuses to run in production.
  Never run it against production or migrated real data.
- The legacy importer (`khayati:legacy-import`) refuses production and
  requires `--dry-run` review, then explicit `--force`, then
  `khayati:legacy-verify`. See `docs/STAGE8_MIGRATION.md` for the full
  runbook (backup, staging copies, write freeze, verification, rollback).
- No real customer data has been imported. A real import needs Tasnime to
  identify the authoritative source and approve staging import and cutover.

## 9. Dependency audit

- `composer audit` was clean at Stage 9/10. Re-run on every release.
- `npm audit` could not run in the development workspace (registry policy
  returned 403). **Re-run `npm audit` from a normal network before launch**
  and on every dependency update. Frontend dependencies are build-time only,
  but keep them patched.

## 10. Monitoring and logs

- Ship `storage/logs` to centralized logging; alert on 5xx spikes.
- Monitor `/up` health endpoint, disk space (uploads), DB connections,
  failed jobs table, and certificate expiry.
- Rotate logs; never log passwords, tokens, or tracking codes in full.

## 11. Rollback

1. Put the app in maintenance mode: `php artisan down`.
2. Restore the previous code release (previous commit/tag) and rebuild
   assets/caches.
3. If a migration/import caused the issue, restore the pre-release database
   backup and uploads snapshot (see §7) — do not hand-edit production data.
4. `php artisan up`, then run the smoke checklist (§12).
5. The legacy app/database remain available until Tasnime approves removal,
   so a full rollback to legacy is possible before cutover.

## 12. Post-deploy smoke checklist

- [ ] Home, explore, search, tailor profile load in FR/EN/AR (AR is RTL)
- [ ] Register + login as client and as tailor; logout; password reset email
- [ ] Client sends request; tailor accepts/declines; notifications appear
- [ ] Review submission updates tailor rating
- [ ] Portfolio upload/edit/delete; avatar upload
- [ ] Dashboard, client card CRUD, order create (codes generated), status change
- [ ] Public tracking by code; unknown code shows generic message
- [ ] Dark mode, mobile layout, language switcher persistence
- [ ] Security headers present; `APP_DEBUG=false`; no `.env` reachable
- [ ] Backups running; restore tested; monitoring/alerts firing in test
