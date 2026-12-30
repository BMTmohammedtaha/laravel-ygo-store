# Phase 01 — Technical Notes

## Store settings

Table per `DATABASE_DESIGN.md` §4.7. Defaults seeded idempotently (`updateOrCreate` by key):

| Key | Type | Default |
|---|---|---|
| `store.name` | string | `config('app.name')` |
| `store.email` | string | `hello@example.com` (replace in admin settings) |
| `store.phone`, `store.address` | string | empty |
| `store.contact_recipient` | string | store email |
| `currency.code` | string | `USD` |
| `currency.symbol` | string | `$` |
| `currency.locale` | string | `en_US` |
| `tax.enabled` | bool | `false` |
| `tax.rate_bps` | int | `0` |
| `tax.prices_include_tax` | bool | `false` |
| `tax.apply_to_shipping` | bool | `false` |
| `inventory.low_stock_threshold` | int | `3` |
| `orders.unpaid_expiry_hours` | int | `48` |
| `checkout.require_account` | bool | `true` |
| `notifications.admin_email` | string | store email |
| `notifications.low_stock_enabled` | bool | `true` |
| `payments.enabled_methods` | json | `["manual","cash_on_delivery"]` |
| `payments.manual.instructions` | string | placeholder instructions for bank transfer (admin-editable) |

`StoreSettingService`: `get(string $key, mixed $default = null): mixed` casts by `type`
(`string|bool|int|json`), loads all rows in one cached array (`store.settings.all`, forever/TTL
until flushed), `set()`/`setMany()` persist + `Cache::forget`, `all()` for shared props. No cache
tags (database cache driver). Never cache user-specific data.

The settings service supplies defaults when a row is missing, so existing environments do not need
to run the seeder before Inertia pages can render. `setMany()` wraps writes in one transaction and
invalidates the settings cache once after the transaction succeeds.

`StoreSettingSeeder` must be safe to run repeatedly; tests use `RefreshDatabase` and call the
service with explicit DB rows rather than relying on seeded state.

## Money

- PHP: `App\Support\Money::format(int $cents, ?string $currency = null, ?string $locale = null)`
  uses `NumberFormatter` (intl extension available) with fallback to `sprintf('%s%.2f', ...)`.
- TS: `formatMoney(cents: number, currency: string, locale = 'en-US')` using `Intl.NumberFormat`
  with `style: 'currency'`, `minimumFractionDigits: 2`; never divide in business logic, only for
  display formatting. Locale strings from settings accept either `en_US` or `en-US` and normalize
  underscores before calling the browser formatter.
- `formatPercentFromBps(bps)` for admin coupon display (e.g. `1500 → 15%`).

## Design tokens (direction)

Extend `@theme`/`:root`/`.dark` in `resources/css/app.css`; keep shadcn variables unchanged in
meaning. Approximate starting values (tune contrast in implementation):

- Light: primary `oklch(0.45 0.20 292)` (deep violet), primary-foreground near-white; accent/gold
  `oklch(0.78 0.15 85)`; background white; muted neutral; destructive red.
- Dark: primary `oklch(0.72 0.16 292)`; background deep neutral `oklch(0.15 0.01 285)`; card/surface
  slightly lighter; gold accent preserved.
- Semantic: `--success` (green), `--warning` (amber), `--info` (blue), `--stock-in`, `--stock-low`,
  `--stock-out`; chart tokens aligned to primary/gold/teal/orange/red.
- Typography: keep Instrument Sans (Bunny fonts via Laravel plugin) to avoid new font dependency;
  headings use weight/tracking tokens only.
- Radius: keep `--radius: 0.625rem`; product/card surfaces use `rounded-lg`+.

Rules: no raw hex in page components; use semantic tokens/utilities (`bg-primary`,
`text-muted-foreground`, `text-destructive`, custom `text-stock-out` etc.).

## Layout composition

- `StoreLayout` props: `breadcrumbs?`, `children`. Header data comes from shared `store` props and
  explicit nav arrays; slots (`headerSearch`, `headerActions`, cart) are added when the backing
  routes/components exist. Footer link groups are built from named routes that exist; otherwise the
  group is omitted (no dead links).
- `AdminLayout` renders sidebar groups from a single `adminNav` config filtered by permission and
  route existence; each phase appends entries for routes it introduces.
- `AccountLayout` wraps `StoreLayout` with account nav; entries added Phase 08.
- `app.tsx` switch order: keep existing cases first (`welcome`, `auth/*`, `settings/*`, `teams/*`),
  then `admin/*` → `AdminLayout`, `account/*` → `[StoreLayout, AccountLayout]`, `storefront/*`/
  `cart/*`/`checkout/*` → `StoreLayout`, default → `AppLayout`.
- Layouts are pure presentation; no data fetching beyond Inertia shared props. No temporary routes
  are registered to demo them.

## Error handling

In `bootstrap/app.php` `withExceptions`: use `$exceptions->render(function (Throwable $e, Request $request) { ... })`
mapping HTTP exceptions (403, 404, 419, 429, 500, 503) to `Inertia::render('errors/error', ['status' => ..., 'message' => ...])`
with appropriate HTTP status when `! $request->expectsJson() && ! $request->is('api/*')`; keep default
JSON/exception reporting otherwise. `APP_DEBUG=true` still shows debug page? For Inertia HTML
requests, keep debug rendering for 500 in local (Laravel default debug page) or use error page with
generic message in production only; document chosen behavior in `TECHNICAL_NOTES` after
implementation (`app()->isProduction()` gates detailed messages). Do not swallow exceptions;
report via Laravel logger with context (route, user id) without secrets.

## Base component contracts (targets)

| Component | Props |
|---|---|
| `PriceDisplay` | `priceCents: number`, `originalPriceCents?: number \| null`, `currency: string`, `size?: 'sm' \| 'md' \| 'lg'`, `className?` |
| `ConditionBadge` | `condition: { name: string; abbreviation?: string \| null } \| string` |
| `RarityBadge` | `rarity: { name: string; abbreviation?: string \| null } \| string` |
| `StockBadge` | `stock: number`, `threshold?: number \| null`, `showQuantity?: boolean` |
| `Pagination` | `paginator: { links: PaginationLink[]; current_page; last_page; from; to; total }`, `className?` |
| `SectionHeading` | `title`, `subtitle?`, `action?` (ReactNode), `as?` |
| `EmptyState` | `title`, `description?`, `icon?`, `action?` |
| `Breadcrumbs` | `items: { title: string; href?: string }[]` |

Use `cn()` from `@/lib/utils`; no business calculations inside components.

Component behavior:

- `PriceDisplay` formats integer cents and shows the original price only when it exceeds the
  current price.
- `ConditionBadge` uses semantic status tones for NM/LP, MP/HP and DMG, with a neutral fallback;
  `RarityBadge` uses the gold semantic palette.
- `StockBadge` classifies zero or fewer as out of stock, positive quantities through the threshold
  as low stock, and larger quantities as in stock. Passing `threshold={null}` disables the low-stock
  state.
- `Pagination` consumes Laravel paginator `links` (whose URLs already preserve query strings),
  marks the active page accessibly and renders unavailable links as disabled text.
- `SectionHeading`, `EmptyState`, and `StoreBreadcrumbs` accept React content for secondary copy,
  actions, icons, and titles. Breadcrumb links are optional for the current page.

## No new dependencies

Everything uses Laravel 13, existing shadcn components, `intl`/`NumberFormatter`, and GD later.
If a dependency becomes necessary, stop and record an ADR first.

## Pitfalls

- `Inertia::flash('toast', ...)` is the existing toast mechanism (`use-flash-toast.ts`); keep the
  same shape for new controllers.
- Wayfinder files are generated at build/dev; run `npm run build` (or `npm run dev`) after adding
  named routes before TypeScript checks in CI.
- Do not cache `store` settings in a way that breaks tests (`RefreshDatabase` + cache array store is
  default in tests; still flush in seeder).

## Verification status

Frontend build, TypeScript, frontend lint, PHP lint, PHPStan, and the full test suite pass. Manual
light/dark contrast and browser regression review remain pending; see `TESTING.md`.
