# Package Checkout and Subscription Implementation

## Status

Package checkout and subscription activation are implemented using the existing order, payment, package, subscription, voucher, and ledger tables. This document describes the current implementation; it does not imply that refunds, recurring billing, or every package feature label has backend enforcement.

## Checkout and payment

- Template purchases and package subscriptions use the shared checkout route, order, order item, payment, invoice, voucher, and payment verification flow.
- Checkout prices are loaded from the database. Order items keep a product snapshot, including the package duration, quotas, and listed features at purchase time.
- Package orders create a `pending` subscription row linked to the order. The row does not grant access.
- Only a verified Midtrans notification or an admin-approved manual payment changes the order to paid and activates its subscription.
- Failed payment marks the pending subscription `cancelled`; expired payment/order marks it `expired`. Repeated callbacks do not repeat activation or revenue journals.
- Revenue is recorded by the existing ledger service using the payment idempotency key. A free template claim creates no order, payment, or revenue journal.

## Subscription lifecycle

`user_package_subscriptions.status` uses `pending`, `active`, `expired`, and `cancelled`.

- `pending`: linked package order is awaiting payment verification; `started_at` and `expires_at` are null.
- `active`: payment was verified. The start and expiry are calculated from the duration snapshot on the order item.
- `expired`: the period ended or the pending order expired. The hourly `subscriptions:expire` schedule updates records without deleting their history.
- `cancelled`: payment was rejected or failed. No active entitlement is granted.

Access checks require an active status, a start time not in the future, and an expiry time in the future (or no expiry for legacy records).

## Manual renewal policy

- Auto-renewal and recurring billing are not enabled.
- A user may buy an early renewal of the same finite-duration package. Its start time is the end of the latest active/scheduled period, so paid time is not lost.
- Early purchase of a different package is rejected. A different package can be purchased after the current subscription expires; upgrades and downgrades are not automatic.
- Renewal links are kept in `renewed_from_id`; previous subscription and order records remain.
- Template entitlements provided by the renewed package are extended through the new period. Individual template purchases remain independent and do not expire with a subscription.

## Package configuration and quotas

Package administration stores a description, price/promotional price, duration in days, active state, feature labels, and invitation/guest/gallery/template quotas. Paid package checkout requires a positive duration and price. Product configuration is snapshotted in the order item.

Backend quota checks currently apply as follows:

- Invitation count: per user account, using the active package's `invitation_quota`.
- Premium template entitlements: per subscription, using `template_quota`.
- Guest count and gallery image count: per invitation, using the active package's `guest_quota` and `gallery_quota`.
- Guest and gallery changes do not delete existing data when a subscription expires.

`PackageFeature` currently stores an administrator-entered label and included flag, not a stable capability key. The checkout, invoice, and dashboard display and snapshot those labels, but do not use arbitrary text as authorization rules. A future capability mapping is needed before those labels can safely gate RSVP, music, gifting, or branding behavior.

## Payment methods and accounting

The `payment.enabled_methods` setting is the source of truth for checkout. Midtrans methods are filtered out unless `MIDTRANS_SERVER_KEY` is present; manual transfer remains available when enabled. An empty setting produces no checkout choices and backend validation rejects every method.

Verified payments are posted to the existing accounting ledger. Free template access is not revenue. Refund processing is not implemented by this batch and must not be inferred from a reversed order or journal.

See [PAYMENTS.md](./PAYMENTS.md) for environment and scheduler setup.
