# Stage 5 — Workshop (dashboard, client cards, orders)

Implemented on `rebuild/laravel` per the approved final plan. Legacy files and
`master` untouched. Initial data only.

## Delivered

- **Dashboard** (`dashboard`, tailor only): client cards, orders, active,
  ready, delivered, pending marketplace requests, order value, advances
  received, outstanding balance; recent orders and upcoming deliveries.
  Tailor login/registration lands on the dashboard; clients land on requests.
- **CRM client cards** (`clients.*`): CRUD, search (name/phone/email),
  pagination, detail with measurements (free text preserved exactly as
  entered) and order history. Deleting a card warns with its order count;
  orders cascade.
- **Manual account linking** (plan D2): a card can be linked to a client
  account only by entering that account's exact email and ticking an explicit
  confirmation. No automatic merging by email/phone, tailor accounts cannot
  be linked, one account cannot be linked to two cards of the same tailor,
  unlinking is always available.
- **Orders / commandes** (`orders.*`): CRUD, status filter, search by
  order/tracking code, garment or client name; next-code preview that never
  consumes a value; atomic never-reused `KHY-####` / `TRK-####-XXXXXX` codes;
  measurements snapshot copied from the card at creation; price / advance /
  generated balance; delivery date; client-visible comment.
- **Status workflow**: the four canonical statuses
  (`pending`, `in_progress`, `completed`, `delivered`) may be set in either
  direction so a tailor can correct a mistake; every change is recorded in
  `order_status_history`. `delivered_at` is set on delivery and cleared if
  the order moves back.
- **Linked-client order view** (`client.orders.index/show`, read-only): a
  client account sees only orders whose CRM card is linked to them, with
  amounts, snapshot, status history and WhatsApp/call to the atelier.
- **In-app notifications** (database only, no email/SMS): order creation,
  important updates (delivery date, price, advance, client comment) and
  status changes notify the linked client account only — never CRM-only
  clients, never the tailor themselves. One notification per action
  (ready/status wins over generic update). Action links open the client
  order detail.
- Policies (`TailorClientPolicy`, `OrderPolicy`), Form Requests, services
  (`TailorClientService`, `OrderService`), French-default FR/EN/AR strings,
  Arabic RTL, dark mode, responsive Atelier Moderne pages.

## Not in this stage

Public tracking by code is Stage 6. Accepting a marketplace request still
does not create an order (optional feature not approved).
