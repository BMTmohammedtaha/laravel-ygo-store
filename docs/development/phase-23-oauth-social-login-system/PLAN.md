# Phase 23 — OAuth Social Login System

## Goal
Add third-party "Log in with" OAuth authentication for customers via Google, Facebook, and TikTok. OAuth provider credentials (client ID / client secret) are configured per store on the store settings page (and/or an isolated OAuth settings page). Existing email/password login, registration, RBAC, and Fortify flows must remain unchanged and backward compatible.

## Reported problems / gaps
- Customers can only register/log in with email + password (Fortify) — no social login option.
- No OAuth provider registration or credential management surface exists in store settings.
- No mapping between third-party provider accounts (subject/sub IDs) and local `User` records.
- Customers who sign up via a provider then later use email/password (or vice versa) could end up with duplicate or mismatched accounts.

## Scope

### 1. OAuth provider credential settings
- Add OAuth provider credential fields (client ID, client secret, enabled flag, redirect URI hint) for Google, Facebook, and TikTok to the store settings page (general/auth tab) or an isolated `/settings/oauth` page — per owner decision recorded in `DECISIONS.md`.
- Store credentials as encrypted application settings (`store_settings` encrypted values or a dedicated encrypted settings table), never in plaintext in code or migrations.
- Provide an admin-authorized form to create/update/enable/disable each provider's credentials with validation (client ID/secret required when enabled).
- Mask/hide stored client secrets in the UI (show last-4 or masked value); reveal only on edit/re-entry.

### 2. OAuth service layer
- New `OAuthService` (or per-provider adapters behind a common `OAuthProvider` interface) that builds authorization URLs, exchanges codes for tokens, and fetches the provider user profile (email, name, provider subject ID).
- Support Google, Facebook, TikTok with provider-specific scopes and user-info endpoints.
- Use server-side HTTP calls only; the browser never calls provider token endpoints directly. Redirect URIs are registered per provider and validated against configured callbacks.
- State parameter + nonce for CSRF protection on the authorization flow; verify state on callback.
- Idempotent account linking: match an existing local `User` by provider subject ID first, then by verified email; create a new local user (with a usable password placeholder / no password) when no match exists.

### 3. Auth routes and UI
- Add "Continue with Google / Facebook / TikTok" buttons on the login and registration pages (storefront shell), styled consistently with existing auth buttons.
- Routes: `GET /login/oauth/{provider}` (redirect to provider), `GET /login/oauth/{provider}/callback` (handle callback, link/create user, log in, redirect to intended URL or storefront root).
- OAuth login respects the same intended-URL validation as Phase 20 (customers never land on forbidden admin paths; admins keep allowed admin destinations).
- OAuth-created users receive the `customer` role (no admin escalation via OAuth).
- Email verification: decide whether OAuth-verified provider emails bypass local email verification (record decision in `TECHNICAL_NOTES.md`).

### 4. Out of scope
- OAuth for admin users (customer auth only in v1).
- Provider account unlinking/disconnect in v1 (recorded as future work).
- Social sign-up with additional profile fields beyond name/email (profile completion on first login if needed).
- Treating any provider as officially endorsed; document provider terms/attribution.

## Dependencies
- Phase 02 (authentication/RBAC/Fortify), Phase 01 (settings foundation/`store_settings`), Phase 09 (store settings page), Phase 20 (intended-URL handling).

## Acceptance criteria
1. Admin can configure/enable/disable Google, Facebook, TikTok OAuth credentials (client ID/secret) on the store settings page (or isolated page); credentials are encrypted at rest.
2. "Continue with {provider}" buttons render on login/register; clicking initiates the provider authorization flow.
3. OAuth callback exchanges the code for a token, fetches the provider profile, links/creates a local `User`, logs the customer in, and redirects per intended-URL rules.
4. Re-authenticating with the same provider subject ID logs into the existing local account (no duplicates).
5. Same email via different providers is handled per the documented linking rule (link or separate account, decided in TECHNICAL_NOTES.md).
6. Disabled/misconfigured providers show a graceful error; no credential leakage in logs/UI; secrets masked.
7. Tests use mocked HTTP only; no live provider calls.
8. `composer lint:check`, `composer types:check`, `npm run types:check`, `npm run check` pass; full PHP suite green.

## Implementation status (2027-01-01)
Core implementation is in place: encrypted provider settings, callback routes, Google/Facebook/TikTok adapters, customer linking, login/register buttons, TikTok email completion, and mocked flow tests. Production build and focused tests pass. Repository-wide PHP/frontend quality checks and two unrelated full-suite expectations remain open; provider sandbox QA is pending.

(End of file)
