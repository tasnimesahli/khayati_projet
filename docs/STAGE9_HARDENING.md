# Stage 9 — Hardening and QA

Security, authorization, accessibility and regression pass over Stages 0–8.
No new business features; fixes stay inside the approved union scope.

## Findings fixed in this stage

1. **No browser security headers.** Added `SecurityHeaders` middleware on
   every web response: `X-Content-Type-Options: nosniff`,
   `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`,
   `Permissions-Policy` (camera/microphone/geolocation/payment off),
   `Cross-Origin-Opener-Policy: same-origin`, and a safe CSP subset
   (`frame-ancestors 'none'; base-uri 'self'; form-action 'self';
   object-src 'none'`). A full script/style CSP needs nonces for the inline
   theme bootstrap and Vite assets — deferred to deployment (Stage 10),
   where HSTS also belongs (HTTPS only).
2. **Unthrottled locale/theme POSTs.** `POST /locale` and
   `POST /settings/theme` now `throttle:30,1`, joining the existing limits
   (register/login 10/min, password reset 5/min, request/review 10/min,
   tracking lookup 10/min per IP+code, login lockout after 5 failures).
3. **LIKE wildcards in workshop search.** Client-card and order search
   interpolated `%`/`_` unescaped, and discovery escaping silently did
   nothing on SQLite (no default LIKE escape character). All three now use
   `App\Support\LikePattern` with an explicit `ESCAPE` clause, verified on
   SQLite and MariaDB. Search remains parameter-bound (no SQL injection).
4. **Upload deletion trusted stored paths.** Avatar/portfolio deletion now
   goes through `App\Support\PublicUploads::deleteIfOwned()`, which unlinks
   only `avatars/`/`portfolio/` paths without traversal — external URLs,
   bundled brand/initial assets and legacy-imported paths are never deleted.
5. **Accessibility gaps.** Added a translated skip-to-content link,
   `id="main-content"` landmark target, global `:focus-visible` outline,
   and `prefers-reduced-motion` handling. Audit confirmed: viewport meta,
   `lang`/`dir` per locale, alt text on every image, labels on form
   fields, logical (RTL-safe) spacing, dark-mode tokens.

## Verified already-correct (now regression-tested)

- No raw `{!! !!}` output anywhere; user content (names, shop, bio,
  reviews, request descriptions, order fields) renders escaped, including
  the public tracking page.
- Every state-changing form carries `@csrf` (GET search forms excepted);
  Laravel CSRF middleware is in the web group.
- Mass assignment cannot change role/username via profile update, nor
  order owner/codes/generated balance via order creation — controllers use
  validated, whitelisted fields only.
- Uploads: image MIME + extension whitelist (jpg/png/webp/gif), avatar
  2 MB / portfolio 4 MB caps; `.php` and double-extension uploads rejected;
  stored names are generated, never user-supplied.
- Guests are redirected to login from every authenticated area; wrong-role
  access is 403; another tailor cannot view/edit/delete client cards,
  orders, portfolio items or answer requests; unlinked clients cannot read
  orders; notifications are own-only.
- Session: database driver, http-only, SameSite=lax; login regenerates the
  session, logout invalidates it and rotates the CSRF token.
- Preview gate + `X-Robots-Tag: noindex, nofollow` on all responses;
  `.env.example` ships `APP_DEBUG=false`. Production must keep
  `APP_DEBUG=false`, set `SESSION_SECURE_COOKIE=true` behind HTTPS, and
  never enable the preview gate with committed credentials.

## Dependency audit

- `composer audit`: **no security vulnerability advisories** (2027-01-01).
- `npm audit`: could not run — the workspace package registry blocks the
  audit endpoint (403 policy). Re-run `npm audit` from a normal network
  before deployment; frontend deps are build-time only (Tailwind/Preline/
  Vite), nothing Node runs in production.

## Feature coverage matrix (legacy → rebuild → tests)

| Legacy feature (source) | Route(s) | Test coverage |
|---|---|---|
| Landing + featured tailors (ZIP) | `home` | StageThree, I18n |
| Explore/search/filter/sort (both) | `tailors.index/search` | StageThree, StageNine (SQLi/LIKE) |
| Tailor profile, portfolio, reviews, WhatsApp (ZIP) | `tailors.show` | StageThree, StageNine (XSS) |
| Register client/tailor, login username-or-email (both) | `register`, `login` | StageTwo, StageNine (lockout) |
| Forgot/reset/change password (completed) | `password.*`, `settings.password.update` | StageTwo, I18n (mail locale) |
| Profile/avatar/settings/language/theme/delete (both) | `settings.*`, `profile.update` | StageTwo, StageNine (mass-assign) |
| Send/list/accept/decline requests (ZIP) | `requests.*` | StageFour, StageNine (ownership) |
| Review submission (completed) | `reviews.store` | StageFour |
| Portfolio upload/edit/delete (repo; completed for ZIP) | `portfolio.*` | StageFour, StageNine (uploads) |
| Client profile + measurements (ZIP) | `client.profile`, `measurements.update` | StageFour |
| Dashboard stats (repo) | `dashboard` | StageFive, StageNine (role) |
| CRM client cards + manual account link (repo) | `clients.*` | StageFive, StageNine (LIKE/ownership) |
| Orders, codes, balance, status history (repo) | `orders.*` | StageFive, StageNine (mass-assign) |
| Linked-client read-only orders (union) | `client.orders.*` | StageFive, StageNine |
| Public tracking by code (repo) | `tracking.show` | StageSix, StageNine (headers/XSS) |
| In-app notifications (approved addition) | `notifications.*` | StageTwo/Four/Five |
| Arabic/French/English + RTL (completed) | `locale.update` | I18n (519-key parity), StageNine |
| Legacy data migration (both schemas) | artisan `khayati:legacy-import/verify` | LegacyImporter (synthetic only) |

## QA checklist status

- [x] Full suite on SQLite and MariaDB; `npm run build`
- [x] Route inventory reviewed (55 routes); every route behind the right
      guest/auth/role middleware and policy where it touches owned records
- [x] Responsive/dark/RTL: logical properties, dark tokens, Arabic page
      tests; no headless browser in workspace, so no screenshot pass —
      visual check still owed on a real device/preview
- [ ] Full CSP + HSTS + secure-cookie enforcement at deployment (Stage 10)
- [ ] `npm audit` from an unrestricted network (Stage 10)
