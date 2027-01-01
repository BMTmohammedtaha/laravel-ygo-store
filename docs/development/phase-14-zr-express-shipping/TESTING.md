# Verification Plan

## Latest verification (2027-01-01)

- `composer lint:check`, `npm run types:check`, and `npm run check`: pass (183 frontend files formatted, 175 linted).
- `php artisan test`: pass, 233 tests / 2,052 assertions (includes `ZRExpressCheckoutTest`: 11 tests / 97 assertions).
- `npm run test:frontend`: pass, 3 files / 6 tests (includes 2 checkout ZR auto-quote tests).
- `npm run build`: pass.
- `composer types:check`: 3 pre-existing Larastan errors remain outside Phase 14 (`CreateProduct`, `AddressService`); Phase 14 ZR type errors were resolved.
- `composer test` stops at the Larastan step because of those 3 pre-existing errors; its Pint check and the full PHPUnit suite were run separately and pass.

## Implementation acceptance checks

- Confirm the migration creates location tables and address relation; seed exactly 69 wilayas and 1541 baladiyas.
- Confirm existing order/payment snapshots are not rewritten and catalog numeric amounts are unchanged by currency migration.
- With fake provider responses, verify encrypted credential storage, auth headers, live quote amount, five-minute expiration, wrong destination/cart/user rejection, API error handling, and tracking response mapping.
- Verify direct commune rates, provider parent fallback, local wilaya fallback, deduplicated fallback requests, missing home price errors, unmapped destinations making no provider calls, and failed quote attempts clearing prior session quotes.
- Verify checkout activation is rejected for another or missing destination and order placement rejects a quote issued for a different baladiya.
- Verify checkout automatically calls the quote endpoint for a saved address and after selecting a new wilaya/baladiya in the frontend test suite.
- Verify territory sync handles aliases, Arabic normalization, global unique fallback, duplicate remote mappings, pagination, and transactional mapping reset.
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
