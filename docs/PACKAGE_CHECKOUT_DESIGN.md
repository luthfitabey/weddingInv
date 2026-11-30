# Package Checkout Integration Design

## Status

**Design only. Package purchase is not implemented.** The pricing page must not link to a package checkout route until product rules and the implementation below have been approved.

## Current implementation

- `packages` stores package identity, price, invitation/guest/gallery quotas, active/featured state and display order. Later columns add duration, template quota and promotional pricing. Package features are stored in `package_features`.
- `user_package_subscriptions` can associate a user, package, order and start/expiry timestamps, but no current service creates or enforces subscriptions.
- `OrderService::create()` accepts a template slug, snapshots the template and its price into `order_items`, and creates the existing payment record. Its flow cannot create a package order.
- `order_items.template_id` is non-null and constrained to `templates`; it also has `product_type` and `product_snapshot`. `AccessService` only grants `user_template_access`.
- Voucher eligibility currently names template IDs and template category IDs. The current `/checkout/{slug}` route is for template checkout only.

Evidence: `database/migrations/2026_11_30_000001_create_public_cms_tables.php`, `database/migrations/2026_11_30_000002_create_orders_payments_tables.php`, `database/migrations/2026_11_30_100000_add_admin_management_fields.php`, `app/Services/OrderService.php`, `app/Services/AccessService.php`, and `routes/web.php`.

## Proposed implementation, subject to product decisions

1. Add a dedicated package checkout route, separate from template checkout, and protect it with the existing `auth`, `active`, and `verified` middleware. Guests should return to that URL after login/verification.
2. Introduce a package-order operation that accepts only an active package slug, locks the package row, computes the server-side applicable price, and creates the order, immutable item snapshot, payment, and any voucher reservation in one database transaction. Reuse the current payment methods, private manual-proof flow, webhook verification, order status history, invoice and idempotency rules.
3. Evolve `order_items` additively to support a package line: permit a nullable `template_id`, add a nullable `package_id` with safe historical behavior, and enforce the `product_type`/foreign-key invariant in application validation. Preserve all existing template line items and their snapshots. Do not infer the purchased package or its historical price from the package's current row.
4. On verified successful payment only, create or extend the package subscription exactly once using the order/payment idempotency key. Unsuccessful or expired payments must not grant access. Keep the existing `user_template_access` behavior unchanged for template purchases.
5. Add one entitlement/quota service used by invitation creation and every applicable guest, gallery, and template action. Read package entitlements from the user's active subscription; do not rely on UI-only limits.
6. Extend voucher rules only after deciding whether packages qualify. If allowed, validate the package eligibility and discount from locked server-side records and snapshot the discount and resulting amount on the order.
7. Preserve a clear distinction between package subscriptions and template ownership in dashboard UX and audit history. Package edits must not mutate existing order item snapshots or subscription start/expiry dates.

## Decisions required before implementation

- Is a package a one-time purchase, a recurring subscription, or either?
- Do invitation/guest/gallery/template quotas count concurrently or cumulatively, and what happens when a quota is reached?
- Are quotas unlimited when zero/null, and does an expired subscription remove existing invitations or only block new actions?
- Do purchases extend an active subscription, replace it, or create a separate entitlement? Can users renew early?
- Is promotional price valid for orders created within the promotion window, and is that order price fixed through delayed payment?
- Can vouchers apply to packages? If yes, what eligibility and stacking rules apply?
- Are refunds, cancellations, transfer between users, and package deletion supported after purchase?
- Which package features are informational labels versus enforceable capabilities?

No values or commercial rules above should be assumed in implementation. Once agreed, add migrations, service logic, authorization, entitlement checks and focused tests before exposing purchase calls to users.
