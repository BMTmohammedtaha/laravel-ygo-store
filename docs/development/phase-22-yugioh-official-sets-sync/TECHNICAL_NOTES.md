# Phase 22 – Technical Notes

## Investigation findings (existing behavior)

### CardSet model and catalog schema
- `app/Models/CardSet.php` has fillable fields: `name`, `slug`, `code`, `release_date`, `description`, `image_path`, `image_thumb_path`, `total_cards`, `is_active`.
- `CardSet` uses `HasUniqueSlug`; `slug` is the route key. `release_date` is cast to `date`; `total_cards` to integer; `is_active` to boolean.
- No `set_code` uniqueness constraint beyond `slug`; a set-code-based external identity is not stored. Phase 16 mapped `CardSet.code` from the base set prefix.
- Admin surface: `/admin/card-sets` (`resources/js/pages/admin/card-sets/index.tsx`) lists sets with an inline `SetForm` for create/update/delete; backed by `CardSetController` (index/store/update/destroy).
- No console command exists for set sync; `PromotePreReleaseProducts` is the reference command pattern (`php artisan products:promote-pre-release`).

### Image handling
- `ImageProcessor` (GD-only per O-04) validates/re-encodes uploads, enforces MIME/dimensions/size limits, and stores non-executable files locally.
- Phase 16 downloads provider images to local storage and never hotlinks provider images in public/admin rendering.
- Provider image hosts must be allow-listed; arbitrary URLs and redirects to untrusted hosts are blocked.

### Admin conventions
- Admin routes are under `/admin/*` with `can:admin.access` authorization; controllers use Form Requests and policies.
- Inertia admin pages use `Head`, `router`, `useForm`, `ConfirmDialog`, and Shadcn-style primitives.

## Design decisions (Phase 22)

### Provider source
- Sync reads from a documented public set-catalog endpoint (server-side only). Do not describe it as an official Konami API or claim Konami endorsement.
- The browser never calls the provider directly; all provider traffic goes through the server client/command.

### Create-or-update semantics
- Match sets by `code` (base set prefix) with a fallback to `name`; when a local `CardSet` already exists, update only empty/outdated fields and never wipe curated non-empty values (name, description, release_date, total_cards) unless explicitly intended.
- `slug` is regenerated via `HasUniqueSlug` on creation; updates preserve the existing slug unless the name changes and a unique slug is required.

### Image flow
- For each set, download the original artwork URL from an allowed provider host, enforce timeout/size/MIME/dimension validation, re-encode through `ImageProcessor`, and store locally. Populate `image_path` and `image_thumb_path`.
- On image download failure, skip the image (keep the set row) and log the failure; do not fail the whole sync for one bad image.

### Idempotency & safety
- The command is idempotent: re-running updates existing rows and does not duplicate sets.
- Provider failures, malformed payloads, rate limits, and image failures are handled per-set; no partial catalog writes for a failed set.
- Cache provider responses to reduce external requests and respect rate limits.

### Admin button
- A protected admin endpoint (or queued job) triggers the command and returns `{ synced: int, errors: string[] }`.
- The button on `/admin/card-sets` calls the endpoint via Inertia with loading/error state; authorization enforced server-side.

## Integration points (files to touch)

- `app/Console/Commands/SyncYugiohOfficialSets.php` (new)
- `routes/console.php` (register command; optional schedule)
- `app/Services/...` provider client for set catalog (new or extend Phase 16 client)
- `app/Http/Controllers/Admin/CardSetController.php` (new sync action) or a dedicated controller
- `routes/web.php` or admin route file (protected POST sync route)
- `resources/js/pages/admin/card-sets/index.tsx` (add sync button + feedback)
- `app/Models/CardSet.php` (no schema change expected; confirm fillable fields suffice)
- Tests: `tests/Feature/SyncYugiohOfficialSetsTest.php` (mocked HTTP)

## Schema changes (new migrations)
None expected: `card_sets` already carries `name`, `slug`, `code`, `release_date`, `description`, `image_path`, `image_thumb_path`, `total_cards`, `is_active`. If a provider external-id column is needed for stable matching, add an additive migration; otherwise no DB change.

## Open checks / assumptions
- YGOPRODeck documents `cardsets.php` as returning set name, set code, number of cards, and TCG release date. Its image hosting uses `images.ygoprodeck.com`; this implementation derives set artwork URLs under `/images/sets/{code}.jpg` and validates/re-encodes the response. The provider is a third-party catalog, not a Konami API.
- Stable set matching uses code first and case-insensitive name as fallback; no provider ID is included in the documented set payload, so no schema column was added.
- Metadata is cached by the existing YGOPRODeck client for six hours. Requests have timeouts, three attempts, and a 10 MB response cap. Set images use an allow-listed HTTPS host, no redirects, a 5 MB cap, and per-set failure handling.
- Existing non-empty staff values are preserved; blank values are populated. The provider currently supplies no set description, so descriptions remain staff-managed.
- Command runs in the application timezone; `release_date` is stored as a date.
