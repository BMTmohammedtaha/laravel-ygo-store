# Technical Notes

## Implementation details

- `ZRExpressClient` uses the `api.zrexpress.app/api/v1` API with the supplied JSON's `secretKey` sent as `X-Api-Key` and `tenantId` sent as `X-Tenant`. No bearer token is required.
- Quotes use `GET /delivery-pricing/rates/{toTerritoryId}` and choose the documented `home` delivery price. Quote state is session-bound to user, cart, method, destination, DZD currency, and a five-minute expiry; order totals are recalculated server-side.
- Territory sync uses `POST /territories/search`, matches provider communes by normalized name and provider parent wilaya, and leaves unsupported destinations unmapped.
- Tracking uses `GET /parcels/{trackingNumber}`. It is available to the order owner once a staff-recorded shipment has carrier `ZR Express` and a tracking number.
- Shipment booking is not included. Existing staff shipment recording is the source of tracking references.
- Credentials are encrypted with Laravel Crypt and never returned to the settings page. Admin activity logs only record changed setting keys.
- The ZR-provided JSON is a source for the two values; enter them in the admin tab as Secret key and Tenant ID. The application stores them encrypted. Keep the original JSON out of source control and restrict its filesystem permissions.
- Location data is stored in `database/seeders/data/algeria-wilayas-2026.json`; provenance and license are documented in `docs/data/algeria-wilaya-data.md`.

The provider contract was taken from [ZR Express API reference](https://docs.zrexpress.app/reference/). The legal administrative divisions and data attribution are linked from the location-data provenance note.

## Currency and data safety

- Defaults and active cart currency codes now use DZD. No price arithmetic or automatic FX conversion is performed. Product price integers and shipping fee integers retain their values, so operators must review active amounts before live sales.
- Existing orders, payments, refunds, and order item/shipping snapshots are not modified.

## Credential and provider data safety

- Provider secrets belong in encrypted server-side storage and must not be included in shared Inertia props or forms after save.
- Activity logging may record that credentials/configuration changed, but must not record secret values or raw provider payloads containing personal data.
- Provider requests have a ten-second timeout. No shipment creation operation is called, so no provider booking idempotency behavior is claimed.
# Currency follow-up (2026-12-31)

- The application default currency and initial store setting are DZD, with `DA` as the display
  symbol. Existing order/cart currency snapshots remain explicit; review existing catalog prices
  and verify checkout/shipping amounts in the target environment as part of acceptance.
