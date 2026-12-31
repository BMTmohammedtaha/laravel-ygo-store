# Phase 18 — Admin Product Ownership and Owner Notifications

## Goal

Let the platform administrator assign products to admin users, let each added admin manage only their own products, and notify the responsible owner when a product is purchased. Admin order items must identify the owner by name and email.

## Ownership and access rules

- Add a nullable `products.owner_id` reference to the admin user who owns the product.
- A product with an owner is visible and manageable by that owner and the platform administrator. Other added admins cannot read, edit, delete, publish, or mutate its inventory.
- A product with `owner_id = null` is platform-owned. Only the platform administrator can view or manage it; added admins must not see it in lists, search, exports, selectors, or direct URLs.
- The platform administrator can assign/reassign owners and manage all products. Added admins can assign only themselves as owner and cannot transfer ownership.
- Preserve normal storefront visibility and purchasing behavior; ownership is an internal management boundary.

## Roles and permissions

- Add a seeded staff role for product-owning admins, using the existing custom RBAC tables.
- Add granular permissions for viewing and managing owned products and for viewing owner purchase notifications/order-item ownership data.
- Keep the existing platform `admin` role as the global administrator with all permissions. Do not grant the global bypass to the new staff role.
- Apply authorization server-side to every product read and write surface, including nested detail/image routes, bulk actions, import/export, search/autocomplete, and dashboard counts.

## Purchase notifications and order ownership

- On a committed purchase/order, identify owners from the purchased products and notify each affected owner by email and through a persistent in-app dashboard notification.
- Group items per owner so an owner receives one notification per order, with only their owned items. Platform-owned (`owner_id = null`) items notify the platform administrator through the configured primary admin recipient.
- Do not send purchase notifications before the order transaction commits. Retries must not create duplicate notifications or emails for the same order-owner pair.
- Show owner name and email for each item in the admin order detail view. Platform-owned items snapshot and show a clear platform-admin label and the configured primary admin email.
- Preserve historical attribution when product ownership or a user account changes. Store an owner name/email snapshot on the order item at purchase time (or implement an equivalent immutable attribution record); do not rely only on the product's current owner relation.

## Scope

- Add nullable product owner relationship and historical owner attribution for order items.
- Add owner assignment controls to product create/edit flows for the platform administrator.
- Scope all admin product queries and actions by effective permissions and owner.
- Add owner-scoped dashboard summaries and purchase notifications.
- Display owner identity on each admin order item.
- Add migration, policies/authorization, notification delivery, tests, and updates to database/architecture/decision docs.

## Acceptance criteria

1. The platform administrator can create and reassign products to admin users; owner assignment is validated and persisted.
2. An added product-owning admin sees and manages only products they own across every admin surface and cannot access another admin's or a platform-owned product by changing a URL or request payload.
3. A product with no owner is available only to the platform administrator, including direct reads, lists, exports, bulk operations, and product selection tools.
4. Public catalog behavior is not accidentally restricted by admin ownership rules.
5. A committed order with products owned by multiple admins creates one dashboard notification and one email per affected owner, with only that owner's purchased items. Platform-owned items notify the platform administrator.
6. Failed/uncommitted orders send no owner notification; retries do not duplicate notifications or emails for the same order-owner pair.
7. Admin order items display the owner name and email captured when the order was placed, including a defined platform-owned display for null owner.
8. Roles and permissions are seeded idempotently; the global admin retains all access, and the staff role receives only the new owner-scoped capabilities.
9. Feature tests cover role/permission behavior, ownership isolation, null-owner isolation, assignment/reassignment, notification grouping/timing/idempotency, and historical owner display. Relevant automated checks pass.

## Out of scope

- Multi-vendor checkout, seller payouts, commissions, or separate storefronts.
- Giving added admins access to customer addresses or complete order data beyond what the owner notification and authorized order-item screen require.
- Customer-facing display of product owners.
- Automatic reassignment of products when an owner account is disabled or deleted; deletion behavior must be explicit and preserve historical order attribution.
