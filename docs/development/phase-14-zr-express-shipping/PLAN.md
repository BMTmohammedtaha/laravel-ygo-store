# Phase 14 — ZR Express Shipping Integration

## Objective

Make DZD the store's primary currency, provide Algeria wilaya and baladiya address data, and integrate ZR Express for checkout shipping quotes and order tracking. Configure the provider from a protected admin settings tab.

## Dependencies and implementation order

1. Use the ZR Express credentials supplied as `secretKey` and `tenantId`; send them as `X-Api-Key` and `X-Tenant`. Verify credentials from admin settings before using live quotes.
2. Seed the 69-wilaya / 1541-baladiya dataset sourced from the 2026 administrative division listing; see `docs/data/algeria-wilaya-data.md`. ZR coverage is mapped independently and currently depends on provider territory availability.
3. Set DZD as the primary store currency. No automatic conversion is performed because no exchange rate or conversion policy was supplied; existing numeric catalog amounts remain unchanged and require operator review.
4. Add customer/admin address selection backed by the wilaya/baladiya dataset.
5. Add ZR Express credentials/configuration and provider integration for shipping quotes and tracking.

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
- Validate quote ownership, expiry, currency, and amount on the server before order placement; do not trust a client-submitted shipping amount.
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
4. Checkout displays a server-verified ZR Express shipping quote in DZD and refuses stale, invalid, mismatched-currency, or client-tampered values.
5. An eligible order can show the supported ZR Express tracking reference and mapped status without exposing raw secrets.
6. Provider outage, timeout, invalid response, and duplicate-submit cases have defined safe behavior and user-facing errors.
7. Unit/feature tests cover currency consistency, address validation, settings authorization/secret handling, quotes, shipment/tracking mapping, and provider failures using mocked responses.

## Implementation notes / remaining operational decisions

- No production ZR credentials are configured in this workspace; verify and sync territories from the admin tab after deployment.
- Catalog amounts are unchanged numeric values. Review active catalog prices and edit them to intended DZD amounts before taking live orders.
- Booking a shipment through the provider API is not implemented; staff must record the tracking number through the existing shipment workflow.
- ZR Express public coverage is narrower than the local 69-wilaya directory; mapped destinations can receive live quotes, others remain unavailable for ZR quotes.
