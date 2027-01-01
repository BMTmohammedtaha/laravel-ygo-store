# Phase 23 – Testing checklist

## Verification

- Focused Phase 23 feature tests: 4 tests / 23 assertions passed.
- Full PHP suite: baseline + new tests must pass (no regressions in existing auth/settings tests).
- Phase 23 PHP files pass Pint; `composer lint:check` passes.
- TypeScript passes; targeted `vp check` on new/changed pages passes.
- `npm run build` passes.
- `composer types:check` reports no new errors; Larastan level maintained.
- The PHP CLI Redis module API mismatch warning is pre-existing and non-blocking.

## Existing baseline (must still pass)
- **233 feature/unit tests**, **2,052 assertions** (historical baseline; re-verify after additions).
- **Vitest**: 3 files / 6 tests.
- **Pint** PHP formatting; `composer lint:check` passes.
- Frontend checks: historical baseline; current run outcomes recorded in Verification.

## New tests added

### OAuth settings
1. Client secrets are encrypted at rest; disabled providers do not start OAuth.
2. Non-admin/guest requests to the OAuth settings page are rejected (403/401).
3. Validation: client ID/secret required when a provider is enabled; invalid values rejected.
4. Stored client secret is masked in the UI; re-entry required to change.

### OAuth login flow (mocked HTTP only — no live provider calls)
5. `GET /login/oauth/{provider}` redirects to Google with state and nonce.
6. Disabled provider returns a graceful error (no redirect to provider).
7. Mocked callback fetches profile, creates a customer, logs in, and redirects to storefront root.
8. Repeated provider subject logs into the existing local account without duplicates.
9. Invalid state on callback is rejected.
11. Provider token/profile error returns a graceful error page (no credential leakage, no crash).
12. OAuth-created user cannot access admin routes (customer role only; 403).
13. Existing email/password login/registration still works unchanged (regression).
14. Intended-URL validation blocks customer redirect to forbidden admin paths after OAuth login.

## Suggested test structure
```
tests/Feature/OAuthLoginTest.php              (new — provider redirect, callback, linking, errors, authorization)
tests/Feature/OAuthSettingsTest.php           (new — credential save/enable/disable, validation, masking, authorization)
tests/Unit/OAuthProviderTest.php              (optional — per-provider URL/token/profile parsing, mocked HTTP)
```

## Acceptance-criteria matrix (summary)

| Feature | Test # | Pass criteria |
|---|---|---|
| OAuth settings | 1–4 | Encrypted credentials; admin-only; validation; masking |
| OAuth login flow | 5–14 | Redirect/callback/link/create/login; no duplicates; CSRF; graceful errors; regression |

Run the full suite with `composer test` after adding new tests; all existing and new tests must pass alongside the baseline.

(End of file)
