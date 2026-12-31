# Phase 13 — UI Shell and Admin Account Separation

## Goal

Remove duplicate public storefront chrome and keep administrator account/settings navigation inside the admin area.

## Scope

- Ensure public storefront pages render a single navigation and footer by using the storefront page shell once.
- Add an authenticated admin account destination at `/admin/account`, rendered with the admin layout.
- Keep store configuration at `/admin/settings` and route admin menu links there instead of customer settings.
- Preserve customer `/account` and `/settings/*` behavior.

## Acceptance criteria

- Public storefront pages show one header/navigation and one footer.
- Admin account and store settings links stay under `/admin/*` and render in the admin layout.
- Admin-only middleware protects `/admin/account` and existing admin settings permissions remain effective.
- Customer account/settings routes remain unchanged.
