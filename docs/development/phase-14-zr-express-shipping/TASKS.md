# Tasks

## Implementation

- [x] Set DZD as store default and update active cart currency codes without changing numeric prices or historical order snapshots.
- [x] Add the 69-wilaya / 1541-baladiya reference data, database tables, seed data, and address selectors.
- [x] Add encrypted ZR Express API credentials, protected admin settings, credential verification, and territory synchronization.
- [x] Add destination-aware server-side DZD quotes and enforce quote expiry/context at order placement.
- [x] Add customer live tracking for shipments whose carrier is ZR Express and tracking number was recorded by staff.
- [x] Document provider scope, source, money handling, and operational setup.
- [ ] Deploy migrations and seed the location data in the target environment.
- [ ] Configure credentials, verify the account, and sync provider territories in the target environment.
- [ ] Review/update active catalog amounts to intended DZD prices before live orders.
- [ ] Add provider shipment booking and idempotency if it is required for operations.
- [ ] Run Phase 14 acceptance checks and provider sandbox smoke checks when credentials are available.
