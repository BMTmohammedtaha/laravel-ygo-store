# Phase 23 – Testing checklist

## Verification

- Focused Phase 23 feature tests: 8 tests / 61 assertions passed.
- Full PHP suite (latest repository run): 266 tests / 2,333 assertions; 262 passed and 4 existing failures remain. Two role-permission tests expect 24 entries but the existing `orders.create` permission makes 25; `ErrorPageTest` expects `Page Not Found` but receives `Page not found`; `StoreSettingServiceTest` expects `0 DA` but receives `DZD 0`.
- Phase 23 PHP files pass targeted Pint. Repository-wide `composer lint:check` cannot complete because Pint parallel mode cannot bind a local TCP port in this environment; sequential Pint finds existing formatting issues outside Phase 23.
- TypeScript passes; targeted `vp check --fix`/lint passed on changed frontend pages. Repository-wide `npm run check` reports existing formatting issues in unrelated pages/layouts.
- `npm run build` passes.
- `composer types:check` reports 22 existing errors in other application files; no Phase 23 errors remain.
- The PHP CLI Redis module API mismatch warning is pre-existing and non-blocking.

## Existing baseline (must still pass)
- Historical baseline: **233 feature/unit tests**, **2,052 assertions**. Current full run: **266 tests**, **2,333 assertions**, with the four failures listed above.
- **Vitest**: 3 files / 6 tests.
- **Pint** PHP formatting; `composer lint:check` passes.
- Frontend checks: historical baseline; current run outcomes recorded in Verification.

## New tests added

### OAuth settings
1. Client secrets are encrypted at rest; disabled providers do not start OAuth.
2. Admin can view masked credentials and update provider values.

### OAuth login flow (mocked HTTP only — no live provider calls)
3. `GET /login/oauth/{provider}` redirects with provider credentials, state, and nonce; TikTok uses `client_key`.
4. Google nonce mismatch is rejected; disabled provider returns a graceful error.
5. Mocked callback fetches profile, creates a customer, logs in, and redirects to storefront root.
6. Repeated provider subject logs into the existing local account without duplicates.
7. Invalid state on callback is rejected.
8. TikTok email completion creates an unverified customer account and sends local email verification.
9. Existing email/password login/registration still works unchanged (regression suite).

## Suggested test structure
```
tests/Feature/OAuthLoginTest.php              (new — provider redirect, callback, linking, errors, authorization)
tests/Feature/OAuthSettingsTest.php           (new — credential save/enable/disable, validation, masking, authorization)
tests/Unit/OAuthProviderTest.php              (optional — per-provider URL/token/profile parsing, mocked HTTP)
```

## Acceptance-criteria matrix (summary)

| Feature | Test # | Pass criteria |
|---|---|---|
| OAuth settings | 1–2 | Encrypted credentials; masked values; admin settings page and save |
| OAuth login flow | 3–9 | Redirect/callback/link/create/login; no duplicates; state; TikTok verification; auth regression |

Provider sandbox QA remains outstanding; feature tests use mocked HTTP and make no live provider calls.

(End of file)
