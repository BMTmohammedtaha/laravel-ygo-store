# Phase 22 – Task list

## Planning
- [x] Inspect current Phase 21 docs as template; review roadmap, progress, database, and ADR formats.
- [x] Verify `CardSet` model/schema (`image_path`, `image_thumb_path`, `release_date`, `total_cards`), existing admin card-sets page, and `ImageProcessor` path.
- [x] Confirm YGOPRODeck set-catalog endpoint behavior and image host constraints from provider docs.
- [x] Confirm the working tree is clean and no Phase 22 documentation exists yet.
- [x] Document Phase 22 plan, acceptance criteria, technical notes, and testing approach.

## Implementation

### 1. Official sets sync command
- [x] Add Artisan command `sets:sync-yugioh-official` (signature/description per PLAN).
- [x] Use the existing server-side YGOPRODeck v7 client with validation, timeouts, response size limit, retry handling, and response caching.
- [x] Create or match `CardSet` rows by code/name, filling missing metadata while preserving curated values.
- [x] Download, validate, re-encode, and store set artwork locally via `ImageProcessor`; record both image paths.
- [x] Make the command re-runnable and report malformed entries, provider failures, and image failures.
- [x] Register and monthly schedule the command in `routes/console.php`.

### 2. Admin sync button
- [x] Add an authorized admin endpoint that runs the sync and returns synced count and errors.
- [x] Add a sync button on `/admin/card-sets` with loading state and result feedback.
- [x] Enforce `cards.manage` authorization server-side; the page is within the same protected route group.
- [x] Wire the button to the endpoint with a CSRF-protected POST request.

### 3. Docs & verification
- [x] Update Phase 22 docs and `PROGRESS.md`; no schema change was needed.
- [x] Add feature tests with mocked HTTP responses only (no live provider calls).
- [x] Run PHP/frontend quality checks; repository-wide failures are recorded in `TESTING.md`.

## Verification
- [x] Run focused Phase 22 tests.
- [x] Run the full PHP test suite; two unrelated existing expectation failures remain (see `TESTING.md`).
- [x] Run production build.
- [ ] Complete the manual acceptance checklist in `TESTING.md`.
