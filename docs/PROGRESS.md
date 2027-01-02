# Progress Tracker

> Last updated: 2027-01-02 (Phase 25 bug fixes and queued bulk creation)
> Current phase: **Phase 22 — Yu-Gi-Oh official sets sync implemented; verification remains. Phase 23 — OAuth social login core implemented; full quality checks and provider sandbox QA remain. Phase 24 — Admin order creation UI now has local Wilaya/Baladiya selection and live ZR Express rate calculation; broader phase verification remains. Phase 25 — Bulk product creation implemented with queued `BulkCreateProductsJob` batches, fixed language/metadata/image/error bugs, and 18 focused tests passing; local worker/browser smoke remains. Phase 26 — booking and core tracking sync implemented against official v1 docs; focused tests and build pass, repository checks retain known unrelated failures, and provider sandbox acceptance/returned-state fixtures remain.**
> Earlier phases retain their remaining manual/acceptance follow-ups.

- 2027-01-01 — On `refactor/account-customer-routes`, customer profile and security screens were consolidated under `/account/*`; legacy starter settings GET routes now redirect into the customer account panel, customer links were updated, and the old React settings pages were removed. Teams routes remain available. Verification has not been run.

## 1. Status Snapshot

| Item | Value |
|---|---|
| Discovery completed | Yes — full project inspection, baseline checks, risk list |
| Architecture / DB / roadmap / ADRs | Approved by owner 2026-12-30; O-01…O-07 resolved (`docs/DECISIONS.md`) |
| Phase docs | 26 folders × 4 docs present (104 files), including Phase 22 Yu-Gi-Oh official sets sync, Phase 23 OAuth social login system, Phase 24 admin order creation, Phase 25 bulk product creation, and Phase 26 ZR Express shipment management |
| Application code changes | Phase 00 baseline remediation, ad-hoc pending-purchase lifecycle slice (ADR-024), Phases 01–08, Phase 09 advanced admin features, Phase 13 UI shell/admin account fixes, Phase 14 DZD/ZR Express implementation, Phase 15 admin product workflow improvements, Phase 16 YGOPRODeck catalog import, Phase 17 product identifiers/defaults, Phase 18 product ownership/notifications, Phase 25 queued bulk product creation (bug-fixed), and Phase 26 ZR Express shipment booking/core-state sync |
| Ad-hoc feature | **Implemented** — purchase holds card/product as `pending_purchase` and hides them publicly until admin approve/cancel; approve decrements stock, cancel restores |
| Roadmap approval | **Approved** (2026-12-30) |
| Test suite | **Mostly passing** — full suite: 312 tests, 2,554 assertions, 310 passed with 2 pre-existing unrelated failures (`ErrorPageTest` title capitalization, `StoreSettingServiceTest` money formatting); Phase 25 focused: 18 tests / 97 assertions pass |
| Static checks | `tsc --noEmit`, Phase 25 targeted `vp check`, Phase 25 PHP files, and Vite build pass; repository-wide Pint, `vp check`, Vitest, and Larastan retain pre-existing unrelated failures documented in Phase 25 `TESTING.md` |
| Frontend deps installed | Yes — 236 packages; `package-lock.json` created |
| Frontend build | **Pass** — production bundle generated; optional fontaine and large chunk warnings remain non-blocking |
| Storage link | Present (`public/storage -> storage/app/public`) |
| Git repository | Initialized (`main`, baseline commit `e49cce1`) |
| Local DB | SQLite; Phase 14 migrations applied, locations and shipping methods seeded, and ZR territory mappings synced locally (58/69 wilayas mapped, 1541/1541 baladiyas mapped); target environment setup remains |

## 2. Phase Status

| Phase | Name | Status | Completion notes |
|---|---|---|---|
| 00 | Project Discovery and Architecture | Complete | Docs approved; baseline remediation done; completion report delivered |
| 01 | Foundation and Design System | In progress | Implementation and automated checks pass; manual contrast/browser review pending |
| 02 | Authentication and User Management | In progress | RBAC, admin bootstrap, redirects and auth branding implemented; automated gates pass; browser smoke pending |
| 03 | Database and Product Catalog | Complete | Reference models, product detail schema, inventory ledger/service, WebP processor and seeders; automated checks pass; MySQL portability check not run |
| 04 | Admin Dashboard and Product Management | In progress | Dashboard, catalog/card/reference CRUD, imports, inventory and bulk workflows implemented; deeper acceptance and browser checks remain |
| 05 | Public Storefront | In progress | Real-data homepage, catalogs, product/card details, search, static pages, and contact implemented; responsive/browser review and broader acceptance coverage remain |
| 06 | Shopping Cart and Wishlist | Complete | Guest/auth carts, merge-on-login, `carts:prune`, wishlist, header count, cart/wishlist UI and tests; awaiting owner approval/manual browser review |
| 07 | Checkout and Orders | Not started | |
| 08 | Customer Dashboard | Not started | |
| 09 | Advanced Admin Features | Not started | |
| 10 | Testing and Quality Assurance | In progress | Vitest/Testing Library configured; 6 component tests and 233 PHP tests pass. Full Composer gate blocked by 3 pre-existing Larastan errors outside Phase 14. Coverage audit, concurrency, responsive, accessibility, and sign-off remain open |
| 11 | Performance and Security | In progress | Security headers, exception input redaction, recursive Monolog context redaction, static-page cache invalidation, and non-production lazy-load detection implemented. Focused tests pass; performance dataset/benchmark, broad cache invalidation, query budgets, and full security audit remain open |
| 12 | Production Readiness | In progress | Admin bootstrap, safe-seeder verification, env/SSR/proxy guidance, cache-command verification, and deployment examples/runbook implemented. MySQL install, restore, SMTP/proxy/browser checks, and owner sign-off remain open |
| 13 | UI Shell and Admin Account | Implemented | Duplicate storefront shell removed; admin account destination/menu links added; manual browser review pending |
| 14 | ZR Express Shipping Integration | Implemented | DZD defaults, 69 wilayas/1541 baladiyas, address selectors, encrypted provider settings, alias/Arabic-aware territory sync with parent mapping, direct-commune→parent→wilaya quote fallback, destination-matched quotes, automatic checkout calculation, and customer tracking implemented. Local migration/seed/sync complete; target deployment, merchant credentials, catalog DZD price review, and acceptance checks remain |
| 15 | Admin Product Workflow Improvements | In progress | Product image previews, bulk quantity/status actions, and inline archetype selection/creation implemented. Automated tests and phase checks remain pending |
| 16 | YGOPRODeck Card Catalog Import | In progress | Lookup, staging, local card/set/printing creation, image processing, and create-form integration implemented. Tests and phase checks remain pending |
| 17 | Admin Product Identifiers and Defaults | In progress | Unique SKU/slug suggestions, 50 DZD default, and 1.65 g single-card weight with decimal persistence implemented. Tests and phase checks remain pending |
| 18 | Admin Product Ownership and Owner Notifications | In progress | Owner assignment, scoped admin product surfaces, product-owner dashboard, post-commit email/database notifications, and immutable order-item attribution implemented. Automated tests and phase checks remain pending |
| 19 | Multilingual UI Translations (English, French, Arabic) | In progress | Locale configuration, persistence/switching, default setting, public storefront/cart/checkout translations, shared navigation, locale formatting, and order email localization implemented; admin/account page coverage, all notifications/print views, and visual RTL audit remain |
| 20 | Cart Checkout Button and Customer Panel Fixes | Not started | Plan documented; cart checkout CTA, customer login 403/intended-redirect fixes, account address edit/security pages, and starter UI removal pending |
| 21 | Shipping Regions, Delivery Type, and Pre‑Release Products | In progress | Regional free shipping, ZR origin/delivery-type quote context, order delivery snapshots, pre-release product lifecycle and scheduling implemented. ZR desk sync and automated verification remain open |
| 22 | Yu-Gi-Oh Official Sets Sync | In progress | Idempotent Artisan sync, protected admin endpoint/button, local processed artwork, and 4 mocked HTTP feature tests implemented. Focused tests pass; full suite and quality checks remain |
| 23 | OAuth Social Login System | Not started | Plan documented: Google/Facebook/TikTok "Log in with" OAuth, encrypted provider credentials on store settings page, account linking by provider subject ID/email, mocked HTTP tests only |
| 24 | Admin Order Creation | Not started | Plan documented: permission-gated (`orders.create`) admin order-create form under `/admin/orders/create`, reuses `PlaceOrder` for transactional stock/ledger/snapshots, admin UI conventions |
| 25 | Bulk Product Creation via YGOPRODeck | Implemented | "Bulk create" button on `/admin/products/create` → `/admin/products/bulk-create`; dynamic rows (printing-code, optional name, price, status, quantity, image URL); flexible parsing resolving set/language/edition with case-insensitive lowercase language lookup; submissions dispatch `BulkCreateProductsJob` and track `bulk_product_batches` status/counts/errors/created products; atomic persist with active full-metadata cards, provider/local images, duplicate guard, rollback, and batch result UI. Fixed language lookup, card status/metadata/image, printing-prefix, image URL, and frontend error bugs. 18 focused tests (97 assertions) pass; local migration applied and live-provider transaction smoke passed; tsc, targeted vp check, and build pass. Manual queue-worker/browser smoke pending; baseline unrelated failures recorded in `TESTING.md`. |
| 26 | ZR Express Shipment Booking and Tracking | In progress | Admin booking and core-state sync implemented against official docs; focused suite passes (20 tests / 70 assertions), TypeScript and build pass, and no schema change was needed. Full suite has 4 unrelated existing failures; global Pint/PHPStan/frontend checks retain unrelated errors. Returned/cancelled tenant states and provider sandbox acceptance remain open |

## Recent updates

- 2027-01-02 — Phase 25 bug fixes and queued execution: fixed bulk-create failures caused by uppercase language lookup against lowercase `languages.code`; corrected printing-code set-prefix matching; cards now created active with full provider metadata and locally downloaded images; row image URLs stored as product images; duplicate listing guard, exact cents parsing, and `YGO-` SKU generation added. Added `bulk_product_batches` table/model and `BulkCreateProductsJob` (`tries=1`, 1800s timeout) with pending → processing → completed/failed tracking, errors, and created-product summaries; controller queues jobs and the page shows the submitter's latest 10 batches. Rewrote bulk-create error UI to use Inertia page errors with 0-based row mapping. Focused suite: 18 tests / 97 assertions pass; full suite 310/312 (2 pre-existing unrelated failures); tsc, targeted vp check, and build pass; local migration and transaction-wrapped live-provider smoke (`LCKC-EN008`) pass. Docs updated (ADR-030, architecture, database design, roadmap, phase docs).

- 2027-01-01 — Public pagination follow-up: added card-set page controls, independent server pagination for product/card/set search results, and separate pagination for card-detail listings and printings. Storefront tests pass (8 tests / 148 assertions), TypeScript and targeted frontend checks pass.

- 2027-01-01 — Phase 22 implementation: added `sets:sync-yugioh-official`, cached/retried YGOPRODeck set metadata retrieval, locally processed set artwork, protected `/admin/card-sets/sync` endpoint and admin button, and mocked HTTP tests for idempotency, curated data, image failures, local storage, and authorization. Focused tests pass (4 tests / 15 assertions); full suite and required quality gates remain pending. No database schema changes.

- 2027-01-01 — Phase 23 plan: documented OAuth social login system (Google, Facebook, TikTok) with encrypted provider credentials on the store settings page (or isolated page), server-side token exchange/profile fetch, account linking by provider subject ID then email, customer-role-only accounts, intended-URL validation, and mocked HTTP tests only. No application code changed.
- 2027-01-01 — Phase 23 core implementation: added encrypted Google/Facebook/TikTok credentials at `/admin/settings/oauth`, provider adapters and server-side token/profile calls, state-protected callbacks, Google ID-token nonce/claim checks, idempotent `oauth_accounts` linking, customer-only OAuth auth, login/register buttons, TikTok email completion, and 8 mocked flow tests (61 assertions pass). Production build passes. Full PHP suite has two existing unrelated expectation failures; repository-wide Pint/format and PHPStan checks report environment/baseline issues, documented in Phase 23 `TESTING.md`.

- 2027-01-01 — Phase 24 plan: documented admin order creation with permission-gated `orders.create` access, `/admin/orders/create` form reusing `PlaceOrder` for transactional stock/ledger/snapshots, admin UI conventions, and mocked/seed-data tests only. No application code changed.
- 2027-01-01 — Phase 24 order form enhancement: added real Wilaya/Baladiya selectors, a protected live ZR Express rate endpoint, server-side quote recalculation when creating an order, and canonical city/state snapshots; fixed payment-method selection state. Focused order tests pass (11 tests / 74 assertions) and ZR Express checkout regressions pass (11 tests / 97 assertions). Full suite: 266 tests / 2,333 assertions, 4 existing failures (two stale permission-count expectations, error-page capitalization, DZD formatting).

- 2027-01-01 — Phase 25 plan: documented bulk product creation via YGOPRODeck with "Bulk create" button on `/admin/products/create` → `/admin/products/bulk-create`; dynamic rows (printing-code, price, status, quantity, image URL); flexible code parsing (`SDK-EN009`, `SDK-009`, `SDK-FR009`) resolving set/language/edition via YGOPRODeck; transactional bulk persist with local image processing and rollback on failure. No application code changed.

- 2027-01-01 — Phase 26 implementation: captured the official ZR Express create/get/search/state docs; added duplicate-safe admin booking using unique order ULID `externalId`, order snapshot destination/contact, explicit DZD amount, stop-desk snapshot, and safe provider-success recovery. Added admin sync for documented provider core states, regression protection, shipment milestone timestamps/order workflow fixes, and 20 fake-HTTP feature/client tests (70 assertions). TypeScript and production build pass; full PHP suite has 4 existing unrelated failures, while global Pint/PHPStan/frontend check have unrelated baseline failures. Provider sandbox acceptance and exact returned/cancelled/custom tenant states remain open.

- 2027-01-01 — Phase 14 checkout calculation fix: added `baladiyas.zr_parent_territory_id`, direct-commune→provider-parent→local-wilaya rate fallback, destination-matched session quote activation/order validation, stale-quote clearing, paginated alias/Arabic-aware territory sync (live local result 1541 matched / 0 unavailable), and automatic checkout quote calculation with manual retry. Added 11 ZR feature tests (97 assertions) and 2 frontend auto-quote tests; full suite passes (233 tests / 2,052 assertions), Pint/TypeScript/vp check/Vitest/Vite build pass, and 3 pre-existing Larastan errors remain outside Phase 14. Phase 14 docs, database design, roadmap, and ADR-028 updated.

- 2027-01-01 — Phase 21 implementation: added free-shipping wilaya settings/filtering, store-origin-aware ZR quote invalidation, delivery type and stop-desk snapshot support, pre-release product status/date/admin field, order-item release snapshots, and the daily promotion command. Provider hub synchronization and all Phase 21 automated checks remain pending; stop-desk stays unavailable until verified desk data is loaded.

- 2027-01-01 — Phase 20 plan: documented the cart `Proceed to checkout` CTA, safe post-login intended-URL handling to prevent customer 403s, unverified-account redirect verification, the missing account address edit page, the `/account/security` page, and removal of starter UI links/pages from customer-facing flows while preserving Teams/admin compatibility. No application code changed.

- 2027-01-01 — Phase 19 plan: documented multilingual UI translations for public storefront, admin panel, and customer account in English, French, and Arabic, including locale persistence/switcher, RTL support for Arabic, backend/frontend translation catalogs, and acceptance criteria. No application code changed.
- 2027-01-01 — Phase 19 implementation started on `phase-19-multilingual-ui-translations`: added locale preference/configuration, guest/user switching and resolution, default locale setting, shared locale metadata, initial frontend/backend catalogs, initial shell/auth/checkout/settings translations, localized number/currency formatting, order email locale selection, and locale/catalog tests. Full surface coverage and verification remain.
- 2027-01-01 — Phase 19 public UI translation slice completed: translated storefront navigation/footer, home/catalog/search/product/card pages, filters/sorting, shared store controls, cart, checkout/address forms, and contact form using the typed `en`/`fr`/`ar` catalogs. Frontend check, TypeScript, and catalog tests pass. Admin/account coverage and RTL visual acceptance remain.

- 2027-01-01 — Phase 18 implementation: added nullable product ownership, the seeded product-owner role and permissions, owner-scoped admin product CRUD/images/stock/bulk/lookup/import/export, safe owner assignment and account lifecycle guards, isolated owner dashboard, post-commit grouped purchase email/database notifications with per-order owner ledger, and purchase-time owner snapshots shown in admin order items. `composer lint:check`, `npm run check`, and `npm run types:check` pass. Larastan still reports 6 existing errors outside Phase 18; automated Phase 18 tests remain pending.

- 2026-12-31 — Phase 11 partial implementation: added CSP/security response headers, exception
  sensitive-input exclusions, recursive Monolog redaction, settings/homepage/page cache behavior
  with mutation invalidation, and non-production lazy-load detection. Fixed the lazy-load issue in
  guest cart merge. Updated `spomky-labs/cbor-php` to 3.5.2 for a medium advisory. Backend suite
  passes (215 tests, 1,919 assertions), Pint and Composer/npm audits pass. Benchmark dataset,
  route benchmark, broad profiling, full validation/authorization/upload audit, and remaining
  phase acceptance work are still open.
- 2026-12-31 — Phase 12 production-readiness slice: added `admin:create`/`admin:promote`, set SSR
  disabled by default, configured trusted-proxy parsing, documented production env overrides, added
  deployment/runbook examples, and verified artisan cache commands. MySQL install, backup restore,
  provider checks, and final acceptance remain open.

Status vocabulary: `Not started`, `In progress`, `Blocked`, `Awaiting approval`, `Complete`.

## 3. Resolved Owner Decisions (2026-12-30)

- O-01: Checkout requires login (guest cart merges on login).
- O-02: Keep Teams routes/settings/invitations/dashboard; replace default login landing per O-05.
- O-03: Custom RBAC tables (`roles`, `permissions`, pivots); no Spatie package.
- O-04: GD-only `ImageProcessor`; no Intervention Image.
- O-05: Customers land on storefront `/` after login/registration; admins land on `/admin` from
  Phase 04; intended URL still honored.
- O-06: Inertia SSR disabled for v1; opt-in procedure documented in Phase 12.
- O-07: Seed clearly-marked draft legal templates (shipping, returns, privacy, terms) for owner/
  legal review; not legal advice.

## 4. Phase 00 Verification

| Check | Result |
|---|---|
| `npm install` | Pass (236 packages) |
| `npm run build` | Pass (fontaine optional warning, main chunk >500 kB) |
| `php artisan storage:link` | Pass |
| `php artisan test` | Pass — 96 tests, 344 assertions |
| `composer lint:check` | Pass |
| `composer types:check` | Pass — 0 errors (script now passes `--memory-limit=1G`) |
| `npm run types:check` | Pass |
| `npm run check` | Pass — 82 formatted, 76 linted |
| `composer ci:check` | Pass |

## 5. Baseline Metrics (from inspection)

- Laravel 13.50.0 / PHP 8.5.14 runtime (composer requires ^8.3)
- 7 migrations, 4 app models (`User`, `Team`, `Membership`, `TeamInvitation`) + Fortify passkey model
- 59 registered routes (Fortify auth + starter + teams/settings)
- 132 PHPUnit test methods in `tests/` (Auth, Authorization, Console, Settings, Teams and domain features)
- ~45 shadcn/ui components, 4 layouts, 14 pages (welcome, dashboard, auth, settings, teams)
- Git repository available; README status unchanged from project baseline

## 6. Known Issues / Notes

| Issue | Owner | Resolution |
|---|---|---|
| PHP `redis` extension API mismatch warning (local) | Environment | Not used (database cache/queue/session); fix local extension if desired, do not require redis |
| Fresh `npm run build` needs network to `fonts.bunny.net` | Environment/CI | First attempt timed out, retry succeeded and cached locally; keep network available in CI or switch to local/Fontsource font later if offline builds matter |
| Build warnings (optional `fontaine` missing; `app` chunk >500 kB) | Later phases | Non-blocking; revisit asset splitting/font optimization in Phase 11 |
| `docs/**` excluded from `vp check` lint/format | Tooling | Docs are hand-maintained; avoids formatter churn |
| `APP_NAME` is placeholder `"YGO Store"` | Owner | Change to final brand name when chosen |

## 7. Next Action

1. Continue Phase 10 with a requirement-to-test map and missing regression tests, starting with recent Phase 15–17 changes.
2. Run the full Composer and frontend quality gates after test additions.
3. Complete MySQL concurrency, responsive, and accessibility verification or record environment limitations accurately.
4. Reconcile implementation and verification status for Phases 14–17 and complete their acceptance checks.
5. Complete Phase 19 page-by-page translation, notification/print coverage, RTL audit, and automated verification.
6. Obtain approval for Phase 20 and fix the cart checkout CTA, customer post-login 403/intended-redirect behavior, account address/security pages, and customer-facing starter UI links.

## 8. Change Log

| Date | Change |
|---|---|
| 2027-01-02 | Phase 25 bug fixes and queued execution: fixed lowercase language lookup, printing-code set-prefix resolution, card status/metadata/provider images, row image URL persistence, duplicate guard, SKU/cents parsing, and frontend error mapping/index; added `bulk_product_batches` migration/model and `BulkCreateProductsJob` with status/error/created-product tracking, batch history UI, and updated tests. Focused 18 tests / 97 assertions pass; full suite 310/312 with 2 unrelated failures; local migration and live-provider transaction smoke pass. Updated Phase 25 docs, PROGRESS, ROADMAP, ARCHITECTURE, DATABASE_DESIGN, and ADR-030. |
| 2027-01-01 | Phase 14 checkout fix and docs: added parent territory migration and fallback quote resolution, destination-aware checkout/order quote validation, stale quote clearing, automatic checkout calculation, expanded territory sync matching, ZR tests, and updated Phase 14/DATABASE_DESIGN/PROGRESS/ROADMAP/ADR-028 documentation. Full PHPUnit suite passes (233 tests / 2,052 assertions); 3 pre-existing Larastan errors remain. |
| 2027-01-01 | Phase 20 plan: documented cart-to-checkout CTA, customer post-login 403/intended-redirect fixes, unverified/inactive access handling, missing address edit page, account security page, and customer panel UI cleanup removing starter UI links/pages. No application code changed. |
| 2027-01-01 | Phase 19 plan: documented English, French, and Arabic UI translation phase covering public storefront, admin panel, and customer account, with locale switcher/persistence, RTL support, translation catalog parity, and acceptance criteria. No application code changed. |
| 2027-01-01 | Phase 19 implementation started: locale persistence and switching, initial catalogs and shared surface translations, locale formatting, order email localization, and initial tests added; implementation and verification remain in progress. |
| 2026-12-31 | Phase 10 start: added Vitest 5, jsdom, React Testing Library, four PriceDisplay/QuantitySelector tests, and wired `test:frontend` into `composer ci:check`. Phase 10 remains in progress; full audit and manual QA are outstanding. |
| 2026-12-31 | Phase 10 regression coverage: added bulk card deletion success, protected-reference atomicity, and authorization tests (3 tests / 14 assertions). |
| 2026-12-31 | Phase 10 test audit: refreshed DZD/ZR Express/admin navigation expectations and fixed a duplicate settings fixture; full PHPUnit suite passes (211 tests / 1,871 assertions). |
| 2026-12-31 | Follow-up documentation: recorded admin bulk card deletion/confirmation dialogs, storefront singles/rarity/currency updates, remote image import, and DZD/product-default verification notes in their affected phase docs. |
| 2026-12-31 | Phase 17 implementation: added authorized server-generated unique SKU and name-based slug suggestions, editable create-form buttons, 50 DZD and single-card 1.65 g defaults, and decimal weight storage/import/export support. Tests and checks remain pending. |
| 2026-12-31 | Phase 17 plan: documented product identifier generation, defaults, and fractional gram persistence requirements. |
| 2026-12-31 | Phase 16 implementation: added YGOPRODeck v7 name/card-ID/set-code lookup, English-normalized code search with requested local language preservation, staged form selection, existing-card/listing alerts, local image processing, provider identity/schema fields, and transactional Card/CardSet/CardPrinting/reference creation during single-card product submission. Tests and phase checks remain pending. |
| 2026-12-31 | Phase 16 plan: documented YGOPRODeck v7 card/name/printing-code lookup, create-form selection flow, local card/set/printing and image import, provider constraints, and acceptance criteria. Final product submission creates/reuses the local `Card` record from verified API data. Set-code search normalizes its language segment to `EN` for the provider while preserving the requested local code/language. Defined `CardSet`/`CardPrinting` field mapping, existing-card alert, allowed condition/language/edition variants, and exact duplicate listing rule. No application code changed. |
| 2026-12-31 | Phase 15 implementation: added admin product image previews, transactional bulk quantity/status updates, and single-card inline archetype selection/creation. Automated tests and required checks remain pending. |
| 2026-12-31 | Phase 15 plan: documented admin product image visibility, bulk quantity/status workflows, and inline archetype creation for single-card products. No application code changed. |
| 2026-12-31 | Phase 09 advanced admin implementation: customer management and inactive-account enforcement; coupon/banner/homepage section/page/contact administration; settings, gateways, shipping methods, users and roles; activity logs, reports, dashboard KPIs, navigation, and queued notifications. Fixed revenue query joins and coupon category pivot mapping. Automated checks pass (208 tests, 1,855 assertions; Pint, PHPStan, TypeScript, frontend check, and build); manual browser acceptance remains pending. |
| 2026-12-31 | Phase 13 UI shell and admin account fix: stopped wrapping legacy storefront pages in the second starter shell; added `/admin/account` in the admin layout, linked the sidebar and admin user menu to admin account/store settings, and documented scope/acceptance. Automated checks and manual browser review have not been run. |
| 2026-12-31 | Phase 14 plan: recorded DZD currency, 69-wilaya/baladiya data, protected ZR Express settings, quotes, and tracking scope. |
| 2026-12-31 | Phase 14 implementation: DZD defaults and active cart codes; 69-wilaya/1541-baladiya tables, seed data, and selectors; encrypted ZR credentials and admin verification/territory sync; server-validated live home quotes and customer parcel tracking. Migration/seed, merchant setup, catalog DZD price review, sandbox checks, and provider booking remain outstanding. |
| 2026-12-31 | Phase 07 implementation: checkout pricing/tax/coupon engine, payment gateways, transactional order placement with snapshots and stock ledger, confirmation page, admin order listing/detail/workflow/payment/refund/shipments, invoice and packing slip views, queued notifications, unpaid-order expiry command + schedule, best-sellers resolver, and checkout/confirmation/admin React pages. Full automated checks pass (188 tests, 1,382 assertions; Pint, PHPStan, tsc, vp check, Vite build). Awaiting owner approval and manual browser review. |
| 2026-12-31 | Phase 06 implementation: guest/auth carts with hashed cookie tokens, cart calculator, add/update/remove/clear actions, ownership guards, merge-on-login with warning flash, `carts:prune` command/schedule, shared header count middleware, cart/product/wishlist React UI, wishlist account page, and 31 new feature/calculator tests. Full checks pass (184 tests, 1,263 assertions; Pint, PHPStan, tsc, vp check, Vite build). Awaiting owner approval and manual browser review. |
| 2026-12-31 | Phase 05 core implementation: content tables/seeds, public home and shared shell, product/card/set browse and detail, faceted product search, search suggestions, static pages, and contact workflow. 153 tests + 882 assertions; PHP and frontend checks/build pass. Manual and deeper acceptance checks remain open. |
| 2026-12-31 | Phase 04 core implementation: admin dashboard and RBAC shell, product/card/reference management, inventory ledger actions, bulk actions, CSV product import/export, CSV/JSON card import, import tracking, and activity logs. 147 tests + 803 assertions; PHP and frontend checks pass. Browser and detailed edge-case acceptance coverage remain open. |
| 2026-12-31 | Phase 03 implementation: additive detail-table migration, product detail models/factory states, unique slugs and enum options, inventory locking/ledger protections, image processing, reference/demo seeders and tests. 143 tests + 756 assertions; PHP and frontend checks pass. MySQL portability check remains outstanding. |
| 2026-12-31 | Phase 02 implementation: global roles/permissions, admin authorization, store user fields, customer registration role, safe admin bootstrap command, storefront Fortify redirects, and store-branded auth shell. Full suite passes (133 tests, 699 assertions); frontend and PHP checks pass. Browser smoke checks remain. |
| 2026-12-31 | Phase 01 implementation: settings foundation, typed money helpers, shared Inertia store props, error handling, brand tokens, layout shells and reusable store components. Frontend build/type/lint, PHP lint/PHPStan and full test suite pass. Manual visual checks remain. |
| 2026-12-30 | Project inspected; global docs + all 13 phase doc sets completed; schema additions documented (`imports`, image thumb paths, `payments.refunded_amount_cents`, `orders.restocked_at`, `/card-sets`, contact recipient key); no code modified. |
| 2026-12-30 | Owner approved architecture/DB/roadmap/ADRs and resolved O-01…O-07. |
| 2026-12-30 | Phase 00 baseline remediation: `npm install` + build, `withoutVite()` in `Tests\TestCase`, PHPStan memory limit in composer script, `docs/**` ignored by `vp check`, storage link, `APP_NAME="YGO Store"`; 96 tests + lint/Larastan/TS/vp checks pass. Awaiting approval for Phase 01. |
| 2026-12-30 | Ad-hoc pending-purchase lifecycle (ADR-024): cards/products set to `pending_purchase` and hidden after checkout; admin approve/cancel restores availability; approve/cancel-confirmed adjusts stock via `InventoryService`; 9 lifecycle tests added (105 tests total, all checks passing). |
