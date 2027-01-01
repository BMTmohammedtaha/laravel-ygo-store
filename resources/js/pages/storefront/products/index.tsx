import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import AddToCartButton from '@/components/store/add-to-cart-button';
import RarityBadge from '@/components/store/rarity-badge';
import StorefrontLayout from '@/layouts/storefront-layout';
import { formatAmount } from '@/lib/format';
import { useT } from '@/lib/i18n';

type Product = {
    id: number;
    ulid: string;
    name: string;
    type: string;
    price_cents: number;
    original_price_cents: number | null;
    stock_quantity: number;
    is_purchasable: boolean;
    availability: string;
    image_path: string | null;
    image_alt: string;
    url: string;
    card: { name: string; slug: string } | null;
    card_image_path: string | null;
    rarity: string | null;
    condition: string | null;
    set_name: string | null;
    set_code: string | null;
    card_number: string | null;
};
type PageData = {
    data: Product[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
    current_page: number;
    last_page: number;
};
type Facets = {
    categories: { id: number; name: string; parent_id: number | null }[];
    conditions: { id: number; name: string }[];
    rarities: { id: number; name: string }[];
    languages: { id: number; name: string }[];
    sets: { id: number; name: string }[];
    archetypes: { id: number; name: string }[];
    card_types: Record<string, string>;
    attributes: Record<string, string>;
    editions: Record<string, string>;
    sealed_types: Record<string, string>;
    monster_types: Record<string, string>;
    deck_formats: Record<string, string>;
    accessory_types: Record<string, string>;
};

export default function ProductsIndex({
    title,
    catalog,
    products,
    filters,
    facets,
    meta,
}: {
    title: string;
    catalog: string;
    products: PageData;
    filters: Record<string, string>;
    facets: Facets;
    meta: { title: string; description: string };
}) {
    const t = useT();
    const translatedTitle: Record<string, string> = {
        products: t('nav.products'),
        singles: t('nav.singles'),
        decks: t('nav.decks'),
        sets: t('nav.product_sets'),
        sealed: t('nav.sealed'),
        lots: t('nav.lots'),
        playmats: t('nav.playmats'),
        sleeves: t('nav.sleeves'),
        accessories: t('nav.accessories'),
    };
    const displayTitle = translatedTitle[catalog] ?? title;
    const [mobileFilters, setMobileFilters] = useState(false);
    const [values, setValues] = useState({
        q: filters.q ?? '',
        category: filters.category ?? '',
        min_price: filters.min_price ?? '',
        max_price: filters.max_price ?? '',
        availability: filters.availability ?? 'all',
        condition: filters.condition ?? '',
        rarity: filters.rarity ?? '',
        language: filters.language ?? '',
        edition: filters.edition ?? '',
        card_type: filters.card_type ?? '',
        attribute: filters.attribute ?? '',
        monster_type: filters.monster_type ?? '',
        level_min: filters.level_min ?? '',
        level_max: filters.level_max ?? '',
        archetype: filters.archetype ?? '',
        card_set: filters.card_set ?? '',
        sealed_type: filters.sealed_type ?? '',
        accessory_type: filters.accessory_type ?? '',
        deck_format: filters.deck_format ?? '',
        featured: filters.featured ?? '',
        sort: filters.sort ?? 'newest',
    });
    const set = (key: keyof typeof values, value: string) =>
        setValues((current) => ({ ...current, [key]: value }));
    const submit = (event: FormEvent) => {
        event.preventDefault();
        const query = Object.fromEntries(
            Object.entries(values).filter(
                ([, value]) => value !== '' && value !== 'all',
            ),
        );
        router.get(window.location.pathname, query, {
            preserveState: true,
            preserveScroll: true,
        });
    };
    const clear = () => {
        setValues({
            q: '',
            category: '',
            min_price: '',
            max_price: '',
            availability: 'all',
            condition: '',
            rarity: '',
            language: '',
            edition: '',
            card_type: '',
            attribute: '',
            monster_type: '',
            level_min: '',
            level_max: '',
            archetype: '',
            card_set: '',
            sealed_type: '',
            accessory_type: '',
            deck_format: '',
            featured: '',
            sort: 'newest',
        });
        router.get(window.location.pathname, {}, { preserveState: true });
    };
    const activeFilters = Object.entries(values).filter(
        ([key, value]) =>
            value !== '' &&
            key !== 'sort' &&
            !(key === 'availability' && value === 'all'),
    );
    const removeFilter = (key: keyof typeof values) => {
        const next = { ...values, [key]: key === 'availability' ? 'all' : '' };
        setValues(next);
        router.get(
            window.location.pathname,
            Object.fromEntries(
                Object.entries(next).filter(
                    ([, value]) =>
                        value !== '' && value !== 'all' && value !== 'newest',
                ),
            ),
            { preserveState: true, preserveScroll: true },
        );
    };
    const filtersForm = (
        <form onSubmit={submit} className="space-y-4">
            <label className="block text-sm">
                {t('catalog.search')}
                <input
                    value={values.q}
                    onChange={(event) => set('q', event.target.value)}
                    placeholder={t('catalog.search_placeholder')}
                    className="mt-1 w-full rounded-lg border bg-background px-3 py-2"
                />
            </label>
            <Select
                label={t('catalog.category')}
                value={values.category}
                options={Object.fromEntries(
                    facets.categories.map((item) => [
                        String(item.id),
                        `${item.parent_id ? '↳ ' : ''}${item.name}`,
                    ]),
                )}
                onChange={(value) => set('category', value)}
            />
            <div className="grid grid-cols-2 gap-2">
                <label className="text-sm">
                    {t('catalog.min_price')}
                    <input
                        type="number"
                        min="0"
                        step="0.01"
                        value={values.min_price}
                        onChange={(event) =>
                            set('min_price', event.target.value)
                        }
                        className="mt-1 w-full rounded-lg border bg-background px-2 py-2"
                    />
                </label>
                <label className="text-sm">
                    {t('catalog.max_price')}
                    <input
                        type="number"
                        min="0"
                        step="0.01"
                        value={values.max_price}
                        onChange={(event) =>
                            set('max_price', event.target.value)
                        }
                        className="mt-1 w-full rounded-lg border bg-background px-2 py-2"
                    />
                </label>
            </div>
            <Select
                label={t('catalog.availability')}
                value={values.availability}
                options={{
                    all: t('catalog.all_items'),
                    in_stock: t('catalog.in_stock'),
                    out_of_stock: t('catalog.out_of_stock'),
                }}
                onChange={(value) => set('availability', value)}
            />
            <Select
                label={t('catalog.condition')}
                value={values.condition}
                options={Object.fromEntries(
                    facets.conditions.map((item) => [
                        String(item.id),
                        item.name,
                    ]),
                )}
                onChange={(value) => set('condition', value)}
            />
            <Select
                label={t('catalog.rarity')}
                value={values.rarity}
                options={Object.fromEntries(
                    facets.rarities.map((item) => [String(item.id), item.name]),
                )}
                onChange={(value) => set('rarity', value)}
            />
            <Select
                label={t('catalog.language')}
                value={values.language}
                options={Object.fromEntries(
                    facets.languages.map((item) => [
                        String(item.id),
                        item.name,
                    ]),
                )}
                onChange={(value) => set('language', value)}
            />
            <Select
                label={t('catalog.card_set')}
                value={values.card_set}
                options={Object.fromEntries(
                    facets.sets.map((item) => [String(item.id), item.name]),
                )}
                onChange={(value) => set('card_set', value)}
            />
            <Select
                label={t('catalog.card_type')}
                value={values.card_type}
                options={facets.card_types}
                onChange={(value) => set('card_type', value)}
            />
            <Select
                label={t('catalog.attribute')}
                value={values.attribute}
                options={facets.attributes}
                onChange={(value) => set('attribute', value)}
            />
            <Select
                label={t('catalog.monster_type')}
                value={values.monster_type}
                options={facets.monster_types}
                onChange={(value) => set('monster_type', value)}
            />
            <Select
                label={t('catalog.edition')}
                value={values.edition}
                options={facets.editions}
                onChange={(value) => set('edition', value)}
            />
            <Select
                label={t('catalog.archetype')}
                value={values.archetype}
                options={Object.fromEntries(
                    facets.archetypes.map((item) => [
                        String(item.id),
                        item.name,
                    ]),
                )}
                onChange={(value) => set('archetype', value)}
            />
            <div className="grid grid-cols-2 gap-2">
                <label className="text-sm">
                    {t('catalog.level_from')}
                    <input
                        type="number"
                        min="0"
                        value={values.level_min}
                        onChange={(event) =>
                            set('level_min', event.target.value)
                        }
                        className="mt-1 w-full rounded-lg border bg-background px-2 py-2"
                    />
                </label>
                <label className="text-sm">
                    {t('catalog.level_to')}
                    <input
                        type="number"
                        min="0"
                        value={values.level_max}
                        onChange={(event) =>
                            set('level_max', event.target.value)
                        }
                        className="mt-1 w-full rounded-lg border bg-background px-2 py-2"
                    />
                </label>
            </div>
            <Select
                label={t('catalog.sealed_type')}
                value={values.sealed_type}
                options={facets.sealed_types}
                onChange={(value) => set('sealed_type', value)}
            />
            <Select
                label={t('catalog.accessory_type')}
                value={values.accessory_type}
                options={facets.accessory_types}
                onChange={(value) => set('accessory_type', value)}
            />
            <Select
                label={t('catalog.deck_format')}
                value={values.deck_format}
                options={facets.deck_formats}
                onChange={(value) => set('deck_format', value)}
            />
            <label className="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    checked={values.featured === '1'}
                    onChange={(event) =>
                        set('featured', event.target.checked ? '1' : '')
                    }
                />{' '}
                {t('catalog.featured_only')}
            </label>
            <div className="flex gap-2">
                <button className="flex-1 rounded-lg bg-primary px-3 py-2 text-sm font-medium text-primary-foreground">
                    {t('catalog.apply_filters')}
                </button>
                <button
                    type="button"
                    onClick={clear}
                    className="rounded-lg border px-3 py-2 text-sm"
                >
                    {t('catalog.clear')}
                </button>
            </div>
        </form>
    );
    return (
        <StorefrontLayout>
            <Head title={displayTitle}>
                <meta name="description" content={meta.description} />
                <link rel="canonical" href={window.location.href} />
                <meta property="og:title" content={displayTitle} />
                <meta property="og:description" content={meta.description} />
            </Head>
            <main className="mx-auto max-w-7xl px-4 py-9 sm:px-6">
                <div className="mb-7 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p className="text-sm text-muted-foreground">
                            <Link href="/">{t('public.home')}</Link> /{' '}
                            {t('public.shop')}
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold tracking-tight">
                            {displayTitle}
                        </h1>
                        <p className="mt-2 text-sm text-muted-foreground">
                            {t('public.items_count', { count: products.total })}
                        </p>
                    </div>
                    <label className="text-sm">
                        {t('catalog.sort_by')}
                        <select
                            value={values.sort}
                            onChange={(event) => {
                                set('sort', event.target.value);
                                router.get(
                                    window.location.pathname,
                                    { ...filters, sort: event.target.value },
                                    { preserveState: true },
                                );
                            }}
                            className="ml-2 rounded-lg border bg-background px-3 py-2"
                        >
                            <option value="newest">
                                {t('catalog.newest')}
                            </option>
                            <option value="price_asc">
                                {t('catalog.price_low_high')}
                            </option>
                            <option value="price_desc">
                                {t('catalog.price_high_low')}
                            </option>
                            <option value="name_asc">
                                {t('catalog.name_az')}
                            </option>
                            <option value="name_desc">
                                {t('catalog.name_za')}
                            </option>
                            <option value="featured">
                                {t('catalog.featured')}
                            </option>
                            <option value="stock">
                                {t('catalog.in_stock_first')}
                            </option>
                        </select>
                    </label>
                </div>
                <button
                    className="mb-4 rounded-lg border px-4 py-2 text-sm lg:hidden"
                    aria-expanded={mobileFilters}
                    onClick={() => setMobileFilters((value) => !value)}
                >
                    {t('catalog.filters')}
                </button>
                <div className="grid gap-6 lg:grid-cols-[240px_minmax(0,1fr)]">
                    <aside
                        className={`${mobileFilters ? 'block' : 'hidden'} rounded-2xl border bg-card p-4 lg:block`}
                    >
                        <h2 className="mb-4 font-semibold">
                            {t('catalog.filter_products')}
                        </h2>
                        {filtersForm}
                    </aside>
                    <section>
                        {activeFilters.length > 0 && (
                            <div
                                className="mb-4 flex flex-wrap items-center gap-2"
                                aria-label={t('catalog.active_filters')}
                            >
                                {activeFilters.map(([key, value]) => (
                                    <button
                                        key={key}
                                        type="button"
                                        onClick={() =>
                                            removeFilter(
                                                key as keyof typeof values,
                                            )
                                        }
                                        className="rounded-full border bg-muted/40 px-3 py-1.5 text-xs hover:bg-muted"
                                    >
                                        {filterLabel(key, t)}: {value}{' '}
                                        <span aria-hidden="true">×</span>
                                    </button>
                                ))}
                                <button
                                    type="button"
                                    onClick={clear}
                                    className="text-xs text-primary underline"
                                >
                                    {t('catalog.clear_all')}
                                </button>
                            </div>
                        )}
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                            {products.data.map((product) => (
                                <article
                                    key={product.id}
                                    className="group overflow-hidden rounded-2xl border bg-card transition hover:-translate-y-0.5 hover:shadow-lg"
                                >
                                    <Link href={product.url} className="block">
                                        {(
                                            catalog === 'singles'
                                                ? product.card_image_path
                                                : product.image_path
                                        ) ? (
                                            <img
                                                src={`/storage/${catalog === 'singles' ? product.card_image_path : product.image_path}`}
                                                alt={
                                                    catalog === 'singles' &&
                                                    product.card
                                                        ? product.card.name
                                                        : product.image_alt
                                                }
                                                className={`w-full bg-muted ${catalog === 'singles' ? 'aspect-[3/4] object-contain' : 'aspect-square object-cover'}`}
                                            />
                                        ) : (
                                            <div
                                                className={`flex items-center justify-center bg-gradient-to-br from-muted to-muted/30 text-xs text-muted-foreground ${catalog === 'singles' ? 'aspect-[3/4]' : 'aspect-square'}`}
                                            >
                                                {t('public.no_image')}
                                            </div>
                                        )}
                                        <div className="p-3 sm:p-4">
                                            <p className="line-clamp-2 min-h-10 text-sm font-medium group-hover:text-primary">
                                                {catalog === 'singles'
                                                    ? (product.card?.name ??
                                                      product.name)
                                                    : product.name}
                                            </p>
                                            {catalog === 'singles' && (
                                                <p className="mt-1 line-clamp-2 text-xs text-muted-foreground">
                                                    {[
                                                        product.set_code,
                                                        product.card_number,
                                                    ]
                                                        .filter(Boolean)
                                                        .join(' · ') ||
                                                        t(
                                                            'public.printing_unavailable',
                                                        )}
                                                </p>
                                            )}
                                            {catalog !== 'singles' &&
                                                product.card && (
                                                    <p className="mt-1 truncate text-xs text-muted-foreground">
                                                        {product.card.name}
                                                    </p>
                                                )}
                                            <p className="mt-3 font-semibold">
                                                DA{' '}
                                                {formatAmount(
                                                    product.price_cents / 100,
                                                )}
                                            </p>
                                            <p
                                                className={`mt-1 text-xs ${product.stock_quantity > 0 ? 'text-emerald-700' : 'text-muted-foreground'}`}
                                            >
                                                {product.stock_quantity > 0
                                                    ? t(
                                                          'catalog.quantity_in_stock',
                                                          {
                                                              count: product.stock_quantity,
                                                          },
                                                      )
                                                    : t('catalog.out_of_stock')}
                                            </p>
                                            {(product.condition ||
                                                product.rarity) && (
                                                <div className="mt-1 flex items-center justify-between gap-2 text-xs text-muted-foreground">
                                                    <span>
                                                        {product.condition}
                                                    </span>
                                                    <RarityBadge
                                                        rarity={product.rarity}
                                                        className="size-7"
                                                    />
                                                </div>
                                            )}
                                        </div>
                                    </Link>
                                    <div className="px-3 pb-3 sm:px-4 sm:pb-4">
                                        <AddToCartButton
                                            product={product}
                                            compact
                                        />
                                    </div>
                                </article>
                            ))}
                        </div>
                        {products.data.length === 0 && (
                            <div className="rounded-2xl border border-dashed p-12 text-center">
                                <h2 className="font-semibold">
                                    {t('catalog.no_products')}
                                </h2>
                                <p className="mt-2 text-sm text-muted-foreground">
                                    {t('catalog.change_filter_hint')}
                                </p>
                                <button
                                    onClick={clear}
                                    className="mt-4 rounded-lg border px-4 py-2 text-sm"
                                >
                                    {t('catalog.clear_filters')}
                                </button>
                            </div>
                        )}
                        <nav
                            aria-label={t('common.pagination')}
                            className="mt-8 flex flex-wrap justify-center gap-2"
                        >
                            {products.links.map((link, index) =>
                                link.url ? (
                                    <Link
                                        key={index}
                                        href={link.url}
                                        preserveScroll
                                        className={`rounded-lg border px-3 py-2 text-sm ${link.active ? 'bg-primary text-primary-foreground' : ''}`}
                                        dangerouslySetInnerHTML={{
                                            __html: link.label,
                                        }}
                                    />
                                ) : (
                                    <span
                                        key={index}
                                        className="rounded-lg border px-3 py-2 text-sm text-muted-foreground"
                                        dangerouslySetInnerHTML={{
                                            __html: link.label,
                                        }}
                                    />
                                ),
                            )}
                        </nav>
                    </section>
                </div>
            </main>
        </StorefrontLayout>
    );
}

function Select({
    label,
    value,
    options,
    onChange,
}: {
    label: string;
    value: string;
    options: Record<string, string>;
    onChange: (value: string) => void;
}) {
    const t = useT();
    return (
        <label className="block text-sm">
            {label}
            <select
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="mt-1 w-full rounded-lg border bg-background px-3 py-2"
            >
                <option value="">{t('catalog.any')}</option>
                {Object.entries(options).map(([key, name]) => (
                    <option key={key} value={key}>
                        {name}
                    </option>
                ))}
            </select>
        </label>
    );
}

function filterLabel(key: string, t: ReturnType<typeof useT>): string {
    const labels: Record<string, string> = {
        q: t('catalog.search'),
        category: t('catalog.category'),
        min_price: t('catalog.min_price'),
        max_price: t('catalog.max_price'),
        availability: t('catalog.availability'),
        condition: t('catalog.condition'),
        rarity: t('catalog.rarity'),
        language: t('catalog.language'),
        edition: t('catalog.edition'),
        card_type: t('catalog.card_type'),
        attribute: t('catalog.attribute'),
        monster_type: t('catalog.monster_type'),
        level_min: t('catalog.level_from'),
        level_max: t('catalog.level_to'),
        archetype: t('catalog.archetype'),
        card_set: t('catalog.card_set'),
        sealed_type: t('catalog.sealed_type'),
        accessory_type: t('catalog.accessory_type'),
        deck_format: t('catalog.deck_format'),
        featured: t('catalog.featured_only'),
    };
    return labels[key] ?? key.replaceAll('_', ' ');
}
