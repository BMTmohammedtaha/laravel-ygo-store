# Phase 23 – Task list

## Planning
- [x] Review Phase 02 (auth/RBAC/Fortify), Phase 01 (settings/`store_settings`), Phase 09 (store settings page), Phase 20 (intended-URL handling) as templates.
- [x] Confirm `store_settings` encrypted-values pattern and settings service usage for storing OAuth client ID/secret per provider.
- [x] Confirm login/register page components and auth route structure for adding provider buttons and callback routes.
- [x] Decide provider email-verification bypass rule and account-linking rule; record in `TECHNICAL_NOTES.md`.
- [x] Confirmed initial working tree already contained owner-provided Phase 23 and Phase 24 docs; preserved those changes.
- [x] Document Phase 23 plan, acceptance criteria, technical notes, and testing approach.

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
- [x] Server-side HTTP only for token/profile endpoints; provider registration and terms requirements documented.

### 3. Auth routes and UI
- [x] Add `GET /login/oauth/{provider}` and `GET /login/oauth/{provider}/callback` routes with throttling.
- [x] Add "Continue with Google/Facebook/TikTok" buttons on login and registration pages styled consistently with existing auth buttons.
- [x] Honor intended-URL validation on OAuth login (no customer landing on forbidden admin paths).
- [x] Graceful error UI for disabled/misconfigured providers; no credential leakage.

### 4. Docs & verification
- [x] Update Phase 23 docs and `PROGRESS.md`; record schema/settings changes.
- [x] Add feature tests with mocked HTTP only (no live provider calls).
- [x] Run PHP/frontend quality checks; repository-wide failures recorded in `TESTING.md`.

## Verification
- [x] Run focused Phase 23 tests.
- [x] Run the full PHP test suite (two unrelated existing expectation failures; totals are in `TESTING.md`).
- [x] Run production build.
- [ ] Complete the manual acceptance checklist in `TESTING.md`.

(End of file)
