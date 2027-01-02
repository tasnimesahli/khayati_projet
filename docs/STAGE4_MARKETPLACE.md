# Stage 4 — Marketplace

Implemented on `rebuild/laravel` (initial data only):

- **Tailoring requests**: clients send a request from the tailor profile
  (description validated, one pending request per client/tailor), sent/received
  lists, detail page with WhatsApp contact, tailor accept/decline while pending
  only (policy-enforced). In-app notifications: `request.received` to the
  tailor, `request.accepted` / `request.declined` to the client. Accepting a
  request does not create an order (request→order conversion was not approved).
- **Reviews**: clients publish one review per tailor (stars + optional
  comment); a second submission is prevented because review edit/delete is an
  excluded optional feature in v1. Legacy duplicate reviews are preserved.
  Rating cache (`average_rating`, `reviews_count`) is refreshed in the same
  transaction and the tailor is notified (`review.received`).
- **Portfolio**: tailors upload validated images (JPG/PNG/WebP/GIF, 4 MB) to
  the public storage disk with title/caption/description/sort order, edit them,
  replace the image, or delete their own items (local file cleaned up; external
  initial URLs and bundled assets are never deleted from disk).
- **Client profile & measurements**: personal information and numeric
  centimetre measurements (shoulders, chest, waist, hips, sleeve, neck,
  length, notes) persist to MySQL/MariaDB.
- Login now lands on the requests page for both roles (tailor dashboard is
  Stage 5). All new strings exist in French (default), English and Arabic RTL.

Tests: `tests/Feature/StageFourMarketplaceTest.php` covers the request
lifecycle and notifications, duplicate guards, review uniqueness/cache,
portfolio upload/edit/delete/authorization/invalid files, client profile and
measurements, locales and the login redirect.
