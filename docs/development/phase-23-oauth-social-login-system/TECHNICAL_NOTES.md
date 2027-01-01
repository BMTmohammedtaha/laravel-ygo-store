# Phase 23 – Technical Notes

## Investigation findings (existing behavior)

### Authentication / RBAC
- `app/Models/User.php` uses Fortify authentication (email + password) with email verification; roles/permissions are custom RBAC tables (`roles`, `permissions`, pivots) — no Spatie package (O-03).
- `can:admin.access` guards admin routes; customers receive 403/redirect on admin routes.
- Login lands customers on storefront `/`; admins land on `/admin`; intended URL honored (O-05).
- Phase 20 added shared intended-URL validation across custom Fortify responses so customers never land on forbidden paths.

### Settings
- `store_settings` table/model + cached settings service (Phase 01) with per-group settings; Phase 09 added the store settings page (general, currency, tax, checkout, notifications, payment methods/instructions).
- Encrypted settings pattern exists (Phase 14 used encrypted ZR credentials); reused for OAuth client secrets.

### Auth pages
- Login/registration pages live under storefront shell with Fortify redirects; branded auth shell (Phase 02).
- Existing auth tests must remain green unless explicitly changed.

## Design decisions (Phase 23)

### Provider set
- Google, Facebook, TikTok only (customer auth in v1; admin OAuth out of scope).
- Provider-specific scopes: Google (`openid email profile`), Facebook (`email public_profile`), TikTok (`user.info.basic email`).

### Credential storage
- OAuth client ID/secret per provider stored as encrypted `store_settings` values (group `oauth`, keys `google_client_id`, `google_client_secret`, etc.) following the Phase 14 encrypted-credentials pattern.
- Secrets masked in UI (last-4 / placeholder); full secret only accepted on edit/re-entry.
- Redirect URI per provider derived from app URL + callback route; validated against configured callback on each request.

### Account linking / user creation
- Linking order: (1) existing `User` with matching `provider_subject_id` (provider + subject), (2) existing verified `User` with matching email, (3) create new local `User` with provider email/name and no usable password (random unusable password).
- Same verified email via different providers links to the existing local account, per the plan's linking order. The `users.email` unique constraint makes separate local accounts with the same email impossible; provider subject match takes precedence.
- OAuth-created users receive the `customer` role only; no admin escalation.
- Password-less OAuth users can later set a password through `/account/security` (Phase 20/08) if desired.

### Email verification
- Google and Facebook responses with a verified email are treated as locally verified. TikTok Login Kit does not return an email, so the customer enters an email and completes local email verification before account use. TikTok's available profile scopes return profile identity only; no email scope is assumed.

### Security
- State parameter + nonce are included on authorization requests; state is verified against short-lived session data on callback. Google's ID token nonce, audience, issuer, expiry, and verified-email claims are checked from the server-side code exchange. Facebook and TikTok do not return an OIDC ID token in this implementation, so their CSRF protection is the validated OAuth state. Provider callback URI is derived server-side from the named callback route.
- Token exchange and user-profile fetch are server-side HTTP only; browser never calls provider token endpoints.
- Disabled/misconfigured providers return a graceful error (no stack/credential leakage).
- No credentials written to logs; HTTP client error responses sanitized before logging.

## Integration points (files to touch)

- `app/Services/OAuthService.php` (new — orchestrates providers)
- `app/Services/OAuth/GoogleOAuthProvider.php` (new)
- `app/Services/OAuth/FacebookOAuthProvider.php` (new)
- `app/Services/OAuth/TikTokOAuthProvider.php` (new)
- `app/Services/OAuth/OAuthProvider.php` interface (new)
- `app/Http/Controllers/Auth/OAuthLoginController.php` (new — redirect + callback)
- `routes/web.php` (or dedicated auth route file) — `/login/oauth/{provider}` and `/login/oauth/{provider}/callback`
- `resources/js/pages/auth/login.tsx` and `register.tsx` (add provider buttons)
- Store settings page (`resources/js/pages/settings/*` or isolated `/settings/oauth`) — credential form
- `app/Models/User.php` — optional `provider_subject_id`/`provider` fields if a dedicated linking table is not used; otherwise a new `oauth_accounts` table (user_id, provider, provider_subject_id, ...)
- Migration: `oauth_accounts` table (additive) or `users.provider`/`provider_id` columns
- Tests: `tests/Feature/OAuthLoginTest.php`, `tests/Feature/OAuthSettingsTest.php`, `tests/Unit/OAuthProviderTest.php` (mocked HTTP)

## Schema changes (new migrations)

Additive `oauth_accounts` table recommended (preferred over cluttering `users`):
- `id`, `user_id` (FK → users, cascade), `provider` (enum/string: google|facebook|tiktok), `provider_subject_id` (string), `email` (string), `access_token` (encrypted, nullable), `refresh_token` (encrypted, nullable), `token_expires_at` (nullable), `created_at`, `updated_at`.
- Unique index on (`provider`, `provider_subject_id`); index on `user_id`.
- No change to existing `users` columns required unless owner prefers denormalized `provider`/`provider_id` on `users`.

## Open checks / assumptions
- Provider user-info endpoints and scopes are provider-specific; live sandbox verification remains manual (tests are mocked).
- Provider tokens are exchanged server-side and not retained after profile fetch.
- Store owners must register the displayed callback URI in each provider developer console and comply with that provider's current Login Kit / Login product review and terms before enabling a production app.
- TikTok-created accounts cannot link automatically to an existing email account because TikTok supplies no email and linking an unverified typed email would permit account takeover. That email must be unique and verified locally.
- Account unlinking and authenticated linking of a TikTok identity to an existing account remain future work.
- Whether to unlink/disconnect providers is deferred to a later phase.
- `composer lint:check`, `composer types:check`, `npm run types:check`, `npm run check` must pass; `composer ci:check` from Phase 01 onward.

(End of file)
