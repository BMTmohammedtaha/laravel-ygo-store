# Tasks

## Planning

- [x] Define product owner and platform-owned (`owner_id = null`) access semantics.
- [x] Define the platform administrator and added product-owner admin role boundary.
- [x] Define owner notifications and immutable order-item owner attribution.

## Implementation

- [x] Add nullable product owner FK and immutable owner name/email attribution to order items.
- [x] Add seeded owner-admin role and granular permissions; preserve global admin access.
- [x] Scope admin product reads, writes, lists, filters, exports, lookup, image operations, imports, and bulk actions.
- [x] Add owner assignment controls for platform administrator and self-ownership behavior for added admins.
- [x] Add persistent dashboard notifications and email notifications after successful order commit, grouped and deduplicated per owner/order.
- [x] Show owner name/email on each item in admin order detail, with clear platform-owned attribution.
- [ ] Add focused tests for authorization, ownership, attribution, notification timing, grouping, and retry behavior.
- [ ] Update architecture, database design, decisions, and progress documentation.
- [ ] Run focused tests and relevant repository checks; record results in `TESTING.md`.
