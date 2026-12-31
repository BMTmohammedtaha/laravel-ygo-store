# Tasks

## Planning

- [x] Record requested YGOPRODeck lookup flow and create-form placement.
- [x] Verify API lookup modes and image/set response behavior against the provider guide.
- [x] Define provider data vs. merchant-owned listing fields and third-party source limitations.

## Implementation

- [x] Inspect current card, printing, set, archetype, image, and single-product create flows before selecting identity/matching rules.
- [x] Decide whether to add a provider card ID column and document migration/index behavior if needed.
- [x] Implement a server-side YGOPRODeck v7 client with response validation, caching, rate-limit-aware errors, and explicit timeouts.
- [x] Add authorized name, set/printing-code, and card-ID lookup endpoints with bounded results.
- [x] Normalize known set-code inputs for API search by inserting/replacing the language segment with `EN`, while retaining the requested local code/language for printing creation.
- [x] Map `cardsetsinfo.php` and `cardsets.php` fields into `CardSet` and `CardPrinting` according to the plan, including base set code, full printing code, zero-padded card number, rarity, language, and explicit edition handling.
- [x] Add the lookup section and selectable result list to `/admin/products/create`.
- [x] Detect an existing local `Card` for selected API results and show a non-blocking alert with existing printing/listing variants.
- [x] Keep result selection staged/read-only, then re-verify the selected provider result on final product submission.
- [x] Create the local `Card` model from verified API data when missing; safely create/reuse its set, printing, rarity, language, and archetype records within the single-card product creation workflow.
- [x] Download, validate, process, and store selected card artwork locally during staging for final creation.
- [x] Populate imported card and printing fields and link the new product to the created/reused printing while preserving store-owned listing inputs.
- [x] Preserve valid variant listing behavior: allow another condition for the same printing and another language/edition printing for the same card; reject only an exact printing-plus-condition duplicate.
- [ ] Add mocked HTTP and feature tests for lookup, set-code language normalization and preservation, mapping, `Card` creation/reuse, existing-card alert, allowed condition/language/edition variants, exact duplicate rejection, reference deduplication, authorization, image handling, and failure/rollback cases.
- [x] Record schema/mapping changes and provider attribution requirements.
- [ ] Run phase checks and complete `TESTING.md` results after implementation.
- [ ] Update `PROGRESS.md` and provide the phase completion report.
