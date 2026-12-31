# Technical Notes

## Decisions

- Ownership is a product-level concern because products are the sellable units referenced by cart and order items. Use nullable `products.owner_id` referencing `users.id`; null means platform-owned and is restricted to the global platform administrator.
- Keep the current global `admin` role as the platform administrator. Add a separate owner-admin/staff role that does not receive the existing all-permissions `Gate::before` bypass. Grant only explicit owner-scoped permissions.
- Authorization must be applied in query scopes and policies/actions, not only by hiding UI controls. Include indirect product surfaces such as imports, exports, image endpoints, card/product selectors, dashboard metrics, bulk actions, and direct resource IDs.
- Product ownership controls admin access only. Storefront visibility and checkout continue to follow product publication and availability rules.
- Capture the owner identity on each order item when the order is created. This makes the admin order view and notifications stable after reassignment, owner deletion, or product changes. Platform-owned items snapshot the platform label and configured admin recipient email.
- Deliver notifications only after the order transaction commits. Persist an in-app notification per order-owner pair and queue email delivery from the committed event/job. Enforce idempotency for repeated order events.
- Group purchased items by owner. A recipient gets only items attributed to that owner; platform-owned items form a separate platform-admin notification group. Keep notification content to order reference and relevant item details, and avoid exposing unrelated customer/order data to added admins.

## Authorization matrix

| Actor | Owned products | Other admins' products | Platform-owned products | Ownership assignment |
|---|---|---|---|---|
| Platform administrator (`admin`) | View/manage | View/manage | View/manage | Assign/reassign any admin owner or null |
| Added owner-admin | View/manage own only | No access | No access | Self only; cannot transfer |
| Customer/guest | Existing public catalog behavior | Existing public catalog behavior | Existing public catalog behavior | None |

## Schema and lifecycle notes

- `products.owner_id` is nullable, indexed, and null-on-delete or restricted according to the chosen user lifecycle. The implementation must not silently transfer ownership on user deletion. The preferred behavior is to block deletion while products are assigned or require reassignment first; order-item snapshots preserve historical attribution regardless.
- Add `order_items.owner_name_snapshot`, `owner_email_snapshot`, and `owner_user_id_snapshot`. Snapshot values come from the product owner at order creation. Platform-owned items snapshot the platform label and configured admin email.
- If order creation supports multiple paths, centralize snapshot population in the shared order-item creation workflow so checkout and administrative order creation cannot diverge.
- Dashboard notification persistence should use Laravel's existing database notification mechanism if compatible with current user/dashboard infrastructure. Store a stable order-owner deduplication key or equivalent unique constraint.
- Email transport failures must not roll back a committed order. Retry delivery safely and surface failures through existing queue/logging operations.

## Open implementation checks

- Inventory all product-related admin routes and non-route service entry points before adding ownership filters; parent route protection does not enforce row ownership.
- Confirm how the current order detail page represents items and which permission controls its owner fields. Do not grant broad order access as a side effect of product ownership.
- Confirm configured primary admin email source for platform-owned purchase notifications; do not hard-code a recipient.
- If the global admin role is currently attached to several users, retain global access for all of them unless a later explicit role model separates the primary admin.

## Implementation status

Implemented:

- Added `products.owner_id` with `restrictOnDelete`, `order_items.owner_*_snapshot` attribution, a
  unique `(order_id, owner_key)` notification ledger, and Laravel database notifications.
- Seeded the system `product_owner` role with admin access, dashboard, own-product read/manage,
  own inventory, and owner notification permissions. The existing `admin` role remains global.
- Scoped product list/detail/edit/archive/restore, image operations, stock changes, bulk operations,
  lookup, import history/error downloads, and CSV export. Non-global staff creating/updating a
  product are forced to own it; ownerless products remain global-admin-only.
- Added platform-admin owner assignment to product forms and blocked deactivation, deletion, or
  removal of product-management access while a staff account still owns products.
- Scoped YGOPRODeck local listing details to the current owner and gave owner staff a dashboard
  with only owned-product metrics and purchase notifications.
- Restricted YGOPRODeck staging and shared card image/archetype editing to the global administrator;
  product-owner admins use existing card printings and cannot mutate shared card catalog records.
- On checkout, captured owner name/email/id on each order item. After commit, a queued job groups
  order items per owner, records a unique ledger row, writes a database notification, and sends
  email. Platform-owned items go to the configured admin notification address and active global
  admin dashboards. Admin order items display the purchase-time name/email.

Automated feature tests have not been added or run. Pint and frontend checks pass; Larastan still
reports 6 existing errors outside Phase 18. See `TESTING.md` for the check record.
