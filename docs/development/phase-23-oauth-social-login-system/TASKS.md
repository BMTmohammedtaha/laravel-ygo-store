# Phase 23 – Task list

## Planning
- [ ] Review Phase 02 (auth/RBAC/Fortify), Phase 01 (settings/`store_settings`), Phase 09 (store settings page), Phase 20 (intended-URL handling) as templates.
- [ ] Confirm `store_settings` encrypted-values pattern and settings service usage for storing OAuth client ID/secret per provider.
- [ ] Confirm login/register page components and auth route structure for adding provider buttons and callback routes.
- [ ] Decide provider email-verification bypass rule and account-linking rule; record in `TECHNICAL_NOTES.md`/`DECISIONS.md`.
- [ ] Confirm the working tree is clean and no Phase 23 documentation exists yet.
- [ ] Document Phase 23 plan, acceptance criteria, technical notes, and testing approach.

## Implementation

### 1. OAuth provider credential settings
- [x] Add OAuth credential fields (client ID, client secret, enabled flag) for Google, Facebook, TikTok to isolated `/admin/settings/oauth` page.
- [x] Store credentials encrypted at rest (encrypted settings values); never plaintext in code/migrations.
- [x] Add admin-authorized create/update/enable/disable form with validation (client ID/secret required when enabled).
- [x] Mask stored client secrets in UI; reveal only on edit/re-entry.

### 2. OAuth service layer
- [x] Add `OAuthProvider` interface + per-provider adapters (Google, Facebook, TikTok) for authorization URL, token exchange, and user-profile fetch.
- [x] Add state and nonce to authorization requests and verify state on callback; callbacks use the server-generated registered callback URL.
- [x] Implement idempotent account linking: match by provider subject ID, then by verified email; create local user with no usable password when no match.
- [x] Assign `customer` role to OAuth-created users; staff accounts cannot authenticate through customer OAuth.
- [ ] Server-side HTTP only for token/profile endpoints; provider terms/attribution documented.

### 3. Auth routes and UI
- [x] Add `GET /login/oauth/{provider}` and `GET /login/oauth/{provider}/callback` routes with throttling.
- [x] Add "Continue with Google/Facebook/TikTok" buttons on login and registration pages styled consistently with existing auth buttons.
- [x] Honor intended-URL validation on OAuth login (no customer landing on forbidden admin paths).
- [x] Graceful error UI for disabled/misconfigured providers; no credential leakage.

### 4. Docs & verification
- [x] Update Phase 23 docs and `PROGRESS.md`; record schema/settings changes.
- [x] Add feature tests with mocked HTTP only (no live provider calls).
- [ ] Run PHP/frontend quality checks; repository-wide failures recorded in `TESTING.md`.

## Verification
- [x] Run focused Phase 23 tests.
- [ ] Run the full PHP test suite.
- [ ] Run production build.
- [ ] Complete the manual acceptance checklist in `TESTING.md`.

(End of file)
