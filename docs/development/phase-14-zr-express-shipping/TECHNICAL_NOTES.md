# Technical Notes

## Implementation details

- `ZRExpressClient` uses the `api.zrexpress.app/api/v1` API with the supplied JSON's `secretKey` sent as `X-Api-Key` and `tenantId` sent as `X-Tenant`. No bearer token is required. `rateOrNull()` treats a provider 404 as an unavailable candidate rate; `rate()` wraps it for direct calls.
- Quotes use `GET /delivery-pricing/rates/{toTerritoryId}` and choose the documented `home` delivery price. Candidate territories are tried in order and deduplicated: direct baladiya `zr_territory_id`, `zr_parent_territory_id`, then wilaya `zr_territory_id`. The first valid non-negative `home` price wins. Unmapped destinations fail before any provider request; a mapped destination with no valid rate reports a clear validation error.
- Every quote attempt clears the previous `zr_express.shipping_quote` first. Quote state is session-bound to user, cart, shipping method, destination baladiya, DZD currency, amount, and a five-minute expiry. Checkout activation and order placement require the quote baladiya to match the selected destination; order totals are recalculated server-side.
- Checkout resolves destination context from an owned `shipping_address_id` or a new-address `baladiya_id`, passes `zrExpressQuote` metadata to Inertia, and triggers the quote automatically after destination selection (350 ms debounce). The manual button supports retry, and errors are surfaced without retrying the same failed destination in a loop.
- Territory sync uses paginated `POST /territories/search`. It maps renamed wilaya aliases (`El M'Ghair` → `El Meghaier`, `El Meniaa` → `El Menia`), matches communes by provider parent + normalized French or Arabic name, then falls back to a unique global normalized French/Arabic match with conflict checks. Remote mappings are one-to-one; existing mappings are cleared before repopulating inside a transaction. Mapped baladiyas persist both `zr_territory_id` and `zr_parent_territory_id`.
- `database/migrations/2027_01_01_000001_add_zr_parent_territory_id_to_baladiyas_table.php` adds nullable UUID `baladiyas.zr_parent_territory_id`; it is reversible and SQLite-compatible.
- Local verification on 2027-01-01: migration applied, `ShippingMethodSeeder` seeded the standard/express methods plus `zr-express`, and live sync returned `{"matched":1541,"unavailable":0}` with 58/69 wilayas and 1541/1541 baladiyas mapped (parent territory stored for all mapped baladiyas). Spot checks resolved Adrar at 1400 DZD via parent territory and Oran at 500 DZD via direct commune.
- Tracking uses `GET /parcels/{trackingNumber}`. It is available to the order owner once a staff-recorded shipment has carrier `ZR Express` and a tracking number.
- Shipment booking is not included. Existing staff shipment recording is the source of tracking references.
- Credentials are encrypted with Laravel Crypt and never returned to the settings page. Admin activity logs only record changed setting keys.
- The ZR-provided JSON is a source for the two values; enter them in the admin tab as Secret key and Tenant ID. The application stores them encrypted. Keep the original JSON out of source control and restrict its filesystem permissions.
- Location data is stored in `database/seeders/data/algeria-wilayas-2026.json`; provenance and license are documented in `docs/data/algeria-wilaya-data.md`.

The provider contract was taken from [ZR Express API reference](https://docs.zrexpress.app/reference/). The legal administrative divisions and data attribution are linked from the location-data provenance note.

## Currency and data safety

- Defaults and active cart currency codes now use DZD. No price arithmetic or automatic FX conversion is performed. Product price integers and shipping fee integers retain their values, so operators must review active amounts before live sales.
- Existing orders, payments, refunds, and order item/shipping snapshots are not modified.

## Phase 14 checkout calculation follow-up (2027-01-01)

- Root causes of checkout quote failures: the local database had no shipping methods or territory mappings, sync missed communes through strict parent matching, many communes lacked direct provider rates while their parent wilayas had rates, and the checkout page did not request or reset quotes automatically.
- `ZRExpressShippingQuotes::activeForCheckout()` now returns quote metadata only when the session quote matches the current baladiya; `PlaceOrder` continues to reject expired or destination-mismatched quotes.
- Frontend prop `zrExpressQuote` replaces the previous boolean active flag; saved-address and new-address modes both supply destination context for automatic calculation.
- Provider rate-list characteristics observed during diagnosis: 83 entries (53 wilaya-level, 26 commune-level, 4 unknown/zero-price); direct commune rate 404s commonly fall back to the parent wilaya rate.

## Credential and provider data safety

- Provider secrets belong in encrypted server-side storage and must not be included in shared Inertia props or forms after save.
- Activity logging may record that credentials/configuration changed, but must not record secret values or raw provider payloads containing personal data.
- Provider requests have a ten-second timeout. No shipment creation operation is called, so no provider booking idempotency behavior is claimed.
# Currency follow-up (2026-12-31)

- The application default currency and initial store setting are DZD, with `DA` as the display
  symbol. Existing order/cart currency snapshots remain explicit; review existing catalog prices
  and verify checkout/shipping amounts in the target environment as part of acceptance.
