# Verification

## Manual acceptance

- Create a product as the platform administrator, assign it to an added admin, and confirm the owner can manage it while another added admin cannot discover or access it.
- Confirm ownerless products remain visible/manageable to the platform administrator and are absent from added-admin listings, searches, selectors, exports, dashboard metrics, and direct URLs.
- Verify product image/detail routes, bulk actions, and imports cannot bypass ownership checks.
- Place an order containing products from two owners and a platform-owned product. Confirm each recipient gets one dashboard notification and email containing only their items.
- Force order creation failure and confirm no notifications are delivered. Retry committed order processing and confirm no duplicate owner/order notifications.
- Reassign or remove a product owner after purchase and confirm the admin order item still shows the original owner name/email snapshot.
- Confirm public storefront listing and checkout behavior remain unchanged by owner assignment.

## Automated checks

- Test role and permission seeding, global-admin bypass, and owner-admin least privilege.
- Test ownership isolation on every product read/write surface, including direct IDs, search, exports, bulk actions, nested resources, and dashboard aggregates.
- Test assignment validation, self-ownership limits, and ownership transfer restrictions.
- Test null owner visibility is global-admin-only in admin surfaces.
- Test order-item owner snapshot creation and historical display.
- Fake mail and notification delivery; test commit timing, per-owner grouping, platform-owned routing, no sends on rollback, and idempotent retries.
- Run focused tests and relevant PHP/frontend checks after implementation.

## Results

Implementation is in place. Automated tests were not added or run. `composer lint:check`,
`npm run check`, and `npm run types:check` pass. `composer types:check` still reports 6 existing
errors in unrelated product, address, and shipping files. The full automated phase acceptance
remains outstanding.
