# Phase 26 — Testing Plan

Phase 26 now has mocked client and admin feature tests. The official contract was fetched directly on 2027-01-01 and captured in `TECHNICAL_NOTES.md`. Keep results below as measured; do not carry forward historical suite counts as current results.

## Contract fixtures

- Booking and parcel lookup fixtures are sanitized examples from the official endpoint docs.
- Tests cover documented workflow states, unknown and malformed state responses. Returned/cancelled provider state names remain unverified and unmapped.
- Automated tests must use Laravel HTTP fakes. Never send a live booking request from the test suite.

## Client tests

1. Configured credentials produce the documented method/path, headers, and JSON payload.
2. Booking success extracts the exact provider tracking reference and any deliberately retained provider identifier.
3. Provider validation/auth/server errors become safe actionable errors; raw personal data and secrets are not surfaced.
4. Invalid/missing success response fields fail closed.
5. Missing credentials fail before any HTTP request.
6. Tracking requests encode the reference and parse the verified state shape.

## Admin feature tests

1. `orders.manage` can open/use the booking action; non-manager, customer, and guest requests are rejected.
2. Missing or invalid destination, stop-desk snapshot, delivery type, or required parcel inputs fail before booking.
3. Home-delivery booking sends the verified order snapshot and delivery type.
4. Stop-desk booking uses the persisted desk snapshot and does not substitute a newly selected desk.
5. Successful provider booking creates one local ZR Express shipment with the returned reference and uses existing order workflow transitions.
6. Provider failure creates no local shipment and returns an inline/actionable error.
7. Repeated submission behavior is covered, including provider success followed by local persistence failure according to the chosen recovery design.
8. Wrong-order shipment ID, non-ZR shipment, and missing reference cannot trigger tracking sync.
9. Each recognized provider state updates status/timestamps/order workflow through the shipment service and writes safe activity metadata.
10. Unknown/malformed provider state leaves shipment and order unchanged.
11. Regression after delivered and returned-state timestamp behavior match the written decision.
12. Existing manual shipment creation/update and customer-owned tracking continue to work.

## Manual acceptance

- Verify booking only in an approved provider sandbox or controlled operator session after contract verification; never use a production booking as a routine smoke test.
- Inspect home delivery and stop-desk payloads against their immutable order snapshots.
- Confirm retry guidance for the provider-accepted/local-write-failed case and verify no sensitive data appears in logs or flash errors.
- Confirm the admin page shows pending, success, provider failure, missing configuration, and sync failure states clearly.

## Verification results

| Check | Result |
|---|---|
| Contract lookup | Pass — official docs fetched; contract and limitations recorded |
| Focused Phase 26 tests | Pass — 20 tests, 70 assertions |
| Full PHP suite | 283 passed, 4 failed (287 tests / 2,413 assertions); failures are two stale permission-count expectations, error-page capitalization, and DZD zero formatting |
| `composer lint:check` | Fails on four untouched files: `PlaceOrder.php`, storefront `ProductController.php`, checkout `CheckoutController.php`, and `HandleInertiaRequests.php`; changed Phase 26 PHP files pass Pint |
| `composer types:check` | Fails with 24 existing errors outside Phase 26; targeted PHPStan for changed Phase 26 PHP files passes with 0 errors |
| `npm run types:check` | Pass — TypeScript check passed |
| `npm run check` | Fails on unrelated formatting in `oauth-provider-buttons.tsx`, `storefront-layout.tsx`, and three storefront pages; Phase 26 order page passes targeted `vp check` |
| `npm run build` | Pass — production bundle generated; existing optional `fontaine` and large-chunk warnings remain |

The focused suite uses Laravel HTTP fakes only. No live booking request or provider sandbox booking was sent. Provider sandbox home-delivery/stop-desk acceptance remains outstanding.
