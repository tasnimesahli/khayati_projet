# Khayati — Final Pre-Implementation Plan (Laravel Union Scope)

- **Date:** 2027-01-01
- **Status:** Approved by Tasnime on 2027-01-01 with decisions: protected-tunnel preview (Option B, initial data only, not production), default language French with Arabic/French/English switcher, email verification not enforced in v1, initial data only for now (no real customer import), in-app notifications included in v1 (no email/SMS), other optional features excluded. Stage 0 implementation authorized.
- **Repository:** `tasnimesahli/khayati_projet`; work branch `rebuild/laravel` (from `master` @ `bdbd080`); `master` will not be modified.
- **Sources audited:** GitHub repo (workshop/CRM model) and `projet_khayativ1.zip` (marketplace model). See `KHAYATI_REPOSITORY_AUDIT.md`.
- **Approved and preserved:** Union Scope (Marketplace + Workshop/CRM), Atelier Moderne visual identity, The Dress Form logo, legacy project untouched until the new app is fully tested and removal is explicitly approved.

**Working rules adopted for implementation**

1. Proactive: missing features, improvements, and technical requirements are surfaced with rationale (see §3.3 classification).
2. No silent changes: no feature removal, business-rule change, or major new functionality without explanation and approval.
3. After approval of this plan, approved stages are implemented directly without re-asking permission for the same work.
4. Small technical decisions inside the approved architecture are made by Muse without pausing.
5. Before each major stage: brief explanation. After each stage: what changed, tests performed, commit SHA, GitHub push status, preview checkpoint.
6. Real, database-backed features only — no fake buttons, placeholders, or localStorage-only persistence where the database is required.
7. GitHub safety: only `rebuild/laravel`; never modify `master`, force-push, delete branches, or commit secrets, `.env` files, database backups, or sensitive data.

---

## 1. Product scope and roles

Khayati is one Laravel application combining both existing product models:

- **Marketplace (from ZIP):** clients discover tailors, view profiles/portfolios/reviews, send tailoring requests, save measurements, contact tailors via WhatsApp, write reviews.
- **Workshop / CRM (from GitHub repo):** tailors manage client measurement cards, orders (*commandes*) with codes, price/advance/balance, delivery dates and status workflow, a dashboard, and public order tracking by code.
- **Shared:** accounts, profiles, portfolio, settings, dark mode, Arabic/French/English with Arabic RTL, Atelier Moderne design, The Dress Form logo.

### Roles

| Role | Account? | Description |
|---|---|---|
| Visitor | No | Browses landing, explore/search, tailor profiles, portfolios, reviews; can track an order by code. |
| Client account | Yes (`users.role = client`) | Marketplace client: profile, own measurements, sends requests, writes reviews, WhatsApp contact. |
| Tailor account | Yes (`users.role = tailor`) | Public profile + portfolio; receives requests; full workshop (dashboard, CRM client cards, orders, tracking codes). |
| CRM client | **No account** | A measurement card a tailor creates about a customer (`tailor_clients`). Not a login. Optionally linkable to a client account later (decision D2). |
| Tracking visitor | No | Anyone holding a tracking code; sees the privacy-limited tracking view (decision D4). |

**Explicitly excluded unless Tasnime approves them as new scope:** admin panel/role, internal chat/messaging (original spec says WhatsApp only), online payments, AI features (`ai_image_path` is preserved as a column only).

---

## 2. Complete proposed MySQL schema

Conventions: MySQL 8, `utf8mb4`, InnoDB. All primary keys `BIGINT UNSIGNED AUTO_INCREMENT` unless noted. `created_at`/`updated_at` are `TIMESTAMP NULL` managed by Eloquent. Status values are stored as stable English keys and translated in the UI (fixes the repo's French/English ENUM bug). Money is `DECIMAL(10,2)` in MAD (DH), never float.

### 2.1 Laravel framework tables

| Table | Purpose / justification |
|---|---|
| `migrations` | Laravel internal. |
| `password_reset_tokens` | Required for the completed forgot/reset-password feature (dead link in ZIP, absent in repo). `email` PK, `token`, `created_at`. |
| `sessions` | Database session driver: revocable sessions, works across preview restarts, no file-session loss. Columns: `id` PK, `user_id` FK nullable, `ip_address`, `user_agent`, `payload`, `last_activity` indexed. |
| `cache`, `cache_locks` | Database cache driver for rate-limit counters (login, tracking) and small caches without adding Redis. |
| `jobs`, `job_batches`, `failed_jobs` | Database queue for password-reset mail and future queued work; no extra infrastructure. |
| ~~`personal_access_tokens`~~ | **Excluded:** no public API/mobile app in scope. Adding Sanctum tokens now would be unused surface. Can be added later if an API is approved. |

### 2.2 Application tables

#### `users` — all accounts (clients and tailors)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED PK | No | auto | |
| `name` | VARCHAR(120) | No | | Repo `fullname` and ZIP `name` map here. |
| `username` | VARCHAR(50) | Yes | NULL | Tailors only (repo login identity); UNIQUE. Clients NULL. |
| `email` | VARCHAR(255) | No | | UNIQUE. Login identifier for both roles. |
| `email_verified_at` | TIMESTAMP | Yes | NULL | Column included as technical necessity; enforcement is a decision (§11), legacy users are not blocked. |
| `password` | VARCHAR(255) | No | | Bcrypt/Argon hash; legacy hashes carried over verbatim. |
| `phone` | VARCHAR(30) | Yes | NULL | WhatsApp/call number; stored as entered, digit-sanitized when building `wa.me` links. |
| `role` | ENUM('client','tailor') | No | | Indexed. |
| `avatar_path` | VARCHAR(255) | Yes | NULL | Repo `tailors.avatar`; ZIP `tailor_profiles.profile_picture`. |
| `locale` | CHAR(2) | No | 'fr' | CHECK in ('ar','fr','en'). Default language is a decision (§11). |
| `theme` | ENUM('system','light','dark') | No | 'system' | Persisted dark-mode preference (was localStorage-only). |
| `remember_token` | VARCHAR(100) | Yes | NULL | Real remember-me (dead in ZIP). |
| `created_at`, `updated_at` | TIMESTAMP | Yes | | |

Indexes: UNIQUE(`email`), UNIQUE(`username`), INDEX(`role`).

#### `tailor_profiles` — public tailor identity (1:1 with tailor user)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED PK | No | auto | |
| `user_id` | BIGINT UNSIGNED FK→`users.id` ON DELETE CASCADE | No | | UNIQUE (1:1). |
| `slug` | VARCHAR(140) | No | | UNIQUE. Public profile URL (`/tailors/{slug}`); generated from shop/name, technical necessity for clean shareable URLs. |
| `shop_name` | VARCHAR(150) | Yes | NULL | Repo `tailors.shop`. |
| `city` | VARCHAR(100) | No | | Indexed. One canonical city list in code (fixes repo 7-vs-5 mismatch); legacy values preserved. |
| `specialty` | VARCHAR(150) | Yes | NULL | Indexed. Free text with suggestions (legacy behavior). |
| `bio` | TEXT | Yes | NULL | Repo `description` = ZIP `bio`. |
| `average_rating` | DECIMAL(3,2) | Yes | NULL | Cached aggregate maintained by `ReviewService`; enables rating sort/filter without N+1. |
| `reviews_count` | INT UNSIGNED | No | 0 | Cached count, same maintenance. |
| `created_at`, `updated_at` | TIMESTAMP | Yes | | |

#### `client_profiles` — client account details (1:1)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED PK | No | auto | |
| `user_id` | BIGINT UNSIGNED FK→`users.id` CASCADE | No | | UNIQUE. |
| `address` | VARCHAR(255) | Yes | NULL | ZIP field. |
| `gender` | VARCHAR(20) | Yes | NULL | CHECK in ('female','male','other','prefer_not_say') or NULL; legacy F/M mapped on import. |
| `created_at`, `updated_at` | TIMESTAMP | Yes | | |

#### `measurements` — client account's own measurements (1:1)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED PK | No | auto | |
| `client_id` | BIGINT UNSIGNED FK→`users.id` CASCADE | No | | UNIQUE. |
| `chest`, `waist`, `hips`, `shoulders`, `sleeve`, `neck`, `length` | DECIMAL(6,2) | Yes | NULL | Centimetres. Shoulders/sleeve restored from spec/static prototype. CHECK each `> 0 AND < 400` or NULL. |
| `notes` | TEXT | Yes | NULL | ZIP field. |
| `created_at`, `updated_at` | TIMESTAMP | Yes | | |

#### `tailor_clients` — CRM client cards (workshop; no login)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED PK | No | auto | |
| `tailor_id` | BIGINT UNSIGNED FK→`users.id` CASCADE | No | | Owning tailor. Indexed; composite INDEX(`tailor_id`,`name`). |
| `linked_user_id` | BIGINT UNSIGNED FK→`users.id` ON DELETE SET NULL | Yes | NULL | Optional manual link to a client account (D2). Never auto-merged. |
| `name` | VARCHAR(120) | No | | |
| `phone` | VARCHAR(30) | Yes | NULL | |
| `email` | VARCHAR(255) | Yes | NULL | Not unique (repo behavior; duplicates allowed). |
| `address` | VARCHAR(255) | Yes | NULL | |
| `gender` | VARCHAR(20) | Yes | NULL | Legacy ENUM('F','M') mapped to female/male. |
| `shoulders`, `chest`, `waist`, `hips`, `sleeves`, `neck`, `total_length` | VARCHAR(50) | Yes | NULL | **Preserved as free text exactly as entered** (D6) so values like "40cm" or notes are never destroyed by force-conversion. UI guides numeric entry going forward. |
| `notes` | TEXT | Yes | NULL | Small completion: tailors currently have nowhere for card notes. |
| `created_at`, `updated_at` | TIMESTAMP | Yes | | Repo had no `updated_at`; added for consistency. |

#### `orders` — commandes (workshop)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED PK | No | auto | |
| `tailor_id` | BIGINT UNSIGNED FK→`users.id` CASCADE | No | | Indexed; composite INDEX(`tailor_id`,`status`), INDEX(`tailor_id`,`delivery_date`). |
| `tailor_client_id` | BIGINT UNSIGNED FK→`tailor_clients.id` CASCADE | No | | Indexed. |
| `order_code` | VARCHAR(20) | No | | UNIQUE. `KHY-####` format preserved. |
| `tracking_code` | VARCHAR(32) | No | | UNIQUE. Legacy codes preserved; new codes `TRK-####-XXXXXX` with unguessable suffix (D4). |
| `clothing_type` | VARCHAR(150) | No | | |
| `description` | TEXT | Yes | NULL | |
| `measurements_snapshot` | TEXT | Yes | NULL | Text snapshot of the card's measurements at order creation (repo behavior), so later card edits don't rewrite history. |
| `status` | ENUM('pending','in_progress','completed','delivered') | No | 'pending' | Canonical keys; labels translated EN/FR/AR. |
| `client_comment` | TEXT | Yes | NULL | Repo `comment`: visible on tracking page. |
| `price` | DECIMAL(10,2) | No | 0 | CHECK `price >= 0`. |
| `advance_payment` | DECIMAL(10,2) | No | 0 | CHECK `advance_payment >= 0 AND advance_payment <= price`. |
| `balance` | DECIMAL(10,2) GENERATED ALWAYS AS (`price` - `advance_payment`) STORED | — | | Derived, always consistent; never written by code. |
| `currency` | CHAR(3) | No | 'MAD' | Displayed as DH/dirham per locale. |
| `delivery_date` | DATE | Yes | NULL | |
| `delivered_at` | TIMESTAMP | Yes | NULL | Set when status becomes delivered; cleared if moved back. |
| `created_at`, `updated_at` | TIMESTAMP | Yes | | Repo had no `updated_at`; added. |

#### `order_status_history` — status timeline (technical necessity)

Makes the tracking timeline truthful (repo shows a timeline with no history data) and gives an audit trail for disputes.

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED PK | No | |
| `order_id` | BIGINT UNSIGNED FK→`orders.id` CASCADE | No | Indexed. |
| `from_status` | VARCHAR(20) | Yes | NULL on creation. |
| `to_status` | VARCHAR(20) | No | |
| `changed_by_user_id` | BIGINT UNSIGNED FK→`users.id` SET NULL | Yes | |
| `note` | VARCHAR(255) | Yes | Optional. |
| `created_at` | TIMESTAMP | Yes | No `updated_at` (append-only). |

#### `tailoring_requests` — marketplace requests

Named `tailoring_requests` rather than `requests`: `requests` is generic, collides conceptually with HTTP requests in code, and the domain name is clearer in models/routes (`TailoringRequest`). Legacy table name is preserved in the import mapping.

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED PK | No | auto | |
| `client_id` | BIGINT UNSIGNED FK→`users.id` CASCADE | No | | Indexed. |
| `tailor_id` | BIGINT UNSIGNED FK→`users.id` CASCADE | No | | Indexed; composite INDEX(`tailor_id`,`status`). |
| `description` | TEXT | No | | |
| `status` | ENUM('pending','accepted','declined') | No | 'pending' | Only pending requests can be accepted/declined (ZIP rule). |
| `ai_image_path` | VARCHAR(255) | Yes | NULL | Preserved column only; no AI feature (D10). |
| `responded_at` | TIMESTAMP | Yes | NULL | Set on accept/decline. |
| `created_at`, `updated_at` | TIMESTAMP | Yes | | |

Application rule: `client_id <> tailor_id` and tailor must have role `tailor` (validated in service/policy; MySQL cannot FK-check roles).

#### `reviews` — ratings/reviews (ZIP `ratings_reviews`)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED PK | No | auto | |
| `client_id` | BIGINT UNSIGNED FK→`users.id` CASCADE | No | | Indexed. |
| `tailor_id` | BIGINT UNSIGNED FK→`users.id` CASCADE | No | | Composite INDEX(`tailor_id`,`created_at`). |
| `stars` | TINYINT UNSIGNED | No | | CHECK `stars BETWEEN 1 AND 5`. |
| `comment` | TEXT | Yes | NULL | |
| `created_at`, `updated_at` | TIMESTAMP | Yes | | |

No DB-level UNIQUE(`client_id`,`tailor_id`): legacy duplicate reviews must be preserved, not dropped. `ReviewService` enforces one review per client per tailor for **new** submissions.

#### `portfolio_items` — unified portfolio (repo `portfolio_images` + ZIP `gallery_portfolio`)

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED PK | No | auto | |
| `tailor_id` | BIGINT UNSIGNED FK→`users.id` CASCADE | No | | Composite INDEX(`tailor_id`,`sort_order`). |
| `image_path` | VARCHAR(255) | No | | Local storage path **or** preserved external URL (ZIP Unsplash items); accessor resolves both. |
| `title` | VARCHAR(150) | Yes | NULL | ZIP field. |
| `caption` | VARCHAR(255) | Yes | NULL | Repo field (required by repo endpoints; required in UI when title empty). |
| `description` | TEXT | Yes | NULL | ZIP field. |
| `sort_order` | INT | No | 0 | Display ordering (approved-plan completion). |
| `created_at`, `updated_at` | TIMESTAMP | Yes | | |

#### `code_sequences` — atomic code generation (technical necessity)

Prevents the repo's race-prone, reuse-after-delete code generation.

| Column | Type | Null | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED PK | No | |
| `sequence_key` | VARCHAR(50) | No | UNIQUE, e.g. `order_code`. |
| `next_value` | BIGINT UNSIGNED | No | Incremented inside a transaction with row lock; codes are never reused. |
| `created_at`, `updated_at` | TIMESTAMP | Yes | |

#### `notifications` — in-app notifications (approved v1 addition)

Laravel's standard database-notifications design is used (custom Notification classes with `via() = ['database']` only; no mail/SMS channels), because it is the framework-native, tested path and keeps the door open if email is approved later.

| Column | Type | Null | Default | Notes |
|---|---|---|---|---|
| `id` | CHAR(36) PK | No | UUID | Laravel database notification UUID. |
| `type` | VARCHAR(255) | No | | Notification class, e.g. `App\Notifications\TailoringRequestReceived`. |
| `notifiable_type` | VARCHAR(255) | No | | Morph type; in practice `App\Models\User`. |
| `notifiable_id` | BIGINT UNSIGNED | No | | Recipient user id. Composite INDEX(`notifiable_type`,`notifiable_id`,`read_at`). |
| `data` | JSON | No | | Payload below; stores translation keys + params, never pre-rendered sentences, so notifications re-render in the reader's current locale. |
| `read_at` | TIMESTAMP | Yes | NULL | NULL = unread. |
| `created_at`, `updated_at` | TIMESTAMP | Yes | | |

`data` payload contract: `{ "event": "request.received", "title_key": "notifications.request_received.title", "body_key": "notifications.request_received.body", "params": {"client_name": "...", "tailor_name": "..."}, "related": {"type": "tailoring_request", "id": 123}, "action_route": "requests.received", "action_params": {}, "actor_id": 45 }`. Action URLs are rebuilt from named routes at render time, never stored as absolute URLs.

Rules: notifications are created inside the same DB transaction as the triggering event (or immediately after commit via queued job on database queue); a user never notifies themselves; duplicate suppression — identical `event` + related id + recipient within the same triggering action is created once (service-level guard; status-change events are distinct per transition recorded in `order_status_history`); retention — read notifications older than 180 days may be pruned by a scheduled command, unread are never auto-deleted; deleting a user cascades their notifications (application-level cleanup in account deletion, since morph has no FK); deleting a related request/order keeps the notification but its action link resolves to the list page with a graceful message.

Event/recipient matrix (v1, in-app only):

| Event | Recipient | Trigger | Action route |
|---|---|---|---|
| `request.received` | Tailor | Client sends a tailoring request | `requests.received` |
| `request.accepted` | Client | Tailor accepts their request | `requests.index` |
| `request.declined` | Client | Tailor declines their request | `requests.index` |
| `review.received` | Tailor | Client publishes a review (essential recommended event) | `tailors.show` (own profile) |
| `order.status_changed` | Linked client account if `tailor_clients.linked_user_id` is set; otherwise none (CRM-only clients have no account) | Tailor changes order status | `track.show` or client orders view if linked |
| `order.updated` | Linked client account if set | Important order update: delivery date change, price/advance change, or new client-visible comment | same as above |
| `order.ready` | Linked client account if set | Status becomes `completed` (essential recommended event; distinct from generic status change) | same as above |
| `account.welcome` | New user | Registration completes (essential recommended event; explains next steps per role) | role home (`dashboard`/`tailors.index`) |

No notification is sent to CRM clients without accounts, tracking visitors, or by email/SMS in v1. If a CRM client is later linked to an account, only future events notify them; history is not backfilled.

UI/routes: navbar bell with unread count badge (polled/refreshed on navigation; no websockets in v1), `notifications.index` (list, newest first, paginated, unread highlighted), `notifications.read` (mark one read + redirect to action), `notifications.read-all` (mark all read). Authorization: a user can only list/read their own notifications (policy + query scoping). Stage placement: `notifications` migration + model in Stage 1; UI (bell, list, mark-read) in Stage 2 with accounts; event wiring in Stage 4 (requests/reviews) and Stage 5 (orders); full EN/FR/AR strings in Stage 7 with scaffolding keys from Stage 0.

#### Staging-only: `legacy_import_map`

Used by the importer on staging, not a product feature: `id`, `source` ('repo'/'zip'/'live'), `entity`, `legacy_id`, `new_id`, `row_checksum`, `imported_at`; UNIQUE(`source`,`entity`,`legacy_id`). Enables ID preservation per source, conflict reporting, and re-runnable verification.

### 2.3 Relationships

- `users` 1:1 `tailor_profiles` (tailors), 1:1 `client_profiles` (clients), 1:1 `measurements` (clients).
- `users` 1:N `notifications` (morph `notifiable`).
- Tailor `users` 1:N `tailor_clients`, 1:N `orders`, 1:N `portfolio_items`, 1:N received `tailoring_requests`, 1:N received `reviews`.
- Client `users` 1:N sent `tailoring_requests`, 1:N written `reviews`, 0:N linked `tailor_clients` (via `linked_user_id`).
- `tailor_clients` 1:N `orders`. `orders` 1:N `order_status_history`.
- No soft deletes in v1: deletion behavior follows D7 (password-confirmed hard delete with history warnings). Unique email/username stay simple and predictable.

### 2.4 Legacy source mapping (summary)

| New table | Repo source | ZIP source |
|---|---|---|
| `users` | `tailors` (fullname→name, username, shop→profile) | `users` |
| `tailor_profiles` | columns on `tailors` (city, specialty, description→bio, avatar→users) | `tailor_profiles` (profile_picture→users.avatar_path) |
| `client_profiles` | — | `client_profiles` |
| `measurements` | — | `measurements` (+shoulders/sleeve NULL) |
| `tailor_clients` | `clients` | — |
| `orders` | `commandes` (status keys canonicalized, codes preserved) | — |
| `tailoring_requests` | — | `requests` |
| `reviews` | — | `ratings_reviews` |
| `portfolio_items` | `portfolio_images` (caption) | `gallery_portfolio` (title/description, external URLs) |

Full import rules are in §8.

---

## 3. Business rules, authorization, and recommendation classification

### 3.1 Authorization matrix

| Action | Visitor | Client | Tailor | Tracking visitor |
|---|---|---|---|---|
| View landing/explore/search/tailor profile/portfolio/reviews | ✅ | ✅ | ✅ | ✅ |
| Track order by code (privacy-limited) | ✅ | ✅ | ✅ | ✅ (rate-limited) |
| Register / login / reset password | ✅ | — | — | — |
| Edit own profile/avatar/settings/password; delete own account | — | ✅ own | ✅ own | — |
| Own measurements | — | ✅ own | — | — |
| Send tailoring request | — | ✅ | ❌ | — |
| Accept/decline request | — | ❌ | ✅ own received, pending only | — |
| Write review | — | ✅ (one per tailor) | ❌ | — |
| Portfolio add/edit/delete | — | ❌ | ✅ own | — |
| Dashboard, CRM clients, orders | — | ❌ | ✅ own only | — |
| View another tailor's CRM/orders/requests | ❌ | ❌ | ❌ | ❌ |

Enforced server-side with `auth`/`guest` middleware, role middleware (`role:client`, `role:tailor`), and policies per model. Hiding buttons in Blade is never the only protection.

### 3.2 Business rules

- **Identity:** email unique across all accounts; username unique, tailors only, immutable after registration (repo behavior). Login accepts username **or** email (repo) for tailors, email for clients. Remember-me is real. Password min 8 chars (repo min 6 is raised as a security improvement; legacy hashes still verify).
- **CRM vs account:** a CRM card is not an account. Optional `linked_user_id` is set manually by the tailor; never auto-merged by email/phone (D2).
- **Requests vs orders:** separate workflows; accepting a request does **not** auto-create an order (D3). Any future conversion button is a new feature needing approval.
- **Orders:** codes generated atomically from `code_sequences`; never reused after deletion. Next-code preview is a preview only, not a reservation (repo behavior). Status moves pending → in_progress → completed → delivered; moving backwards is allowed for correction but recorded in history. `delivered_at` maintained automatically.
- **Money:** price ≥ 0, 0 ≤ advance ≤ price (DB CHECK + validation), balance is generated. Currency MAD. No online payment.
- **Tracking privacy (D4):** legacy codes keep working; new codes carry an unguessable suffix; lookups rate-limited; tracking page shows status timeline, garment, description, delivery date, client comment, price/advance/balance, shop name and WhatsApp/call buttons — **not** client name, measurements, or tailor email.
- **Public contact (D5):** WhatsApp + call buttons on tailor profile; raw email not shown publicly. Phone is necessarily visible to the `wa.me`/`tel:` link target.
- **Reviews:** clients only; stars 1–5; one new review per client per tailor (service-enforced); legacy duplicates preserved. Cached average/count updated transactionally.
- **Measurements:** account measurements numeric cm with sane range checks; CRM measurements preserved as entered text (D6); order snapshot freezes measurements at creation.
- **Deletion (D7):** account deletion requires password confirmation. If the tailor has orders or the user has requests/reviews history, the UI warns explicitly what will be deleted before confirming. Cascades follow FK rules; uploaded files are removed with their rows. CRM client deletion warns that its orders are deleted too (repo behavior).
- **Uploads:** images only (jpeg/png/webp; gif dropped as an improvement decision — see §11), MIME-validated, random filenames, size limits (avatar 2 MB, portfolio 4 MB, matching repo), stored outside web root via Laravel storage with a public disk symlink.
- **Language/theme:** locale persisted on the user and in session; Arabic renders full RTL. Theme persisted on user + browser for guests.

### 3.3 Proactive recommendations, classified

**A. Included in this plan as technical necessities** (no business-rule change; approval of this plan covers them):

| Recommendation | Why |
|---|---|
| `order_status_history` | Truthful tracking timeline + dispute audit trail. |
| `code_sequences` | Atomic, never-reused order/tracking codes; fixes race + reuse bugs. |
| Tailor `slug` | Clean, shareable profile URLs instead of `?id=`. |
| Cached `average_rating`/`reviews_count` | Fast rating sort/filter on explore/search. |
| Database sessions/cache/queue tables | Revocable sessions, rate limiting, reset mail without new infrastructure. |
| `email_verified_at` column | Standard Laravel; avoids a later migration. Enforcement decided separately. |
| Canonical city list in code + validation | Fixes 7-vs-5 city mismatch; no DB table needed yet. |
| Search indexes (city, specialty, name, shop) + server-side filtering/pagination | Repo/ZIP load full lists client-side; will not scale. |
| `legacy_import_map` (staging) | Verifiable, re-runnable dual-source migration. |
| Security baseline: CSRF, login/tracking throttling, hashed reset tokens, escaped output, upload validation | Both legacy versions lack these. |

**B. Optional new features — only with Tasnime's explicit approval** (not in this plan's scope):

| Recommendation | Benefit / impact |
|---|---|
| Tailor availability toggle (`is_accepting_requests`) + working hours | Clients see who is available; small schema/UI addition. |
| Price ranges / starting prices on profiles | Helps client decisions; new data tailors must maintain. |
| Client favorites (saved tailors) | Common marketplace feature; new table + UI. |
| Request → order conversion button | Connects marketplace to workshop; changes workflow (D3 alternative). |
| Payments ledger (multiple advances per order) | Real workshops take several payments; replaces single advance field. |
| Review edit/delete by author | Fairness/corrections; moderation questions. |
| Email verification enforcement | Trust/anti-spam; adds friction, needs working mail. |
| Email/SMS notifications | In-app notifications are approved for v1; email/SMS require separate approval. |

**C. Deferred / excluded** (revisit only on request): admin panel, internal chat, online payments, two-factor authentication, general audit log, generic media table, cities/specialties database tables (code lists suffice now), public API/Sanctum tokens, AI image feature, soft deletes.

---

## 4. Final page and route list

All routes are named. Public pages are locale-prefixed or locale-session based (implementation detail in Stage 0; URLs stay clean and shareable).

| # | Page | Route name | Access | Key features / forms | Preserves |
|---|---|---|---|---|---|
| 1 | Landing | `home` | Public | Hero, how-it-works, featured tailors from DB, tracking-code entry, CTAs | Repo + ZIP landing |
| 2 | Explore tailors | `tailors.index` | Public | Cards (photo, name, shop, city, specialty, rating, review count), live filters | Repo explore + ZIP home |
| 3 | Search/filter | `tailors.search` | Public | Name/shop, city, specialty, min rating, result count, reset, empty state | ZIP search + repo filters |
| 4 | Tailor profile | `tailors.show` | Public | Bio, city, specialty, portfolio, reviews + rating summary, WhatsApp/call, request form (clients), owner controls | Repo + ZIP profile |
| 5 | Track order | `track.show` | Public | Code entry, status timeline, garment, dates, comment, billing, contact buttons | Repo tracking (privacy-hardened) |
| 6 | Login | `login` | Guest | Username-or-email, password, remember-me, forgot link | Repo + ZIP |
| 7 | Register | `register` | Guest | Role choice; tailor fields (username, shop, city, specialty); client fields | Repo + ZIP |
| 8 | Forgot password | `password.request` | Guest | Email form, reset mail | Completes dead ZIP link |
| 9 | Reset password | `password.reset` | Guest (token) | New password form | New completion |
| 10 | Client profile | `client.profile` | Client | Personal info (real persistence), avatar | ZIP client profile |
| 11 | My measurements | `measurements.edit` / `measurements.update` | Client | 7 numeric fields + notes | ZIP + spec shoulders/sleeve |
| 12 | My requests (client) | `requests.index` | Client | Sent requests, status, WhatsApp | ZIP requests |
| 13 | Send request | `requests.store` | Client | From tailor profile modal/page | ZIP |
| 14 | Received requests (tailor) | `requests.received` | Tailor | Accept/decline pending, client contact | ZIP requests |
| 15 | Submit review | `reviews.store` | Client | Stars + comment on tailor profile | Completes simulated ZIP feature |
| 16 | Portfolio manage | `portfolio.store/update/destroy` | Tailor | Upload, caption/title/description, sort, delete | Repo real + ZIP fields |
| 17 | Dashboard | `dashboard` | Tailor | Client/order counts, active orders, recent orders, balance overview | Repo dashboard |
| 18 | CRM clients list | `clients.index` | Tailor | Search, cards/table, create button | Repo clients |
| 19 | Create/edit client card | `clients.create/store/edit/update` | Tailor | Contact + 7 measurements + notes | Repo clients |
| 20 | Client card detail | `clients.show` | Tailor | Contact, measurements, order history | Repo client profile |
| 21 | Delete client card | `clients.destroy` | Tailor | Confirmation with order warning | Repo |
| 22 | Orders list | `orders.index` | Tailor | Filter by status/client, codes, balance, delivery date | Repo commandes |
| 23 | Create/edit order | `orders.create/store/edit/update` | Tailor | Client select, clothing type, price/advance/balance, delivery date, status, comment, next-code preview | Repo commandes |
| 24 | Order detail | `orders.show` | Tailor | Full details, measurements snapshot, status history, tracking link | Repo + history |
| 25 | Delete order | `orders.destroy` | Tailor | Confirmation | Repo |
| 26 | Settings | `settings.index` | Client/Tailor | Profile, password, language, theme, logout, delete account | ZIP settings + repo deletion |
| 27 | Edit profile | `profile.update` | Client/Tailor | Name, phone, avatar; tailor shop/city/specialty/bio | Repo + ZIP |
| 28 | Change password | `password.update` | Client/Tailor | Current + new password | ZIP settings |
| 29 | Language switch | `locale.update` | All | EN/FR/AR persisted | Completes ZIP dictionary |
| 30 | Logout | `logout` | Client/Tailor | POST, session invalidation | Both |
| 31 | Notifications | `notifications.index/read/read-all` | Client/Tailor | Bell + unread badge, list, mark one/all read, action links | Approved v1 addition |
| 32 | Error pages | 403/404/419/500 | Public | Branded Atelier Moderne errors, empty states everywhere | Improvement |

Tailors landing after login go to `dashboard`; clients to `tailors.index` (explore). Logged-in users visiting landing keep access with role-aware navigation (no forced redirect away from public pages).

---

## 5. Feature list

**Marketplace (preserved/completed):** tailor discovery with ratings; search/filter; public tailor profiles; WhatsApp/call contact; client accounts; tailoring requests send/accept/decline; reviews with real submission; client profile + measurements; portfolio display.

**Workshop/CRM (preserved/completed):** tailor dashboard; CRM client cards with measurements and history; orders with codes, pricing/advance/balance, delivery dates, 4-step status; next-code preview; public tracking by code; portfolio upload/edit/delete; avatar upload; password-confirmed account deletion.

**Shared (preserved/completed/improved):** register/login (username-or-email)/logout; real remember-me; forgot/reset password; change password; profile editing from profile and settings; settings page; dark/light mode on all pages including auth; full EN/FR/AR with Arabic RTL; responsive mobile/tablet/desktop; Atelier Moderne design system; The Dress Form logo (SVG light/dark/mono/Arabic/favicon/app-icon); server-side validation; authorization policies; rate limiting; branded error/empty states.

**New recommendations:** only §3.3A technical necessities are included. §3.3B items require separate approval. Admin, chat, payments, and AI remain excluded. In-app notifications are included in v1 (see §2.2 `notifications` and §3.4); email/SMS notifications are excluded unless separately approved.

---

## 6. Architecture

- **Stack:** Laravel (current stable) MVC, PHP, MySQL 8 (`utf8mb4`), Blade, Tailwind CSS, Preline UI, vanilla JS where needed, Vite for assets. No unnecessary packages.
- **Controllers:** `HomeController`, `TailorController` (index/search/show), `RegisteredUserController`, `AuthenticatedSessionController`, `PasswordResetController`, `ClientProfileController`, `MeasurementController`, `TailoringRequestController`, `ReviewController`, `PortfolioController`, `DashboardController`, `TailorClientController`, `OrderController`, `TrackingController`, `SettingsController`, `ProfileController`, `PasswordController`, `LocaleController`, `NotificationController`.
- **Models:** `User`, `TailorProfile`, `ClientProfile`, `Measurement`, `TailorClient`, `Order`, `OrderStatusHistory`, `TailoringRequest`, `Review`, `PortfolioItem`, `CodeSequence`, plus Laravel database `Notification` classes (in-app only).
- **Services (only where logic is real):** `UserRegistrationService` (user + role profile in one transaction), `TailorDiscoveryService` (search/filter/sort), `TailoringRequestService`, `ReviewService` (uniqueness + cached aggregates), `PortfolioService` (upload/delete files + rows), `OrderService` (atomic codes, status transitions, history, balance), `TrackingService` (lookup + privacy shaping), `ProfileService`, legacy importer service.
- **Form Requests** for every write; **Policies** for requests, reviews, portfolio, CRM clients, orders; role middleware; named routes throughout.
- **Design system:** Atelier Moderne tokens — Deep Emerald `#0F3D3E`, Saffron `#D99A2B`, Warm Ivory `#FAF6EF`, Clay `#C96F4A`, Atelier Ink `#1E2423`; Fraunces display, Manrope UI, IBM Plex Sans Arabic. Reusable Blade components: layout, navbar, footer, logo, buttons, inputs, selects, tailor card, rating stars, status badges, modal, alerts, language switcher, empty states. Applied consistently on every page, dark mode, and RTL.
- **Logo:** The Dress Form rebuilt as clean hand-made SVG: primary, dark, monochrome, Arabic lockup (خياطي), favicon, app icon. SVG is also required because GitHub snapshot pushes are text-only.
- **i18n:** `lang/en`, `lang/fr`, `lang/ar` complete for every string including statuses, validation, emails; locale middleware; `dir="rtl"` and logical CSS properties for Arabic; localized dates/currency.
- **Uploads/storage:** Laravel filesystem, `storage/app/public/avatars` and `.../portfolio`, public symlink; external legacy image URLs preserved as URLs.
- **Security:** CSRF on all forms, bcrypt/Argon hashing with rehash-on-login, throttled login/tracking/reset, escaped Blade output, strict upload validation, authorization on every mutation, no secrets in code or Git, `.env` never committed.
- **Testing:** PHPUnit feature tests written per stage (not deferred), policy negative tests, migration verification script, responsive/RTL/dark-mode manual checklist per page, migrated-login test before cutover.

## 7. Data migration plan

**Open question (D8):** which dataset is real — a live MySQL dump Tasnime provides, the repo seed, the ZIP seed, or initial-only? Implementation can proceed with initial seeders; **real-data migration cannot be finalized until D8 is answered.** Initial accounts with documented shared passwords are never migrated as usable production logins.

Rules for whichever source(s) are confirmed:

1. Back up first: `mysqldump` + copy of uploads/images + checksums; test-restore the backup. Original ZIP and legacy repo stay untouched.
2. Separate databases: untouched legacy copy, staging legacy DB, new Laravel DB. Old app/DB remain available for rollback.
3. Importer handles repo schema, ZIP schema, or both, using `legacy_import_map`; IDs preserved per source where possible; collisions (same email/id across sources) go to a conflict report — never silently merged or dropped.
4. Import order: users → tailor/client profiles → measurements → CRM clients → orders (+history seed row) → requests → reviews → portfolio.
5. Password hashes copied verbatim; verified by a migrated-login test; transparent rehash on login if the algorithm differs.
6. Field mapping per §2.4: fullname→name, description→bio, avatar/profile_picture→`users.avatar_path`, commandes→orders with status canonicalization (`Pending`→`pending`, etc.), gender F/M mapping, CRM measurement text preserved exactly, `ai_image_path` preserved, duplicate reviews preserved.
7. Images: local files copied into Laravel storage with an old→new path log; external URLs preserved; committed orphan uploads (tailor ids 3–4) reported and preserved pending D8 decision, not deleted.
8. New fields start NULL/default (locale, theme, shoulders/sleeve, slug generated, rating cache recomputed). No invented data.
9. Verification before cutover: row counts per table, ID ranges, status counts, per-tailor rating averages, orphan FK checks, image-path checks, sample records, migrated login. Import-issues log for manual resolution.
10. Cutover only after a brief write freeze + final import + verification; rollback = keep serving legacy. Initial seeders/factories run locally only, never against migrated production data. Dumps/backups/sensitive data are never pushed to GitHub.

## 8. GitHub and repository layout plan

- Work only on `rebuild/laravel`. `master` is never modified, merged into, or deleted. No force-push. No branch deletion.
- **Layout (D11 recommendation):** Laravel application at repository root, coexisting with legacy `back_end/`, `front_end/`, `database/` during the rebuild. Legacy folders are removed only in a later cleanup that Tasnime explicitly approves after testing. Note: the Laravel `database/` folder name collides with the legacy `database/khayati.sql`; the legacy SQL file is preserved during coexistence (Laravel migrations live in `database/migrations/`), and the collision is resolved explicitly in the approved cleanup, never by silent overwrite.
- **Push mechanics:** the GitHub connector pushes UTF-8 text snapshots in single commits — no file deletions, no binary files. Consequences: logo and icons ship as SVG; no PNG/JPG assets are committed (initial images are seeded/referenced, not pushed); each stage's file set is selected explicitly and verified against the branch head before pushing; divergence stops the push for reconciliation.
- **First commit is `.gitignore`** (`.env*` except `.env.example`, `vendor/`, `node_modules/`, storage uploads/logs, DB dumps/backups, sync metadata, IDE files) before any Laravel files, so secrets can never slip in.
- Each stage: implement → test → one clear commit → push → verify branch head → report SHA + push status + preview checkpoint. No merge to `master` without explicit approval.

## 9. Staged implementation plan

Safeguards every stage: `rebuild/laravel` only, no force-push, no secrets/backups/user data in commits, legacy and ZIP untouched, real DB-backed features, tests before push.

| Stage | Deliverables | Tests | Preview checkpoint | Commit |
|---|---|---|---|---|
| 0 Foundations | `.gitignore`; Laravel skeleton at root; Tailwind + Preline; Atelier Moderne tokens; Dress Form SVG set; base layout/navbar/footer/components; dark mode; locale middleware + EN/FR/AR scaffolding + RTL; local dev environment (PHP/Composer/DB) and preview setup per §10 decision | App boots, home placeholder renders in 3 locales + RTL + dark | Branded shell visible | `chore: scaffold Laravel app with Atelier Moderne design system` |
| 1 Database & models | All migrations (§2, incl. `notifications`), models/relationships, factories, initial seeders, importer skeleton + verification tooling | Migration up/down, relationships, seed integrity | Initial data browsable via tests/tinker | `feat(db): union schema, models, factories and legacy importer` |
| 2 Auth & accounts | Register (client/tailor, username/shop), login username-or-email + remember-me, logout, forgot/reset, change password, profile edit + avatar, settings, password-confirmed deletion, notifications UI (bell/list/mark-read) | Auth flows, role guards, deletion warnings | Register/login both roles | `feat(auth): client and tailor accounts with profile and settings` |
| 3 Public discovery | Landing (featured from DB), explore, search/filter, tailor profile, WhatsApp/call, request entry | Discovery queries, filters, privacy of contact data | Public site walkthrough | `feat(discovery): landing, explore, search and tailor profiles` |
| 4 Marketplace | Requests send/accept/decline + lists with notifications, reviews submission (+ tailor notification), portfolio CRUD, client profile + measurements | Policy/ownership negative tests, review uniqueness | Client↔tailor request flow | `feat(marketplace): requests, reviews, portfolio and measurements` |
| 5 Workshop | Dashboard, CRM client cards CRUD + detail/history, orders CRUD, atomic codes, status workflow + history, balance, order notifications to linked client accounts, next-code preview | Order rules, code uniqueness, money checks | Tailor workshop walkthrough | `feat(workshop): dashboard, client cards and orders` |
| 6 Tracking | Public track-by-code, timeline, billing, comment, contact, rate limiting, privacy shaping | Privacy fields absent, throttling, legacy codes | Track a initial order | `feat(tracking): public order tracking by code` |
| 7 i18n completion | Full EN/FR/AR strings, Arabic RTL pass page-by-page, localized statuses/dates/currency | Locale switching, RTL checklist | Switch all 3 languages | `feat(i18n): Arabic/French/English with RTL` |
| 8 Data migration | Importer run against confirmed source (D8) on staging; verification report; issues log | Counts/averages/orphans/login verification | Migrated initial/staging data review | `feat(migration): verified legacy data importer` (code only) |
| 9 Hardening & QA | Full test suite, security pass, accessibility, responsive/dark/RTL checklist | Phase 5 suite green | Full manual test pass | `test: full feature and authorization coverage` |
| 10 Cutover readiness | Deployment notes, backup/rollback procedure, legacy-cleanup proposal for approval | Rollback rehearsal | Final review | `docs: deployment and rollback readiness` |

No merge to `master`, production deployment, or legacy deletion is part of these stages; each needs separate explicit approval (§12).

---

## 10. Live development preview — assessment and options

**Verified environment facts:** the development VM runs Ubuntu 24.04 with Node 24 present; PHP, Composer, and MySQL are not yet installed, but root/apt access and internet are available, so PHP/Composer plus MySQL/MariaDB (or SQLite for initial) can be installed and configured during Stage 0 after plan approval. Laravel can run inside the VM with `artisan serve` + Vite; code changes appear on browser refresh, and Vite HMR updates CSS/JS assets live. Muse can test navigation, forms, authentication, and dashboards locally via automated tests and screenshots.

**Honest limitation:** no documented built-in public URL or port-forwarding exists for a Laravel server running in this VM. There is currently **no preview URL**, and no application code exists yet (per instruction, code starts only after this plan is approved). Giving Tasnime a browser-accessible URL requires one of:

| Option | What it gives | Trade-offs | Approval needed |
|---|---|---|---|
| **A. Screenshots/recordings + test reports in chat (recommended to start)** | Visual progress after every stage, fully private, zero exposure | Tasnime cannot click through personally | None beyond plan approval |
| **B. Temporary access-protected tunnel** | Real browser URL Tasnime can open and test (forms, auth, dashboards) | URL is reachable from the internet unless protected; must use initial data only, strong basic-auth/password gate and IP restrictions where the tunnel supports them, short-lived links rotated per stage, server stopped when not testing | **Explicit approval** for the tunnel service and exposure |
| **C. Staging deployment** (e.g. a hosting account) | Stable shareable URL, closest to production | Needs an account/service, credentials handling, ongoing cost/effort; still initial data only, not production | **Explicit approval** + account choice |

**Recommendation:** start with Option A from Stage 0 (screenshots of every stage in EN/FR/AR, light/dark, mobile/desktop + test results + commit SHA). If Tasnime wants hands-on testing, approve Option B with the protections above; the preview then runs on initial data only, is kept separate from GitHub pushes (pushing code never deploys), and is never treated as production or public launch.

**Persistence caveats:** a dev server process does not survive VM restarts/deployments by itself; Stage 0 will include a restart script (and, if approved, a supervised service) so the preview can be brought back with one step. The initial database and uploaded initial files will live in the persistent workspace so data survives restarts. Secrets stay in a local `.env` that is git-ignored and never shown in chat or commits.

Answers to Tasnime's five questions: (1) Yes, Laravel can run on a live dev server inside the VM after Stage 0 setup. (2) A browser-accessible URL for Tasnime is possible only via Option B or C, with explicit approval. (3) Yes — refresh shows code changes; Vite HMR updates assets automatically. (4) Yes — navigation, forms, auth, and dashboards are testable, by Muse locally and by Tasnime personally under Option B/C. (5) The server can be kept running during implementation sessions, with the restart caveat above.

---

## 11. Decisions still required

**Already approved:** D1 union scope; Atelier Moderne; The Dress Form logo; legacy untouched; GitHub safety rules.

**Proposed defaults in this plan — approving the plan approves these (D2–D7, D9, D10 from the audit):**

- D2 CRM clients separate from accounts, optional manual link, never auto-merged.
- D3 Requests and orders separate; no auto-conversion.
- D4 Tracking: legacy codes preserved, new codes unguessable, rate-limited, client name/measurements/tailor email hidden.
- D5 Public contact: WhatsApp + call buttons, raw email hidden.
- D6 CRM measurements preserved as entered text; account measurements numeric cm.
- D7 Password-confirmed hard delete with explicit history warnings; no soft deletes in v1.
- D9 Explore + Search/Filter naming; orphan duplicate search page retired; Track Order kept.
- D10 In-app notifications included in v1 (approved addition); no email/SMS. `ai_image_path` preserved as column only.
- D11 Laravel at repo root coexisting with legacy folders; cleanup later only with approval.

**Still needing Tasnime's answer (can be given with plan approval or later where noted):**

1. **D8 real data source — decided for now:** initial data only; no real customer data import. Revisit before any Stage 8 migration/cutover.
2. **Preview option — decided:** B, temporary protected tunnel, initial data only, access-protected, not production/public launch.
3. **Default language — decided:** French, with Arabic/French/English switcher.
4. **Email verification — decided:** column included, not enforced in v1.
5. **Optional features (§3.3B) — decided:** in-app notifications approved for v1; all other optional features deferred.
6. Minor technical defaults Muse will apply unless Tasnime objects: password minimum 8; upload types jpeg/png/webp (gif dropped); avatar 2 MB / portfolio 4 MB limits.

## 12. Approval checklist

**Approving this plan authorizes Muse, without re-asking, to:**

- Implement Stages 0–10 in order on `rebuild/laravel`, making small technical decisions inside this architecture.
- Install/configure the local dev environment (PHP, Composer, database, Node tooling) inside the VM.
- Commit and push each tested stage to `rebuild/laravel` with the messages in §9, reporting tests, SHA, push status, and preview checkpoint after each stage.
- Apply the D2–D7/D9/D10/D11 defaults and §3.3A technical necessities.
- Use initial data for development and preview; keep legacy code, ZIP, and `master` untouched.

**Still requiring separate explicit approval:**

- Any §3.3B optional feature or other major new functionality / business-rule change.
- A publicly reachable preview (tunnel or staging deployment) and choice of service.
- Production deployment or publishing the application.
- Merging `rebuild/laravel` into `master`.
- Deleting legacy folders/files or the original ZIP.
- Migrating real user data (source confirmation under D8) and any cutover.
- Removing or simplifying any existing feature not covered by the defaults above.
