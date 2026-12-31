# Verification Plan

## Implementation acceptance checks

- Confirm the migration creates location tables and address relation; seed exactly 69 wilayas and 1541 baladiyas.
- Confirm existing order/payment snapshots are not rewritten and catalog numeric amounts are unchanged by currency migration.
- With fake provider responses, verify encrypted credential storage, auth headers, live quote amount, five-minute expiration, wrong destination/cart/user rejection, API error handling, and tracking response mapping.
- Verify all locations select correctly and ZR unavailable destinations cannot receive a quote.
- Verify customer tracking checks order ownership and only requests ZR for ZR Express shipments.

## Implementation acceptance checks

- DZD: review actual active product and shipping prices before production. The migration deliberately does not convert them.
- Reference data: verify 69 unique wilaya records, 1541 unique baladiya codes, no orphan municipalities, and server-side baladiya validation.
- Settings: verify permission enforcement, encrypted persistence, secret omission on reads, explicit clearing, and safe error behavior.
- Quotes/tracking: verify mocked success, malformed response, expiry, destination mismatch, timeout, provider unavailability, ownership checks, and tracking-state display.
- Regression: verify saved addresses, order snapshots, payment/refund flows, invoices, reports, and manual shipping fallback.
- Provider account smoke check remains operational setup work and requires merchant credentials.
- Do not use live provider credentials in automated tests. Keep any sandbox smoke check separate from CI and protect customer data.
