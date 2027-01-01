# Stage 2 — Auth & accounts

Implemented on `rebuild/laravel`:

- Register client/tailor (union fields: tailor username/shop/city/specialty/bio;
  client address/gender), Form Request validation, unique email/username,
  canonical city list, auto-login, in-app welcome notification.
- Login by username **or** email, real remember-me, rate limiting (5 attempts),
  session regeneration, logout.
- Forgot/reset password via the Laravel password broker. Initial mailer is `log`
  (auth necessity only; no email/SMS notification feature). Change password
  in settings with current-password confirmation.
- Profile edit for both roles, validated avatar upload (jpg/png/webp/gif,
  2 MB, public disk, old file removed).
- Settings: profile, password, language (persisted to user + session),
  theme system/light/dark (persisted), password-confirmed account deletion
  with explicit history warnings (orders, client cards, requests, reviews,
  portfolio) and FK cascades + avatar/notification cleanup.
- Notifications UI: navbar bell with unread badge, list (paginated, unread
  highlighted), mark one read (redirects to its action route when that route
  exists, safe fallback otherwise), mark all read, own-only authorization
  (policy). Event strings in FR/EN/AR.
- `role:client` / `role:tailor` middleware alias registered for later stages;
  guest/auth redirects wired. Email verification is **not** enforced in v1.
- After login/registration users land on Settings: dashboard (Stage 5) and
  requests (Stage 4) do not exist yet, so no placeholder pages are shown.

## Initial login (local only)

Initial accounts are created by `KhayatiSeeder` (e.g. `salma@khayati.ma` /
username `salma-atelier`, `nadia@khayati.ma`). Their password comes
from the local `SEED_USER_PASSWORD` value in your `.env` (see `.env.example`);
when unset, seeded accounts get a random unusable password. Set it locally,
then run `php artisan db:seed --class=KhayatiSeeder`. Never set or commit a real
password; initial data must never run in production.
