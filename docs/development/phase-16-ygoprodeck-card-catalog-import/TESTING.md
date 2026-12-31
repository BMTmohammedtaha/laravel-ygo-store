# Verification

## Manual acceptance

- On `/admin/products/create`, select each lookup mode and submit representative name, set/printing code, and card-ID searches.
- For set-code lookup, try `LCKC-EN008`, `LCKC-008`, and `LCKC-FR008`. Confirm the API query uses `LCKC-EN008` for all three, while final local printing data stores `LCKC-EN008`/English, `LCKC-EN008`/English, and `LCKC-FR008`/French respectively.
- Confirm results are bounded and distinguish cards and printings. Confirm neither lookup nor result selection writes catalog records.
- Select a card and verify imported card fields, printing details, set/archetype data, and image preview are staged in the form.
- Select an API card that already exists locally. Confirm the form displays an informational existing-card alert and relevant existing listings/printing variants, but still permits a new valid listing.
- Submit a new single-card product and confirm a local `Card` record is created from the selected API data, related set/printing/reference rows are created or reused, the image is stored locally, and the product links to the local printing.
- Confirm another listing is allowed for the same card with a different condition, language, or edition; confirm an exact same-printing/same-condition duplicate is rejected with a useful message.
- Complete price, stock, condition, status, and other listing fields manually; verify provider prices are not copied into the store's DZD price field.
- Repeat the same selection and confirm existing card, set, printing, and archetype records are reused.
- Verify lookup/import are blocked for non-admin users and provider image URLs are not used for rendered images after local import.
- Exercise no results, ambiguous set code, timeout, rate limit, malformed response, image failure, and persistence failure behavior.

## Automated checks

Use mocked HTTP transport/provider fixtures only. Tests must not send requests to YGOPRODeck.

Cover:

- Name/fuzzy-name, card-ID, and set-code endpoint selection and parameter validation.
- Set-code pattern validation, default-English insertion, recognized-language replacement for API lookup, and preservation of the requested language/code for local `CardPrinting` creation.
- Mapping of `set_name`, base set code, release date/card count, full `set_code`, zero-padded `card_number`, rarity, language, and edition into `CardSet`/`CardPrinting`; provider `set_price` must never populate DZD product price.
- Mismatch between provider set metadata and requested printing code, and missing/ambiguous rarity or edition mappings.
- Provider response validation and mapping for monster, spell/trap, pendulum, link, optional fields, sets, archetypes, and images.
- Admin authorization and server-side result verification.
- Safe reuse/deduplication of cards, printings, sets, rarities, languages, and archetypes.
- New `Card` model creation from verified provider data during product submission, including rollback if product creation fails.
- Existing-card detection/alert, allowed condition/language/edition variants, and exact duplicate `card_printing_id + condition_id` rejection.
- Image host allow-list, redirect/size/MIME/dimension checks, re-encoding, local storage, and cleanup.
- Provider empty/error/timeout/rate-limit/malformed responses, ambiguous print-code results, and transaction rollback.
- Product form integration and preservation of merchant-owned price, stock, condition, and status inputs.

Run the focused tests and required repository checks defined by the phase process after implementation.

## Results

Implementation is in place. Verification has not been run yet. No automated tests were added or executed during this implementation pass.
