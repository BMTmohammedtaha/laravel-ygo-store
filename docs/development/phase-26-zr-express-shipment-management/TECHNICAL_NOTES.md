# Phase 26 — Technical Notes

## Verified integration points

### Admin order and shipment flow

- `routes/admin.php` already registers `POST /orders/{order:ulid}/shipments` and `PATCH /orders/{order:ulid}/shipments/{shipment}` inside `can:orders.manage`.
- `OrderController::storeShipment()` and `updateShipment()` delegate to `ShipmentService`; update checks that the shipment belongs to the route order.
- `resources/js/pages/admin/orders/show.tsx` has a manual shipment form and renders `ShipmentEditForm` for each shipment. The page receives `can.manage` and `can.refund`.
- `ShipmentService::create()` locks the order, allows processing/packed/shipped orders, defaults new shipments to shipped, timestamps shipped/delivered, advances order status, and records activity.
- `ShipmentService::update()` locks shipment and order, updates fields/status, timestamps first shipped/delivered transitions, advances an order to delivered when all shipments are delivered, and logs activity.
- Permission catalog has `orders.view`, `orders.manage`, and `orders.refund`; no shipment-specific permission exists. Current route boundaries make `orders.manage` the appropriate default.

### Provider client and tracking

- `ZRExpressClient` uses base URL `https://api.zrexpress.app/api/v1`, `X-Api-Key`, `X-Tenant`, JSON requests, and a 10-second timeout. Credentials are stored encrypted by `ZRExpressCredentials`.
- `track()` sends `GET /parcels/{urlencoded tracking reference}` and currently requires response `state` to be an array. Its shape/state vocabulary has not been mapped to local statuses in this application.
- Customer tracking is in `Account\ShipmentTrackingController`; it is order-owner scoped and intended for ZR Express shipments with a tracking reference.
- Phase 14 explicitly excluded booking and states that staff-recorded tracking references are the source today.

### Available order parcel context

- `orders.delivery_type` is `home_delivery` or `stopdesk`; legacy null is treated as home delivery by consumers.
- Stop-desk details are snapshotted in `orders.zr_stopdesk_snapshot` and should be used as the booking destination when verified/provider-required.
- `order_addresses` snapshots contact, phone, address lines, city/state, postal code, and country but do not include baladiya ID.
- Product item weights are not established as a reliable aggregate parcel weight by this phase's current investigation. Require explicit staff input or verify a trustworthy derivation before sending weight.
- Order totals and item snapshots can provide declared value context, but the provider's currency and amount units must be confirmed before use.

## Verified booking and tracking contract

The official machine-readable index and endpoint pages were fetched on 2027-01-01:

- [API index](https://docs.zrexpress.app/llms.txt)
- [Create parcel](https://docs.zrexpress.app/reference/createparcelendpoint)
- [Get parcel by ID](https://docs.zrexpress.app/reference/getparcelbyidsupplierendpoint)
- [Search supplier parcels](https://docs.zrexpress.app/reference/searchsupplierparcelsendpoint)
- [Parcel state history and workflow states](https://docs.zrexpress.app/reference/getparcelstatehistorysupplierendpoint)
- [Search workflows](https://docs.zrexpress.app/reference/searchworkflowsendpoint)

| Contract detail | Verified behavior |
|---|---|
| Create request | `POST https://api.zrexpress.app/api/v1/parcels`; `X-Api-Key`, `X-Tenant`, JSON. |
| Required fields | `customer.customerId` UUID, `customer.name` (2–100 chars), `customer.phone.number1` in international format, `deliveryAddress.cityTerritoryId`, `deliveryAddress.districtTerritoryId`, at least one `orderedProducts[]`, `amount`, `description`, and `deliveryType`. `hubId` is required for `pickup-point`. |
| Product fields | `productName`, `quantity`, and `unitPrice`; `stockType` supports `local`, `warehouse`, and `none`. We send `none` because this store has no ZR catalog IDs. |
| Destination | Territory IDs are UUIDs. Home street is optional in the provider schema but this app requires the saved street. Stop-desk booking uses the immutable order hub snapshot and omits a home street. Delivery types are `home` and `pickup-point`. |
| Amount and weight | `amount` is DZD and includes delivery fee; maximum 150,000. Weight is optional. The official create schema does not state a weight unit, so the app omits weight and dimensions rather than infer or assume units. |
| Success | `201 { "id": "<uuid>" }`. A follow-up `GET /parcels/{id}` returns `trackingNumber` and `state`. |
| Errors | Validation is `400` with RFC 7807-like `type`, `title`, `status`, `detail`, `errors[]`, and `traceId`; missing referenced resources can be `404`. The app surfaces safe status-specific messages and does not return provider bodies. |
| Duplicate/recovery | `externalId` is documented as unique across parcels (max 100 chars); no idempotency header or duplicate HTTP status is documented. The app uses the order ULID as `externalId` and searches for exact `externalId` before posting and on retry. Provider uniqueness plus lookup prevents a blind duplicate retry; ambiguous results stop for support reconciliation. |
| State shape | Tracking returns an object-valued `state` with `name`; official docs show tenant workflow states and core state slugs. Workflow names are customizable. |

Sanitized fixtures used in tests:

```json
{"id":"88888888-8888-8888-8888-888888888888"}
```

```json
{"id":"88888888-8888-8888-8888-888888888888","trackingNumber":"16-ABC123-ZR","state":{"name":"commande_recue"}}
```

The community `dz-delivery` SDK was reviewed only as a secondary cross-check. It states that it is independent and its status mapping is marked draft; it is not used as the authority for this integration.

### Verified provider state mapping and boundaries

| Official provider state names | Local status | Evidence/handling |
|---|---|---|
| `commande_recue`, `OrderReceived`, `en_traitement`, `appel_confirmation`, `commande_confirmee`, `en_preparation`, `pret_a_expedier`, `ReadyToDispatch` | `pending` | Official create/workflow docs describe initial and pre-dispatch states. |
| `confirme_au_bureau`, `dispatch`, `vers_wilaya`, `en_livraison`, `sortie_en_livraison`, `OutForDelivery` | `shipped` | Official workflow docs describe hub, dispatch, and delivery states; provider parcel example includes `OutForDelivery`. |
| `livre`, `encaisse`, `recouvert` | `delivered` | Official workflow docs define delivered and later payment-settlement states. |
| Returned/cancelled or tenant-specific state names | Unmapped | Official docs do not provide one canonical returned/cancelled parcel state. Unknown values fail closed. Staff can still use the existing manual status form. Add a mapping only after a sanitized authorized tenant fixture confirms the exact state name and meaning. |

The status mapper normalizes case, accents, underscores, hyphens, and spaces, then matches only the exact allowlist above. It does not infer from prefixes or arbitrary substrings. If provider state regresses behind a local shipment milestone, sync leaves local shipment/order unchanged and records a safe ignored-regression activity. Shipment timestamps are first-observed milestones: `shipped_at` is set on first shipped/delivered state, `delivered_at` on first delivered state, and both remain as historical milestone times if a staff member later changes a shipment to returned. There is no `returned_at` column or automatic return order transition.

## Implemented design

1. Add a small booking method to `ZRExpressClient` that returns a normalized result (tracking reference plus only required provider identifiers), with validation of response shape and safe provider errors.
2. Add a dedicated `CreateZrExpressShipment` action. Validate the order, destination, delivery type, and explicit parcel inputs before making a provider request. Keep the provider call outside a long-running DB transaction.
3. After provider success, call `ShipmentService::create()` with `carrier = ZR Express` and returned tracking reference. This preserves the established locking, order transition, timestamps, and activity log.
4. Treat provider booking and local DB persistence as a distributed operation: if persistence fails after provider acceptance, return the known tracking reference to a safe operator recovery path and log a correlation/outcome without logging secrets or recipient payloads. A local transaction cannot roll back the provider booking.
5. Guard against duplicate local bookings and disable repeat UI submission. Use a provider idempotency key only if the official contract confirms its semantics. Document the residual retry/reconciliation behavior.
6. Add an admin sync action that only accepts a ZR Express shipment belonging to the route order. Map verified provider states to `ShipmentStatus`; unknown values must produce no write.
7. Route accepted status changes through `ShipmentService::update()` (or a narrowly scoped extension) so order workflow and activity behavior stay centralized.

## State and timestamp decisions

`ShipmentStatus` values are `pending`, `shipped`, `delivered`, and `returned`. Shipped and delivered timestamps record first-observed milestones and are retained if a manual edit later changes the current status. A direct transition to delivered also sets `shipped_at` when absent. Returned retains prior milestones; no `returned_at` column or order workflow transition was added. Sync regressions are ignored and logged with safe normalized metadata, so a provider state cannot revert a locally delivered order.

## Security and operational constraints

- Keep provider calls server-side. Never expose encrypted credentials in Inertia props.
- Do not log credentials, raw provider payloads, recipient details, or full address data. Log shipment/order IDs, normalized status, and outcome only.
- Validate tracking references and URL-encode them in provider paths as current `track()` does.
- Keep booking and tracking HTTP mocked in tests; no live API calls in CI.
- Avoid response caching for booking. Tracking cache policy should be explicit if introduced; an admin sync should normally fetch fresh provider state.

## Current implementation boundary

Admin booking and status sync use existing `can:orders.manage`. Booking uses immutable order snapshots and an explicit DZD collection amount, keeps manual shipment forms available, and routes local writes through `ShipmentService`. The customer tracking endpoint remains owner-scoped and read-only. No schema migration was needed. Provider sandbox acceptance remains outstanding; tests fake all provider HTTP.

## Schema expectations

No schema change was needed. The provider parcel ID is used for the create-follow-up lookup and safe support logs; retry reconciliation uses the order ULID external reference. A return timestamp can be added later only if product requirements need it.
