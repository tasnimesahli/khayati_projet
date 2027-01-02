# Stage 8 — Verified legacy data importer

Stage 8 completes the migration tooling for both legacy Khayati schemas. It
was developed and tested with **synthetic fixtures only**. Tasnime's current
decision remains initial data only: **no real customer data has been imported,
and a real import still requires Tasnime to identify/approve the source data
and the cutover window.** Database dumps, backups, password hashes from a
real system, and sensitive data must never be committed to GitHub.

## Commands

Analyze an export without writing:

```bash
php artisan khayati:legacy-import repo --file=/secure/path/repo-export.json --dry-run
php artisan khayati:legacy-import zip  --file=/secure/path/zip-export.json  --dry-run
```

Import into an empty or importer-created staging database. `--force` is an
explicit acknowledgement of that target; it does not override the production
refusal or any validation/conflict issue:

```bash
php artisan khayati:legacy-import repo \
  --file=/secure/path/repo-export.json \
  --assets-root=/secure/path/legacy-files \
  --copy-images \
  --force
```

Verify the current database, optionally against the source export:

```bash
php artisan khayati:legacy-verify
php artisan khayati:legacy-verify repo --file=/secure/path/repo-export.json
php artisan khayati:legacy-verify zip  --file=/secure/path/zip-export.json --json
```

Use `--skip-file-check` only when image files are intentionally verified in a
separate step. Use `--no-preserve-ids` only if allocating fresh IDs is an
explicit migration decision; the import map still records every legacy ID.

## JSON export format

The importer accepts one JSON object whose keys are legacy table names and
whose values are arrays of row objects:

```json
{
  "tailors": [
    {
      "id": 10,
      "username": "example-atelier",
      "password": "<existing bcrypt or Argon hash>",
      "fullname": "Example Tailor",
      "city": "Casablanca",
      "specialty": "Caftan",
      "email": "tailor@example.test",
      "phone": "+212600000000",
      "shop": "Example Atelier",
      "description": "Example bio",
      "avatar": "back_end/uploads/avatars/example.jpg",
      "created_at": "2026-01-01 10:00:00"
    }
  ],
  "clients": [],
  "commandes": [],
  "portfolio_images": []
}
```

Export every table, including empty tables, so the report is unambiguous.
Keep the export outside the repository with restrictive file permissions. It
contains password hashes and personal data even though reports never print
hashes or row contents.

### Repo schema (`repo`)

| Legacy table | Imported as | Important mapping |
|---|---|---|
| `tailors` | `users` + `tailor_profiles` | `fullname` → `name`; `shop` → `shop_name`; `description` → `bio`; `avatar` → `users.avatar_path`; generated unique slug |
| `clients` | `tailor_clients` | Seven measurement fields preserved as entered text; `F`/`M` → `female`/`male`; never auto-linked to an account |
| `commandes` | `orders` + one `order_status_history` row | `comment` → `client_comment`; `measurements` → snapshot; codes preserved; balance remains DB-generated |
| `portfolio_images` | `portfolio_items` | `caption` preserved; local path normalized or external URL preserved |

Order statuses are canonicalized from English, canonical keys, and the repo's
French values: `A faire`/`À faire` → `pending`, `En cours` → `in_progress`,
`Termine`/`Terminé` → `completed`, and `Livré` → `delivered`. Unknown values
stop the import.

### ZIP schema (`zip`)

| Legacy table | Imported as | Important mapping |
|---|---|---|
| `users` | `users` | Client/tailor role preserved; password hash verbatim |
| `tailor_profiles` | `tailor_profiles` | `profile_picture` → `users.avatar_path`; generated unique slug |
| `client_profiles` | `client_profiles` | Gender normalized |
| `measurements` | `measurements` | Numeric centimetres; absent shoulders/sleeve remain `NULL` |
| `requests` | `tailoring_requests` | Status preserved; `ai_image_path` preserved as a column only, with no AI feature |
| `ratings_reviews` | `reviews` | Duplicate legacy reviews are all preserved; rating cache recomputed |
| `gallery_portfolio` | `portfolio_items` | Title/description preserved; external URLs preserved |

## Safety and conflict rules

- **Production is refused**, even with `--force`.
- Actual import requires `--force`; dry-run writes nothing.
- The target must be empty or contain only rows recorded in
  `legacy_import_map`. Initial-seeded or otherwise unmapped application rows
  stop the import. This permits a repo import followed by a ZIP import into
  the same staging database without merging identities.
- Analysis reports unknown tables/columns, missing required fields, duplicate
  IDs/emails/usernames/codes, orphan foreign keys, wrong account roles,
  invalid roles/statuses/genders/stars/dates/money/measurements, unsafe image
  paths, and non-hash password values. Any issue refuses the whole import.
- Existing email, username, order-code, or tracking-code values are conflicts
  unless they belong to the exact previously mapped legacy row. Accounts are
  never merged by email, phone, name, or ID.
- Legacy IDs are preserved when free. If an ID is already used by the other
  source, a new ID is allocated and recorded in `legacy_import_map`.
- Every imported entity stores a SHA-256 checksum of its canonical source
  row. Re-running the same export is idempotent and skips mapped rows. A
  changed row with the same source/entity/legacy ID is a conflict, not an
  update.
- Password hashes are inserted verbatim through the query builder so Laravel's
  `hashed` cast cannot rehash them. Plaintext-looking values are refused.
- CRM cards are not linked to marketplace accounts during import. Linking
  remains the existing manual, explicit-confirmation workflow.
- The order code sequence is advanced beyond the largest imported `KHY-####`
  or `TRK-####` number so imported codes are never reused.
- Tailor rating count/average caches are recomputed from imported reviews.
- Imported order history contains one truthful seed row for the known legacy
  status; intermediate transitions and delivered/response timestamps are not
  invented.

## Image mapping and copying

External `http://` and `https://` URLs are preserved verbatim. Local paths are
reported and normalized deterministically, for example:

| Legacy path | New path |
|---|---|
| `back_end/uploads/avatars/example.jpg` | `avatars/example.jpg` on the public storage disk |
| `back_end/uploads/portfolio/example.jpg` | `portfolio/example.jpg` on the public storage disk |
| `front_end/images/example.jpg` (portfolio) | `images/example.jpg` in `public/` |
| `uploads/example.jpg` (portfolio) | `portfolio/example.jpg` on the public storage disk |

With `--assets-root`, every referenced local avatar/portfolio file must exist
under that root (the importer also checks the path without `back_end/` or
`front_end/`, the mapped path, and the basename). With `--copy-images`, files
are copied before the database transaction and an existing destination with
different content is never overwritten. If the database transaction later
rolls back, copied files may remain as harmless orphans and can be reused by a
corrected re-run; they are not deleted automatically.

`ai_image_path` is mapped/reported and preserved, but its file is not required
or copied because no AI feature is in scope.

## Verification report

`khayati:legacy-verify` is read-only and reports:

- row counts and min/max IDs for application, sequence, import-map, and
  notification tables;
- order and request status counts;
- foreign-key orphan counts for every application relationship;
- per-tailor review counts/averages and rating-cache mismatches;
- external/local image counts, image paths, and missing local files;
- largest imported code number and the next code-sequence value;
- import-map counts by source/entity;
- when a dataset is supplied: expected vs mapped counts, legacy/new ID
  ranges, row checksums, mapped status counts, expected rating averages, and
  expected image paths.

The command exits non-zero when verification fails. Save the JSON report with
the migration records outside GitHub if it describes real data.

## Real-data runbook (requires separate approval)

Do not run this section until Tasnime provides/approves the real source and
explicitly approves staging import and, later, cutover.

1. **Identify the source of truth.** Confirm whether repo, ZIP, both, or a
   live MySQL database is authoritative. Do not treat either initial seed as real
   customer data, and do not migrate documented initial accounts as production
   logins.
2. **Back up first.** Take a `mysqldump` of the legacy database and copy all
   upload/image directories. Record SHA-256 checksums, store the backup
   outside the repository, and test-restore it into an isolated database.
3. **Keep three copies separate:** untouched original backup, staging legacy
   copy/export, and new Laravel staging database. Keep the original ZIP and
   legacy repository untouched.
4. **Prepare staging.** Configure a non-production Laravel environment and an
   empty MySQL/MariaDB database, run migrations, and do not run initial seeders.
5. **Export JSON and assets** from the staging legacy copy into a restricted
   directory outside Git. Include all tables and preserve password hashes.
6. **Dry-run** each source. Resolve every issue manually; do not edit source
   data silently to make the report pass. Record decisions in the issues log.
7. **Import** repo and/or ZIP with `--force`, `--assets-root`, and
   `--copy-images`. Review imported/skipped counts, warnings, image mappings,
   and the automatic verification result.
8. **Verify independently** with `khayati:legacy-verify ... --json`; compare
   counts, ID ranges, status counts, rating averages, orphan checks, image
   paths/files, code sequence, and sample records against the source.
9. **Test migrated login** on staging with an approved test account whose
   password is known to its owner/tester. Never ask for or record a real user's
   password in chat, Git, or the migration report.
10. **Write freeze and final import.** For cutover, freeze legacy writes,
    take a fresh backup/export, repeat dry-run/import/verification into the
    prepared target, and only then switch traffic with explicit approval.
11. **Rollback.** Until cutover is accepted, rollback is to keep serving the
    legacy application/database. After a switch, restore the pre-cutover
    Laravel backup or return traffic to legacy according to the approved
    cutover plan; do not delete legacy files/data or merge to `master`
    without separate explicit approval.
12. **Retain evidence safely.** Keep backups, exports, checksums, issues log,
    and verification JSON outside GitHub with restricted access and an agreed
    retention period.

## Synthetic test fixtures

- `tests/Fixtures/legacy/repo.synthetic.json`
- `tests/Fixtures/legacy/zip.synthetic.json`

The fixtures contain a `__SYNTHETIC_BCRYPT_HASH__` placeholder. Tests replace
it at runtime with a hash of a synthetic test password, so no legacy initial
password, real hash, or customer data is committed. Coverage includes both
schemas, French statuses, ID preservation/collision allocation, verbatim hash
login, duplicate reviews, `ai_image_path`, image copying/missing assets,
idempotency, checksum conflicts, unmapped targets, production refusal,
rollback/refusal on invalid data, and verification failures.
