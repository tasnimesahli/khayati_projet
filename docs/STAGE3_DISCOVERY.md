# Stage 3 — Public discovery

Delivered on `rebuild/laravel` (initial data only, French default, AR/FR/EN + RTL):

- Landing (`home`): hero, featured tailors from the database ordered by cached
  rating/review count, how-it-works, why-choose, and a tracking note. Public
  tracking by code is Stage 6, so no tracking form/button is shown yet; the
  card links to Explore instead of a dead/fake action.
- Explore (`tailors.index`) and Search (`tailors.search`): server-side
  pagination (9/page), text search over tailor name/shop/specialty, canonical
  city filter, specialty filter, minimum rating, sort by rating/reviews/name,
  result count, reset, and empty state.
- Tailor profile (`tailors.show`, by slug, 404 for unknown slugs): shop, name,
  city, specialty, bio, avatar or initials fallback, rating summary, portfolio
  gallery, paginated client reviews, WhatsApp/call buttons with digit-sanitized
  phone numbers. Email addresses are never shown publicly.
- Owner controls: a tailor viewing their own profile gets an edit-profile link
  to Settings. Portfolio management and request submission are Stage 4, so the
  profile shows honest explanatory CTAs (register/login for guests, WhatsApp
  contact for clients) instead of a non-functional request form.
- Initial seeder enriched idempotently: 6 initial tailors, 2 SVG portfolio pieces
  each (bundled text assets, no binaries), initial reviews with cached ratings
  refreshed for every tailor.
- Atelier Moderne styling, dark mode, responsive layout, accessible labels,
  SEO meta description per page; preview gate/noindex unchanged.

Tests: `tests/Feature/StageThreeDiscoveryTest.php` covers featured ordering,
pagination, privacy (no public email), all filters, sorting, profile
portfolio/reviews/contact sanitization, 404 slug, owner/guest CTAs, AR RTL /
EN / FR rendering, and seeder idempotency.
