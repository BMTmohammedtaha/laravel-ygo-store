# Phase 14 — ZR Express Shipping Integration

## Objective

Make DZD the store's primary currency, provide Algeria wilaya and baladiya address data, and integrate ZR Express for checkout shipping quotes and order tracking. Configure the provider from a protected admin settings tab.

## Dependencies and implementation order

1. Use the ZR Express credentials supplied as `secretKey` and `tenantId`; send them as `X-Api-Key` and `X-Tenant`. Verify credentials from admin settings before using live quotes.
2. Seed the 69-wilaya / 1541-baladiya dataset sourced from the 2026 administrative division listing; see `docs/data/algeria-wilaya-data.md`. ZR coverage is mapped independently: the provider exposes 58 wilayas and 1541 communes. All 1541 local baladiyas can be mapped to provider communes, and each mapped baladiya records its provider parent territory (`zr_parent_territory_id`) for rate fallback; the 11 extra local wilayas (codes 59–69) have no provider wilaya-level ID and rely on commune/parent mappings.
3. Set DZD as the primary store currency. No automatic conversion is performed because no exchange rate or conversion policy was supplied; existing numeric catalog amounts remain unchanged and require operator review.
4. Add customer/admin address selection backed by the wilaya/baladiya dataset.
5. Add ZR Express credentials/configuration and provider integration for shipping quotes and tracking, including destination-aware quote validation and automatic checkout recalculation.

## Scope

### Currency prerequisite

- Configure DZD as the store's primary currency, with an explicit locale and display symbol/format.
- Existing currency settings, active cart currency codes, and format defaults are changed to DZD. Product price integers, coupons, seeded shipping fees, and historical orders are not arithmetically converted.
- Preserve historical order/payment amounts and their currency meaning. Define and document any conversion or data migration before applying it; never silently reinterpret existing amounts as DZD.
- Ensure checkout quote, order, payment, refund, admin report, and storefront formatting use consistent DZD values.

### Address reference data

- Add the 69 wilayas and 1541 baladiyas from the source/version recorded in `docs/data/algeria-wilaya-data.md`.
- Store stable codes/identifiers and localized names when available. Each baladiya belongs to one wilaya; prevent orphaned or duplicate entries.
- Add searchable/selectable wilaya and baladiya controls to customer addresses and checkout, with server-side validation against the reference data.
- Keep saved address snapshots on existing orders stable when reference names change.

### ZR Express settings

- Add a dedicated ZR Express section/tab to admin store settings for the supplied secret key and tenant ID.
- Store secrets encrypted at rest, never return secret values to the browser, redact them from validation errors/logs/activity logs, and show only configured/unconfigured state with an explicit replace/clear action.
- Restrict viewing/updating provider settings to the existing settings permission policy. Validate credentials through a safe provider operation only if the API supports it.
- Keep provider credentials out of source control, seeders, client props, URLs, and order data.

### Quotes and tracking

- Implement ZR Express behind a shipping-provider contract so checkout and order workflows do not depend on HTTP details.
- Calculate/obtain a quote from the provider using the validated destination, parcel/order inputs, and any provider-required service options. Display the returned DZD shipping cost and service/estimated delivery data only when present in the documented response.
- Resolve rates by trying the direct commune territory, provider parent territory, then local wilaya territory; use the first valid `home` delivery price. A destination with no mapping or no valid rate produces a clear error instead of a stale or zero quote.
- Validate quote ownership, expiry, currency, destination baladiya, and amount on the server before order placement; do not trust a client-submitted shipping amount. Failed quote attempts must clear any previous quote.
- Calculate the quote automatically in checkout after the destination is selected or changed, keep quote state synchronized with the selected wilaya/baladiya, and provide a manual retry path with visible error feedback.
- Persist the selected provider/service and quote reference with the order. Make shipping cost and currency visible in checkout, order totals, admin order view, invoice, and relevant reports without rewriting past snapshots.
- Track an order after its ZR Express tracking number is recorded through the existing shipment workflow. Tracking requests use documented provider responses and are restricted to the owning customer; no shipment booking is performed.
- Expose tracking reference/status to customers using documented provider responses. Avoid leaking provider credentials or raw payloads.
- Handle timeouts, provider downtime, malformed responses, duplicate requests, and rate limiting with clear checkout/admin messages and safe logs. Define whether a local/manual shipping fallback remains selectable.

## Out of scope

- Other shipping carriers, payment gateway changes, automated currency exchange, and unsupported ZR Express operations.
- Claiming a delivery date or service guarantee not supplied by the provider.
- Importing municipality data from an unverified source or changing historical order amounts without an approved migration policy.

## Deliverables

- DZD primary currency configuration and documented safe treatment of existing money data.
- Verified 69-wilaya/baladiya reference dataset with integrity checks and address UI/API integration.
- Protected ZR Express settings tab and encrypted credential storage.
- Provider adapter for quote calculation and supported shipment/tracking operations.
- Checkout, customer order, and admin order UI updates.
- Automated tests using a fake HTTP transport/provider fixtures; no test should require live credentials or contact the live provider.
- Updated architecture, database, settings, and deployment documentation as implementation requires.

## Acceptance criteria

1. DZD is consistently used as the primary store currency, and historical amounts keep their original interpretation.
2. The approved reference dataset contains exactly 69 wilaya entries and valid baladiya mappings; invalid combinations are rejected server-side.
3. ZR Express credentials are editable only by authorized admins, encrypted at rest, omitted from client responses, and redacted from logs.
4. Checkout displays a server-verified ZR Express shipping quote in DZD (direct commune, provider parent, or mapped wilaya fallback), automatically recalculates when the destination changes, and refuses stale, invalid, mismatched-destination, mismatched-currency, or client-tampered values.
5. An eligible order can show the supported ZR Express tracking reference and mapped status without exposing raw secrets.
6. Provider outage, timeout, invalid response, and duplicate-submit cases have defined safe behavior and user-facing errors.
7. Unit/feature tests cover currency consistency, address validation, settings authorization/secret handling, quotes, shipment/tracking mapping, and provider failures using mocked responses.

## Implementation notes / remaining operational decisions

- Local workspace setup is complete: the Phase 14 migrations are applied, `ShippingMethodSeeder` created the `zr-express` method, and live territory sync matched 1541/1541 baladiyas (0 unavailable). Provider territory sync uses pagination, renamed-wilaya aliases, normalized French/Arabic matching, and unique global fallback matching.
- Production ZR credentials are not configured in this workspace; deploy migrations, seed reference data, verify credentials, and run territory sync from the admin tab after deployment.
- Catalog amounts are unchanged numeric values. Review active catalog prices and edit them to intended DZD amounts before taking live orders.
- Booking a shipment through the provider API is not implemented; staff must record the tracking number through the existing shipment workflow.
- Rate resolution falls back from direct commune to provider parent to local wilaya. Destinations that later lose provider coverage or lack any mapped candidate remain unavailable for ZR quotes with explicit checkout errors.
- Automated coverage uses mocked provider responses; live provider acceptance checks remain operational work.
