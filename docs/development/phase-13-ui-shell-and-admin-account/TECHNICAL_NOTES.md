# Technical Notes

- Storefront pages under `storefront/*` currently opt into `StorefrontLayout` directly while the global Inertia resolver also wraps them in the React starter `StoreLayout`. Resolve this by disabling the automatic wrapper for those pages; keep automatic shells for cart, checkout, orders, and account pages.
- The shared `UserMenuContent` points to customer `/account` and `/settings/profile`. Admin layout needs a separate menu component that points to `/admin/account` and `/admin/settings`.
- Store settings already have an admin route, permission checks, controller, and page. This phase adds an admin-specific personal account landing page without changing customer account behavior.
