# Tasks

## Planning

- [x] Reproduce/inspect the cart page missing checkout action and identify the existing blocking-issues state.
- [x] Trace customer post-login redirects and confirm the intended-URL path that produces an admin 403.
- [x] Inventory customer-facing starter UI leaks (settings/teams/profile/security links and pages).
- [x] Confirm the broken `account/addresses/edit` component reference.
- [x] Document Phase 20 plan, acceptance criteria, technical notes, and testing approach.

## Implementation

- [ ] Add the cart summary `Proceed to checkout` CTA with empty/blocking/guest handling and accessible states.
- [ ] Centralize customer/admin post-authentication intended-URL validation and apply it to all Fortify response classes.
- [ ] Ensure intended URLs for allowed customer pages (including `/checkout`) survive login and stale/forbidden intended URLs are discarded.
- [ ] Verify and fix unverified-email and inactive-account redirect behavior on customer routes; add/adjust middleware or response handling as needed.
- [ ] Audit `/account` controllers/routes and add the missing `account/addresses/edit` page and address edit flow.
- [x] Add the account security route/page (`/account/security`) using account layout and existing security components/props.
- [x] Update customer links in account navigation, account profile, storefront layout, and user menu to account routes; keep admin links unchanged.
- [x] Redirect legacy customer starter settings GET pages to account equivalents without breaking required write endpoints/compatibility.
- [ ] Verify no customer-facing storefront/account page links to starter dashboard/Teams/settings layouts; preserve Teams functionality per O-02.
- [ ] Normalize account page wrappers/nav active states where needed for consistency inside the account layout.
- [ ] Update/add tests for cart CTA, redirect safety, access/verification, address edit, account security, and link/layout targets.
- [ ] Update roadmap/progress and relevant docs; run required checks and record results in `TESTING.md`.

## Verification

- [ ] Run focused Phase 20 tests and the full PHP test suite.
- [ ] Run `composer lint:check`, `composer types:check`, `npm run types:check`, `npm run check`, and the production build as required by the repository workflow.
- [ ] Complete the manual acceptance checklist in `TESTING.md` (desktop and mobile).
