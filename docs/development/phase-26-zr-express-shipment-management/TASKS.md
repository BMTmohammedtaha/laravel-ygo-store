# Phase 26 — Task List

## Discovery and contract

- [x] Recheck current routes, policies/permission catalog, order detail UI, shipment service, order snapshot fields, and customer tracking guard.
- [x] Verify official ZR Express booking contract and record sanitized request/response fixtures, field units, state values, and duplicate semantics in `TECHNICAL_NOTES.md`.
- [x] Decide booking eligibility and what parcel inputs must be supplied by staff; identify safe recovery if provider acceptance precedes local persistence failure.
- [x] Confirm no migration is needed before proposing provider IDs or payload persistence.

## Booking

- [x] Add typed/validated booking client method using existing credentials, headers, timeout, and error conventions.
- [x] Add a booking action/service that validates eligibility and input, makes the provider call, then creates the local shipment through `ShipmentService`.
- [x] Handle provider-success/local-failure and duplicate submission explicitly; avoid claiming atomicity across HTTP and the database.
- [x] Add route under existing `can:orders.manage`; verify order/shipment ownership at every action boundary.
- [x] Add booking form and pending/error/success states to admin order details. Preserve manual shipment form.

## Tracking and status semantics

- [x] Record a provider-state → `ShipmentStatus` allowlist from official workflow docs; reject unknown states without mutating local state. Returned/cancelled provider states remain intentionally unmapped until a tenant fixture confirms them.
- [x] Define timestamp behavior for shipped, delivered, returned, and regressions; update `ShipmentService` so first-observed milestone timestamps and order workflow remain consistent.
- [x] Add admin track-sync endpoint and surface it only for ZR shipments with a tracking reference.
- [x] Reuse existing shipment update/workflow/activity mechanisms and log only safe metadata (shipment ID, normalized old/new state, outcome).

## Verification and docs

- [x] Add mocked HTTP tests for request construction, success parsing, provider errors, malformed/uncertain follow-up behavior, and missing credentials.
- [x] Add feature tests for permission boundaries, eligibility/input validation, home/stop-desk booking, booking success/failure/retry, status mapping, timestamps, order workflow, and activity logging.
- [x] Add regression coverage for manual shipment creation and customer tracking.
- [x] Update all four phase docs and `docs/PROGRESS.md`; no schema change was required.
- [x] Record focused/full PHP and frontend check results in `TESTING.md` after final verification.

## Completion gates

- [x] Contract gate is satisfied for booking and documented core states; tenant-specific returned/cancelled state vocabulary remains unmapped.
- [x] Automated tests use fake HTTP only; no test sends a live booking request.
- [ ] Manual acceptance covers one home-delivery order and one stop-desk order when provider sandbox/data supports both.
- [x] `composer lint:check`, `composer types:check`, `npm run types:check`, `npm run check`, focused tests, full PHP suite, and production build results are recorded.

## Remaining acceptance

- Authorized provider sandbox acceptance for home delivery and stop-desk remains unrun. Automated booking/sync tests use fake HTTP only.
- Tenant-specific returned/cancelled state names remain unmapped because the official docs expose configurable workflows without canonical state names for those outcomes. Unknown state values fail closed; local manual status management remains available.
