# Phase 22 – Testing checklist

## Verification

- Focused Phase 22 feature tests: 4 tests / 15 assertions passed.
- Full PHP suite: 244 tests, 242 passed and 2 failed in existing `ErrorPageTest` (title casing) and `StoreSettingServiceTest` (DZD format) expectations.
- Phase 22 PHP files pass Pint; repository-wide `composer lint:check` still flags unrelated files.
- TypeScript passes. The Phase 22 page passes targeted `vp check`; repository-wide `npm run check` flags formatting in the unrelated `resources/js/layouts/storefront-layout.tsx`.
- `npm run build` passes; the existing optional fontaine and large bundle warnings remain.
- `composer types:check` reports 21 errors across existing application files. The Phase 22-specific return type issue found on the first run was corrected.
- The PHP CLI emits an existing Redis module API mismatch startup warning; it does not prevent test execution.

## Existing baseline (must still pass)
- **233 feature/unit tests**, **2,052 assertions** (historical baseline; re-verify after additions).
- **Vitest**: 3 files / 6 tests.
- **Pint** PHP formatting; `composer lint:check` passes.
- Historical Larastan count above predates later branch changes; current output is recorded in Verification.
- Frontend checks: historical baseline; current run outcomes are recorded in Verification.

## New tests to add (suggested)

### Sync command
1. Command creates `CardSet` rows from mocked provider catalog data (name, code, release_date, total_cards, description).
2. Command downloads and stores a processed image locally (`image_path`/`image_thumb_path` set; no hotlinked provider URL).
3. Re-running the command is idempotent: existing sets are updated, not duplicated; curated non-empty fields are not wiped.
4. Provider network error → command logs/skips, no crash, no partial writes for the failed set.
5. Malformed provider payload → handled gracefully; valid sets still synced.
6. Rate-limit/timeout response → handled with clear error; not treated as success.
7. Disallowed/untrusted image host → image skipped or rejected; set row still created without image.
8. Existing `CardSet` with curated data preserved on re-sync (not overwritten silently).

### Admin sync button
9. Button is present for admins and hidden for non-admins (authorization enforced).
10. Clicking sync triggers the protected endpoint/job and returns synced count + errors.
11. Loading state shown during sync; success/error feedback rendered after.
12. Unauthenticated/non-admin requests to the sync endpoint are rejected (403/401).

## Suggested test structure
```
tests/Feature/SyncYugiohOfficialSetsCommandTest.php   (new — command behavior, mocked HTTP)
tests/Feature/AdminSetSyncTest.php                     (new — admin button/endpoint authorization)
tests/Unit/SetCatalogClientTest.php                   (optional — client parsing/validation)
```

## Acceptance-criteria matrix (summary)

| Feature | Test # | Pass criteria |
|---|---|---|
| Sync command | 1–8 | Creates/updates sets; local image stored; idempotent; failures handled per-set |
| Admin sync button | 9–12 | Authorized; feedback shown; non-admins blocked |

Run the full suite with `composer test` after adding new tests; all existing and new tests must pass alongside the baseline.
