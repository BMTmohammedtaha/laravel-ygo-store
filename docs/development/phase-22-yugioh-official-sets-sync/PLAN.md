# Phase 22 — Yu-Gi-Oh Official Sets Sync

## Goal
Add an Artisan command and an admin-panel button that fetch/sync all official Yu-Gi-Oh card sets into the local `CardSet` catalog with their original images, so administrators can populate set identities without manual transcription.

## Reported problems / gaps
- The `card_sets` table is populated only by manual entry or per-card YGOPRODeck lookups (Phase 16); there is no path to bulk-import official set metadata and artwork.
- Admins must create each set one at a time in `/admin/card-sets`, which is impractical for the full official catalog.
- No command exists to refresh set data or artwork from a provider source.

## Scope

### 1. Official sets sync command
- New command `php artisan sets:sync-yugioh-official` that fetches the official Yu-Gi-Oh set catalog from a documented provider endpoint (server-side only; the browser never calls the provider directly).
- For each set: create or update the local `CardSet` row (`name`, `slug`, `code`, `release_date`, `total_cards`, `description` where available), preserving existing curated data and not overwriting non-empty fields silently.
- Download each set's original image from an allowed provider host, validate/re-encode it through the existing `ImageProcessor`, and store it locally (`image_path`, `image_thumb_path`); do not hotlink provider images.
- Idempotent and safe to re-run; skipped on network/provider errors with clear logging; no partial catalog writes for a failed set.
- Respect documented rate limits with timeouts, retries, and bounded concurrency; cache provider responses to avoid redundant fetches.
- Register the command in `routes/console.php` and optionally schedule it.

### 2. Admin sync button
- Add an authorized admin action on `/admin/card-sets` (or a dedicated admin surface) that triggers the sync command through a protected endpoint/job, with loading state, success/error feedback, and a count of synced sets.
- Admin authorization (`can:admin.access` / product-catalog management) enforced server-side; button hidden for non-admins.
- The button triggers a real sync; no fake/simulated backend behavior.

### 3. Out of scope
- Bulk import of all cards/printings (only set-level metadata + artwork).
- Treating provider data as authoritative Konami data; staff review remains required.
- Automatic product/price creation from set data.
- Treating YGOPRODeck as an official Konami API or claiming endorsement.

## Dependencies
- Phase 03 (catalog/card/set schema), Phase 04 (admin catalog management), Phase 16 (YGOPRODeck client patterns, image handling, attribution).

## Acceptance criteria
1. Running `sets:sync-yugioh-official` creates/updates `CardSet` rows with name, code, release date, and card count from mocked provider data.
2. Each synced set has a locally stored, processed image (`image_path`/`image_thumb_path`); no hotlinked provider URLs.
3. Re-running the command is idempotent: existing sets are updated, not duplicated; empty/unchanged fields are not wiped.
4. Admin sync button triggers the command via an authorized endpoint and shows synced count / errors.
5. Provider failures, malformed payloads, rate limits, and image failures are handled without partial records or crashes.
6. Tests use mocked HTTP only; no live provider calls.
7. `composer lint:check`, `composer types:check`, `npm run types:check`, `npm run check` pass.

## Implementation status (2027-01-01)
Implemented — command, admin sync action, local image processing, and mocked HTTP feature coverage are in place. Automated verification status is recorded in `TESTING.md`.
