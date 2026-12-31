# Technical Notes

## Provider facts

- Provider guide: [YGOPRODeck API Guide](https://ygoprodeck.com/api-guide/).
- Current documented version is v7, with card lookup at `https://db.ygoprodeck.com/api/v7/cardinfo.php`.
- `cardinfo.php` supports exact `name`, partial/fuzzy `fname`, and numeric `id` lookups. The card response includes card identity/data, set rows, archetype when present, and `card_images` variants.
- Printing-code lookup is documented on `cardsetsinfo.php?setcode=...`, which returns card ID plus set name/code/rarity/price. The selected card ID can then be fetched through `cardinfo.php?id=...` for full card and image data. The UI must handle multiple print-code matches.
- Lookup and persistence codes are different values when the requested language is not English. Normalize only a recognized language segment to `EN` for the API query (`LCKC-FR008` → `LCKC-EN008`); preserve the original requested code/language for the local printing (`LCKC-FR008`, French). When the input omits a language segment (`LCKC-008`), use `LCKC-EN008` for API lookup and local persistence, with English language. Keep the original and normalized values separately in the server-side staged selection.
- Validate supported language codes against the local language/reference data. Reject malformed codes and avoid inventing a localized provider match: an English API lookup can identify shared card data but cannot by itself confirm every localized printing detail.
- Local mapping is defined in `PLAN.md`'s “Set and printing mapping” table. In short, `CardSet` uses the human-readable set name plus the base prefix (`LCKC`); `CardPrinting` uses the full requested code (`LCKC-FR008`), card number (`008`, including leading zeroes), local rarity/language IDs, and an explicit edition. `cardsetsinfo.php`'s `set_price` is not a store price. `cardsets.php` supplies optional `tcg_date` and `num_of_cards` for the set row.
- The documented set-print response does not include a reliable edition value. Keep edition as an admin choice (or introduce a separately justified mapping) and include it in matching the schema's local unique printing identity.
- Existing local `Card` detection is advisory: prefer the provider card ID when stored; until that identity is available, use the project's documented normalized name + mapped card type match and show the candidate for review. When a card exists, show its listing/printing variants, but do not block product creation just because the card row exists. Reuse the `Card` row and create/reuse the selected printing.
- The existing product duplicate rule is the exact pair `product_single_details.card_printing_id + condition_id`. Preserve it: a different condition for the same printing is valid, and a different language/edition is valid when it resolves to a distinct `CardPrinting`. Reject an exact duplicate pair with a clear field error. Do not add uniqueness on the card alone.
- `cardsets.php` returns set catalogue metadata (name, code, card count, date). Its data is distinct from per-card set print rows.
- The guide says not to continually hotlink images and asks API users to download/re-host them. It documents a rate limit and asks clients to cache/download data to reduce requests. Confirm these provider requirements again during implementation because provider limits/terms may change.
- YGOPRODeck is not operated by Konami. Imported information needs source attribution and admin review; do not describe it as official Konami-supplied data.

## Implementation notes

- Added nullable unique `cards.ygoprodeck_id`, plus nullable `scale` and JSON `link_markers` fields. These preserve stable provider identity and Pendulum/Link data.
- `/admin/products/ygoprodeck/search` and `/admin/products/ygoprodeck/stage` are permission-gated and throttled. Search returns bounded card/printing metadata; staging re-fetches the selected card and keeps provider data in a user-scoped, two-hour cache token.
- The provider's `cardsetsinfo.php` response is a single JSON object for a matched printing, while `cardinfo.php` uses a `{data: [...]}` response. The API client accepts both response shapes.
- Final single-card product submission consumes the staged token inside the existing product transaction. It creates/reuses the card, archetype, set, rarity, language-specific printing, and single-product detail. Existing local card fields are only filled where null, protecting merchant edits.
- Set-code lookup replaces/inserts a recognized language segment with `EN` for `cardsetsinfo.php`. The staged local code and selected language remain distinct and are used for `CardPrinting.set_code`, `language_id`, and `card_number`.
- `CardSet.code` uses the printing code prefix and `CardSet.name` uses the provider printing's set name. `cardsets.php` metadata is matched by set name and prefix; `tcg_date` and `num_of_cards` fill release date and card count when available. `CardPrinting` stores the complete local code, suffix/card number (preserving leading zeroes), rarity, language, and admin-selected edition.
- Unknown mapped attributes are rejected. Provider type mapping uses supported local card types; provider rarity is reused or created. Provider edition is not inferred.
- Card artwork is fetched only from the allowed YGOPRODeck image host/path, size/MIME bounded, then processed by the existing image service and stored locally. Staging may leave an unreferenced processed image if the admin abandons the form; the database remains unchanged until submit.
- The client caches API responses for six hours and applies connection/request timeouts. Product duplicate validation continues to reject only an exact printing plus condition listing.

## Phase boundary

Application, schema, route, and create-form implementation is in place. Automated tests and repository checks have not been run; this phase remains in progress until verification and acceptance review are complete.
# Image import follow-up (2026-12-31)

- Product and card admin forms now support importing an image from a remote URL in addition to
  the staged YGOPRODeck image flow. The server-side `RemoteImageImporter` performs the fetch and
  the product image service persists the processed local image. Tests must cover validation,
  failed fetches, and cleanup; these are included in the Phase 10 coverage audit.
