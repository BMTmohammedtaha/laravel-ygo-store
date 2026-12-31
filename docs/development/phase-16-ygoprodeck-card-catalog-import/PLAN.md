# Phase 16 — YGOPRODeck Card Catalog Import

## Goal

Let an administrator use YGOPRODeck's public API from `/admin/products/create` to find a card and populate the single-card product's card, printing, set, archetype, and image data instead of transcribing those catalog fields manually.

YGOPRODeck is a third-party card data provider. This phase must not describe the service as an official Konami API or claim that its records are guaranteed or endorsed by Konami. Staff remain responsible for reviewing the selected record.

## User flow

1. In the single-card product section of `/admin/products/create`, the administrator chooses a lookup mode: card name, printing/set code, or YGOPRODeck card ID.
2. They enter a query and submit it. Search is explicit; do not issue one API request for every keystroke.
3. The app shows a bounded list of matching results with identifying data such as card name, card ID, card type, archetype, printing/set code where available, and thumbnail.
4. The administrator selects one result. The form stages the provider data and shows the available card and printing fields and image. Selecting a result does not create catalog records yet.
5. If the selected provider card already has a matching local `Card`, show a non-blocking alert that the card exists and show its existing listings/printing variants where available. This is informational and does not prevent adding a sellable listing.
6. The admin reviews the populated catalog fields, chooses condition/language/edition, and completes merchant-specific listing fields.
7. On final product submission, the server verifies the selected provider record, creates or reuses the local `Card`, set, printing, rarity, language, and archetype records, imports the image when needed, then creates the product linked to that card printing in one safe workflow.

## Lookup contract

Use the current v7 endpoints documented by YGOPRODeck:

- Text search: `cardinfo.php?fname={query}` for partial/fuzzy name matches. Exact-name lookup may use `name` when appropriate.
- Card ID: `cardinfo.php?id={id}`.
- Printing/set code: `cardsetsinfo.php?setcode={code}`. Resolve each returned card ID through `cardinfo.php?id={id}` for full card metadata and images. Handle zero, one, and multiple matches explicitly; never silently select an ambiguous printing.
- Set catalogue/reference data: `cardsets.php` can provide known set names, codes, card counts, and release dates. A card's `card_sets` entries carry set name, set code, rarity, and provider price. Provider prices are informational only and must not become the store's DZD selling price.
- Card data can include name, description/text, card type, race/type, attribute, level/rank/link data, archetype, set entries, and image variants. Optional values may be omitted for cards where they do not apply.

### Printing-code language normalization

- Accept printing codes with or without a two-letter language segment when the code matches the documented/configured set-code shape, for example `LCKC-EN008`, `LCKC-008`, and `LCKC-FR008`.
- Build a separate API lookup code. If the submitted code has no language segment, insert `EN` before the card number. If it contains a recognized local language code such as `FR`, replace only that language segment with `EN` for the YGOPRODeck lookup. Examples: `LCKC-008` searches as `LCKC-EN008`; `LCKC-FR008` searches as `LCKC-EN008`.
- Preserve the requested local code independently from the API search code. On product submission, `CardPrinting.set_code` and `language_id` must represent the original request: `LCKC-FR008` maps to French and keeps `LCKC-FR008`; a code with no supplied language defaults to English and is stored as `LCKC-EN008`.
- Never persist the normalized English search code as a non-English printing code. Do not replace the set prefix or card number. Reject malformed or unsupported language-code patterns instead of guessing.
- Use the English lookup result to identify the card and validate shared set/card/rarity details. If the provider response does not include enough information to verify the requested local language printing, keep the requested code/language staged for admin review and require confirmation or a supported local mapping before creation; do not claim YGOPRODeck confirmed that localized printing.

Provider response mapping must be explicit for the application's `Card`, `CardSet`, `CardPrinting`, `CardRarity`, `Language`, and `CardType` models. Preserve provider card ID as a stable external identity if a migration is required. Do not infer card language or edition from a code unless the mapping is documented and validated; request admin confirmation where the response does not supply an unambiguous local value.

### Set and printing mapping

Map the provider's selected `cardsetsinfo.php` row and card record into the existing local schema as follows:

| Local field | YGOPRODeck input / rule |
|---|---|
| `CardSet.name` | `set_name`, normalized only for matching; preserve a readable provider name when creating a set. |
| `CardSet.code` | Base set prefix before the language/card-number suffix (for example `LCKC` from `LCKC-EN008`). Prefer the matching `cardsets.php` set record's `set_code` when it agrees with the printing prefix. |
| `CardSet.release_date` | `tcg_date` from the matching `cardsets.php` set record when present; otherwise null. |
| `CardSet.total_cards` | `num_of_cards` from the matching `cardsets.php` record when present; otherwise retain the model default. |
| `CardPrinting.card_id` | Local `Card` created/reused from the provider card ID returned by set lookup and hydrated by `cardinfo.php?id=...`. |
| `CardPrinting.card_set_id` | The `CardSet` resolved/created from `set_name` and base set code. |
| `CardPrinting.set_code` | Full local printing code, preserving the requested language code. Example: a French request remains `LCKC-FR008`, even though the provider search used `LCKC-EN008`. A request without a language code defaults to and stores `LCKC-EN008`. |
| `CardPrinting.card_number` | The trailing card number after the optional language segment, preserved as text including leading zeroes (for example `008`). |
| `CardPrinting.rarity_id` | Resolve `set_rarity` (or `set_rarity_code` where needed for disambiguation) to an existing `CardRarity`; create a normalized reference only when the mapping is unambiguous. |
| `CardPrinting.language_id` | Resolve the original requested language code against local `Language.code`; do not use the normalized English API query code for this field. |
| `CardPrinting.edition` | Not supplied by the documented per-card set fields. Require an explicit admin choice or a separately documented reliable mapping/default; never infer it from `set_rarity` or provider price. |

`cardsetsinfo.php`'s `id`, `name`, `set_name`, `set_code`, `set_rarity`, and `set_price` describe a card's printing in a set. The API's `set_price` is ignored for store pricing. `cardsets.php` is the set catalogue source for base set metadata; do not treat an individual printing code as `CardSet.code`. If provider set metadata and the entered printing code disagree, show the mismatch and require admin resolution instead of creating a guessed relationship.

## Scope

- Add a lookup UI section to the existing single-card product creation form with a search field, a search-mode selector (text/name, printing/set code, card ID), a submit button, loading/empty/error states, and selectable result rows.
- Add an admin-authorized server endpoint and provider client/service. The browser must not call YGOPRODeck directly.
- Normalize and validate external responses before showing or persisting them. Restrict response count and payload size; set connection/read timeouts; handle rate limit, provider outage, invalid query, malformed JSON, and no-match responses.
- On result selection, stage the provider record in the form and fill its available card-related fields. Do not write catalog records until the admin submits the product form.
- On final product submission, create the local `Card` model directly from the verified API data when that card is not already present. Create or reuse its card set, printing, rarity, language, and archetype references, download/process its image, and link the new single-card product to that printing in a transaction. Reuse existing local records by stable external ID and safe composite keys; do not overwrite curated data silently.
- For a set-code lookup, persist the requested language-bearing code and matching local language, even when the API lookup used its English-normalized equivalent. A language-free request defaults to `EN` for both persistence and lookup.
- Check for an existing local card by stable provider identity before final creation, with the documented normalized name + card-type match as a reviewable fallback when no provider ID is stored. Show a non-blocking “card already in catalog” alert and existing listing variants so the admin can distinguish an exact duplicate from a valid new condition/printing.
- Allow another product for the same card when its listing condition differs, or when its `CardPrinting` identity differs by language or edition. Reuse the same `Card` and set; create/reuse the appropriate printing and create the product against it.
- Keep the existing duplicate-listing rule: reject an exact duplicate of `card_printing_id + condition_id`. A different condition on the same printing is allowed; a different language or edition is allowed when it resolves to its own local printing.
- Download the selected card image from an allowed YGOPRODeck image host, validate/re-encode it through the existing image processor, and store it locally. Do not hotlink provider images in the storefront or admin form.
- Cache API lookups and imported source data to reduce external requests, respect documented rate limits, and avoid unnecessary full-database fetches. Record the source and retrieval time for imported data if needed by the chosen persistence approach.
- Add tests using mocked HTTP responses only; automated tests must not contact the live provider.

## Merchant-owned fields

YGOPRODeck provides card/catalog metadata, not this store's product listing values. The administrator still supplies or confirms price in DZD, physical stock, product status, card condition, and any local merchandising fields. Provider `card_prices` and `card_sets.set_price` are not used as local prices. Selecting provider data must not bypass existing product, image, inventory, duplicate-listing, or authorization validation.

## Image handling

- Prefer a suitable small image URL for result rows and a full card image for local product/card presentation.
- Allow only the provider's documented image hosts; block arbitrary URLs and redirects to untrusted hosts.
- Apply a timeout and response size limit, validate image MIME and dimensions, then use the application's image processing/storage path.
- Keep external image URLs out of public rendering after a successful import. If download fails, surface the issue and let the admin retry or continue with existing manual image upload behavior.
- Record required source attribution in the appropriate catalog UI or project documentation based on provider terms.

## Data matching and transaction behavior

- Lookup and result selection must be read-only with respect to catalog tables. Catalog writes occur only when the new product is finally submitted.
- Recheck candidate identity on the server at product submission. Do not trust IDs or mapped fields submitted by the browser; use a server-side result token/cache or re-fetch the provider record.
- Create or reuse the `Card`, set, printing, archetype, and downloaded image consistently before linking the product's single-detail row. Roll back catalog DB writes if product validation or persistence fails. Clean up a downloaded temporary/local file if the transaction fails.
- Protect existing local records from duplicate cards, duplicate printings, and duplicate reference rows. Document how provider ID, set code, rarity, language, and edition map to local uniqueness rules before implementation.
- Populate the selected local printing ID into the existing `detail.card_printing_id` field so product creation continues through `CreateProduct` and its existing transaction/validation path.

## Out of scope

- Automatic syncing of the complete card database or a background bulk import of all sets/cards.
- Automatic setting of merchant prices, stock, condition, status, order data, or product availability from provider data.
- Importing provider prices as store prices, external payment changes, or public storefront live API calls.
- Treating YGOPRODeck data as authoritative Konami data without review or a separate licensing/accuracy verification.

## Acceptance criteria

1. The create form offers text/name, printing/set-code, and card-ID lookup modes with an explicit submit button.
2. Set-code lookup normalizes `LCKC-008` to API query `LCKC-EN008`; `LCKC-FR008` also queries `LCKC-EN008` while retaining French as the requested local language.
3. Local `CardPrinting.set_code` preserves the supplied language (`LCKC-FR008`) and stores the matching `language_id`; a language-free code defaults to `EN` and persists as `LCKC-EN008`.
4. Results show enough identity to distinguish cards and printings; selecting a result stages its data without writing catalog records.
5. Selecting a result fills the available card and printing fields, including card image, and shows the staged data for review.
6. Submitting a new single-card product creates a local `Card` record from verified provider data when needed, creates/reuses its printing and references, and associates the product with the local printing.
7. `CardSet` and `CardPrinting` fields follow the mapping table above; full printing codes, zero-padded card numbers, requested language, and explicit edition are preserved correctly.
8. An existing local card triggers a visible, non-blocking alert with relevant existing listing variants; it does not block a new product solely because the `Card` already exists.
9. A new listing for the same card is allowed with a different condition, language, or edition. An exact duplicate `card_printing_id + condition_id` is rejected with a clear message.
10. Repeating a lookup and submitting a product for the same provider card reuses local card/set/archetype rows instead of creating duplicates; distinct printing identities remain distinct.
11. Imported images are validated, re-encoded, and stored locally; public/admin presentation does not depend on hotlinked YGOPRODeck image URLs.
12. The UI clearly distinguishes imported catalog data from merchant-owned listing fields and does not use provider prices as DZD prices.
13. Admin authorization applies to lookup and product submission; browser-submitted data cannot forge provider results or create invalid relationships.
14. Empty results, ambiguous print-code matches, unsupported language codes, set metadata mismatches, timeouts, rate limits, provider errors, malformed payloads, image failures, and database failures have clear behavior and do not leave partial records.
15. Mocked tests cover each lookup mode, code normalization/preservation, set/printing mapping, card creation/reuse, existing-card alert, valid condition/language/edition variants, exact duplicate rejection, image validation/storage, authorization, malformed responses, provider failures, and rollback behavior.
