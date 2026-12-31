import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import AddToCartButton from '@/components/store/add-to-cart-button';
import RarityBadge from '@/components/store/rarity-badge';
import StorefrontLayout from '@/layouts/storefront-layout';
import { formatAmount } from '@/lib/format';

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
                Search
                <input
                    value={values.q}
                    onChange={(event) => set('q', event.target.value)}
                    placeholder="Name, card or SKU"
                    className="mt-1 w-full rounded-lg border bg-background px-3 py-2"
                />
            </label>
            <Select
                label="Category"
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
                    Min price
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
                    Max price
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
                label="Availability"
                value={values.availability}
                options={{
                    all: 'All items',
                    in_stock: 'In stock',
                    out_of_stock: 'Out of stock',
                }}
                onChange={(value) => set('availability', value)}
            />
            <Select
                label="Condition"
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
                label="Rarity"
                value={values.rarity}
                options={Object.fromEntries(
                    facets.rarities.map((item) => [String(item.id), item.name]),
                )}
                onChange={(value) => set('rarity', value)}
            />
            <Select
                label="Language"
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
                label="Card set"
                value={values.card_set}
                options={Object.fromEntries(
                    facets.sets.map((item) => [String(item.id), item.name]),
                )}
                onChange={(value) => set('card_set', value)}
            />
            <Select
                label="Card type"
                value={values.card_type}
                options={facets.card_types}
                onChange={(value) => set('card_type', value)}
            />
            <Select
                label="Attribute"
                value={values.attribute}
                options={facets.attributes}
                onChange={(value) => set('attribute', value)}
            />
            <Select
                label="Monster type"
                value={values.monster_type}
                options={facets.monster_types}
                onChange={(value) => set('monster_type', value)}
            />
            <Select
                label="Edition"
                value={values.edition}
                options={facets.editions}
                onChange={(value) => set('edition', value)}
            />
            <Select
                label="Archetype"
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
                    Level from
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
                    Level to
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
                label="Sealed type"
                value={values.sealed_type}
                options={facets.sealed_types}
                onChange={(value) => set('sealed_type', value)}
            />
            <Select
                label="Accessory type"
                value={values.accessory_type}
                options={facets.accessory_types}
                onChange={(value) => set('accessory_type', value)}
            />
            <Select
                label="Deck format"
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
                Featured only
            </label>
            <div className="flex gap-2">
                <button className="flex-1 rounded-lg bg-primary px-3 py-2 text-sm font-medium text-primary-foreground">
                    Apply filters
                </button>
                <button
                    type="button"
                    onClick={clear}
                    className="rounded-lg border px-3 py-2 text-sm"
                >
                    Clear
                </button>
            </div>
        </form>
    );
    return (
        <StorefrontLayout>
            <Head title={meta.title}>
                <meta name="description" content={meta.description} />
                <link rel="canonical" href={window.location.href} />
                <meta property="og:title" content={meta.title} />
                <meta property="og:description" content={meta.description} />
            </Head>
            <main className="mx-auto max-w-7xl px-4 py-9 sm:px-6">
                <div className="mb-7 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p className="text-sm text-muted-foreground">
                            <Link href="/">Home</Link> / Shop
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold tracking-tight">
                            {title}
                        </h1>
                        <p className="mt-2 text-sm text-muted-foreground">
                            {products.total} items
                        </p>
                    </div>
                    <label className="text-sm">
                        Sort by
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
                            <option value="newest">Newest</option>
                            <option value="price_asc">
                                Price: low to high
                            </option>
                            <option value="price_desc">
                                Price: high to low
                            </option>
                            <option value="name_asc">Name: A to Z</option>
                            <option value="name_desc">Name: Z to A</option>
                            <option value="featured">Featured</option>
                            <option value="stock">In stock first</option>
                        </select>
                    </label>
                </div>
                <button
                    className="mb-4 rounded-lg border px-4 py-2 text-sm lg:hidden"
                    aria-expanded={mobileFilters}
                    onClick={() => setMobileFilters((value) => !value)}
                >
                    Filters
                </button>
                <div className="grid gap-6 lg:grid-cols-[240px_minmax(0,1fr)]">
                    <aside
                        className={`${mobileFilters ? 'block' : 'hidden'} rounded-2xl border bg-card p-4 lg:block`}
                    >
                        <h2 className="mb-4 font-semibold">Filter products</h2>
                        {filtersForm}
                    </aside>
                    <section>
                        {activeFilters.length > 0 && (
                            <div
                                className="mb-4 flex flex-wrap items-center gap-2"
                                aria-label="Active filters"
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
                                        {key.replaceAll('_', ' ')}: {value}{' '}
                                        <span aria-hidden="true">×</span>
                                    </button>
                                ))}
                                <button
                                    type="button"
                                    onClick={clear}
                                    className="text-xs text-primary underline"
                                >
                                    Clear all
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
                                                No image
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
                                                        'Printing details unavailable'}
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
                                                    ? `${product.stock_quantity} in stock`
                                                    : 'Out of stock'}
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
                                    No products match these filters
                                </h2>
                                <p className="mt-2 text-sm text-muted-foreground">
                                    Try changing or clearing a filter.
                                </p>
                                <button
                                    onClick={clear}
                                    className="mt-4 rounded-lg border px-4 py-2 text-sm"
                                >
                                    Clear filters
                                </button>
                            </div>
                        )}
                        <nav
                            aria-label="Pagination"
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
    return (
        <label className="block text-sm">
            {label}
            <select
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="mt-1 w-full rounded-lg border bg-background px-3 py-2"
            >
                <option value="">Any</option>
                {Object.entries(options).map(([key, name]) => (
                    <option key={key} value={key}>
                        {name}
                    </option>
                ))}
            </select>
        </label>
    );
}
