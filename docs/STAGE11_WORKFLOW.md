# Stage 11 — Maison Minimaliste + approved initial workflow

Applied the approved Khayati interface initial to the real Laravel app,
backend-first. Branch `rebuild/laravel` only; `master`, legacy
`back_end/`/`front_end/`/`database/khayati.sql`, and the original ZIP untouched.
No merge, deployment, public exposure, or real data.

## Backend

Migration `2027_01_02_000001_demo_workflow_backend` (additive, with down):

- `users`: `first_name`, `last_name`, `city`, notification toggles
  (`notify_requests/reviews/orders`), privacy toggles
  (`show_phone` default false — raw phone was hidden before — `show_whatsapp`,
  `show_call`, `show_city` default true).
- `tailor_profiles`: `address`, `highlights` (JSON). `tailor_clients`: `city`.
- `tailoring_requests`: complete form (`first_name`, `last_name`, `city`,
  `phone`, `desired_date`, `garment_type`, `inspiration_photo_path`,
  `measurements` JSON snapshot, `modified_at`, `cancelled_at`), status enum
  gains `cancelled`.
- `orders`: `tailoring_request_id` (unique FK, idempotent accept),
  `desired_date`, `client_city`, `client_phone`, `inspiration_photo_path`.
- New `order_modification_requests`; `reviews`: `order_id`, `is_verified`.

Services: complete request create/edit-pending/cancel; accept atomically
creates pre-filled order + create-or-link CRM card + KHY/TRK codes + client
notification with tracking code (idempotent); decline notifies; order
modification requests with accept/decline; client contact sync to linked CRM
cards + tailor notification (order snapshot frozen, manual cards untouched);
verified reviews only after delivered order, one per client/tailor, editable.
Notification dispatch respects preference toggles; privacy toggles respected
on profile/card/tracking. Tailor login lands Atelier, client lands Découvrir.

## Frontend

Maison Minimaliste (white/stone, emerald type, saffron accent, Instagram-like
sans, Dress Form logo, no emoji icons, dark mode inverted). Slim role-aware
navbar: single "Découvrir les tailleurs" (no Rechercher anywhere), tailor has
no "Suivre une commande", bell with unread badge + profile photo → own
profile, no pill toolbars. Homepage: approved hero, live ville/spécialité
filtering inline (no Rechercher button/navigation), categories, recommended
tailors, comment ça marche, tracking, reviews, tailor CTA. Découvrir live
filters. Custom Tailwind/Preline dropdowns everywhere (no native select),
number inputs without spinners, MAD suffix. Instagram tailor profile (ring
avatar, pièces/avis/note stats, highlights, Portfolio/Avis/Infos tabs, 3-col
grid, Modifier le profil, post ⋯ Modifier/Supprimer). Client profile
(Modifier, Mes mesures, Mes demandes with Modifier/Annuler while pending,
Mes commandes with tracking + Demander une modification + Laisser un avis when
Livrée). Dashboard tables Commandes/Clients/Demandes with Modifier/Supprimer
and + Ajouter commande/client. Settings sections Compte / Profil public /
Sécurité / Notifications / Préférences / Confidentialité / Zone dangereuse.
FR default, AR RTL, EN for all new UI (`lang/*/site.php`).

## Verification

- PHPUnit: 101 tests, 1008 assertions — OK on SQLite and on MariaDB.
- `npm run build` OK. KhayatiSeeder verified on a disposable MariaDB database
  (initial tailor/client, pending complete request, delivered order
  TRK-1002-KHAY02, manual + linked CRM clients).
- Repo cleanliness: `.gitignore` audited (env/secrets, vendor, node_modules,
  storage logs/cache/uploads, public/build, phpunit cache, DB files/backups,
  IDE/OS junk, preview credentials); snapshot contains source only; sensitive
  scan reported with the push. README rewritten.
