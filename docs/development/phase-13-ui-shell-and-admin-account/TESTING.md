# Verification

## Manual acceptance

- Visit representative storefront home, catalog, detail, search, and contact pages. Confirm each has one navigation/header and one footer.
- Sign in as an administrator and use account/settings menu links. Confirm both destinations remain under `/admin` and use the admin shell.
- Visit customer `/account` and `/settings/profile` as a customer and confirm existing destinations still work.
- Confirm non-admin users cannot access `/admin/account`.

## Automated checks

Run the existing route, authorization, and frontend checks appropriate to the changed files. No database migration is expected.
