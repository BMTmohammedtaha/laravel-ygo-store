# Phase 26 — ZR Express Shipment Booking and Tracking

## Goal

Let order managers book eligible orders with ZR Express from the existing admin order page, persist the returned provider tracking reference, and explicitly synchronize carrier status. Preserve manual shipment creation and customer tracking.

## Verified starting point

- Admin order details already display shipments and expose manual create/update forms.
- `POST /admin/orders/{order:ulid}/shipments` and `PATCH /admin/orders/{order:ulid}/shipments/{shipment}` are under `can:orders.manage`.
- `ShipmentService::create()` owns local shipment creation, order locking, workflow transitions, timestamps, and activity logging. `update()` owns edits and delivery completion.
- Local shipment states are `pending`, `shipped`, `delivered`, and `returned`.
- `ZRExpressClient` already supports authenticated requests, a 10-second timeout, rates, and `GET /parcels/{trackingNumber}`. Tracking responses currently require an object-valued `state`.
- Order delivery type and stop-desk snapshot are available from Phase 21. Order address snapshots do not retain a baladiya ID.

## Scope

### Booking

- Add a ZR Express booking operation to the server-side client only after confirming the current provider contract, endpoint, request schema, success response, and duplicate/idempotency behavior from an accessible official reference or provider sandbox.
- Add an explicit admin booking action on the order detail page. Reuse `orders.manage`; do not add a second permission unless role semantics prove that booking needs to be separated from all order management.
- Derive destination/contact/delivery type from immutable order snapshots. Use a selected desk snapshot for stop-desk orders. Do not silently substitute an address or desk when required data is missing.
- Make parcel dimensions/weight/value inputs explicit where the order does not provide trustworthy values. Do not invent weight from absent item data or assume provider units.
- On provider success, store carrier `ZR Express`, provider tracking reference, and any verified service metadata through `ShipmentService::create()` so existing order transitions and activity logging remain authoritative.
- Prevent repeat submissions while the action is in progress and detect an existing ZR Express booking for the order. Provider idempotency cannot be claimed until confirmed.
- Explain the distributed failure case: the provider may accept a parcel before local persistence fails. Provide a safe recovery path using the returned tracking reference and log enough non-sensitive context for support; never log credentials or raw personal-data payloads.

### Tracking synchronization

- Add an admin-only sync action for shipments whose carrier is ZR Express and whose tracking reference is present. Keep the existing customer tracking endpoint read-only.
- Map provider states through a documented, tested allowlist to the four local statuses. Unknown or malformed states must leave local data unchanged and return a clear error.
- Reuse `ShipmentService::update()` for the local status write and activity log. First fix or explicitly account for its current timestamp behavior: reverting away from shipped/delivered does not clear timestamps, and a transition to returned has no defined timestamp semantics.
- Do not change order status for an unknown, stale, or invalid provider state. Define expected behavior when a provider reports a regression after local delivery.

### Out of scope

- Customer shipment booking, automated polling/webhooks, label printing, pickup scheduling, parcel cancellation, or return booking.
- Provider-specific fields or schema migrations without a confirmed contract and demonstrated need.

## Dependencies

- Phase 07: shipment model/service, order workflow, admin order detail and `orders.manage` permission.
- Phase 14: ZR credentials/client and customer tracking.
- Phase 21: delivery type and stop-desk snapshot.

## Acceptance criteria

1. Admin order managers can book from an eligible order; all other users are blocked by the existing authorization boundary.
2. Booking is unavailable with an actionable validation error when credentials or required destination/parcel inputs are missing.
3. A successful mocked booking creates exactly one local shipment with the exact provider tracking reference and ZR Express carrier, using the existing service workflow.
4. Provider rejection creates no local shipment and displays a useful error without exposing secrets or raw personal data.
5. Duplicate clicks/retries cannot silently create duplicate local bookings; provider-side duplicate behavior and recovery after provider-success/local-failure are documented and tested to the extent supported by the contract.
6. Tracking sync accepts only recognized provider states, persists through `ShipmentService`, maintains correct timestamps/order workflow, and logs the sync without sensitive payload data.
7. Non-ZR shipments, missing tracking references, wrong order/shipment pairs, and unauthorized requests are rejected.
8. Existing customer tracking and manual shipment flows remain covered by regression tests.
9. All provider HTTP is mocked in automated tests. No live booking is used for verification.

## Contract gate

The official booking contract is captured in `TECHNICAL_NOTES.md`, including request and response fields, units and enums, errors, unique `externalId` behavior, and sanitized fixtures. No idempotency key or duplicate conflict status is documented; implementation reconciles by exact `externalId` lookup before create and on retries. Provider tenant workflows are customizable, so unknown, returned, cancelled, and custom state names remain fail-closed until an authorized tenant fixture confirms their meaning.

## Implementation status (2027-01-01)

Core booking and tracking synchronization are implemented against the official contract captured in `TECHNICAL_NOTES.md`. Booking handles duplicate/retry recovery with the unique external order reference and preserves manual shipment entry. Sync maps documented core states and fails closed for unknown states. Returned/cancelled mappings and live sandbox acceptance remain outstanding because the official docs do not define canonical provider state names for them and no authorized sandbox fixture was available. No schema migration was required.
