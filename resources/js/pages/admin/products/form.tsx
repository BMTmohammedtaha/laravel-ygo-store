import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import RarityBadge from '@/components/store/rarity-badge';
import ConfirmDialog from '@/components/confirm-dialog';

type Option = {
    id: number;
    name: string;
    code?: string;
    abbreviation?: string;
};
type Printing = { id: number; label: string; card_id: number };
type YgoPrinting = {
    set_code: string;
    set_name: string;
    rarity: string;
    rarity_code: string;
};
type YgoResult = {
    id: number;
    name: string;
    type: string;
    archetype: string | null;
    local_card_exists: boolean;
    local_listings: {
        set_code: string;
        set_name: string;
        rarity: string;
        language: string;
        edition: string;
        conditions: string[];
    }[];
    printings: YgoPrinting[];
};
type StageArtwork = {
    key: string;
    provider_artwork_id: number | null;
    source_url: string;
    path: string;
    thumb_path: string | null;
    is_primary: boolean;
};
type YgoStage = {
    token: string;
    name: string;
    description: string;
    image_path: string | null;
    image_thumb_path: string | null;
    image_source_url: string | null;
    artworks: StageArtwork[];
    selected_artwork_key: string | null;
    local_card_exists: boolean;
    local_listings: YgoResult['local_listings'];
    printing: {
        set_code: string;
        set_name: string;
        rarity: string;
        language: string;
        edition: string;
    };
};
type ProductData = {
    id: number;
    ulid: string;
    type: string;
    name: string;
    slug: string;
    sku: string;
    category_id: number | null;
    owner_id: number | null;
    short_description: string | null;
    description: string | null;
    price_cents: number;
    original_price_cents: number | null;
    stock_quantity: number;
    low_stock_threshold: number | null;
    status: string;
    release_date: string | null;
    is_featured: boolean;
    weight_grams: number | string | null;
    meta_title: string | null;
    meta_description: string | null;
    detail: Record<string, string | number | boolean | null>;
    deck_cards: DeckRow[];
    lot_items: LotRow[];
    images: ImageRow[];
    card_artworks?: CardArtworkRow[];
};
type CardArtworkRow = {
    id: number;
    path: string;
    thumb_path: string | null;
    source_url: string | null;
    is_primary: boolean;
};
type DeckRow = {
    card_id: number;
    card_printing_id: number | null;
    zone: string;
    quantity: number;
};
type LotRow = { card_id: number | null; description: string; quantity: number };
type ImageRow = {
    id: number;
    path: string;
    thumb_path: string | null;
    alt: string | null;
    sort_order: number;
    is_primary: boolean;
};
type ProductForm = {
    type: string;
    name: string;
    slug: string;
    sku: string;
    category_id: number | '';
    owner_id: number | '';
    short_description: string;
    description: string;
    price: string;
    original_price: string;
    initial_stock: number;
    low_stock_threshold: number | '';
    status: string;
    release_date: string;
    is_featured: boolean;
    weight_grams: number | string;
    meta_title: string;
    meta_description: string;
    detail: Record<string, string | number | boolean | null>;
    deck_cards: DeckRow[];
    lot_items: LotRow[];
    images: File[];
    product_image_url: string;
};
type Props = {
    mode: 'create' | 'edit';
    product: ProductData | null;
    types: Record<string, string>;
    statuses: Record<string, string>;
    categories: Option[];
    owners: { id: number; name: string; email: string }[];
    is_platform_admin: boolean;
    printings: Printing[];
    conditions: Option[];
    sets: Option[];
    languages: Option[];
    archetypes: Option[];
    editions: Record<string, string>;
};

const emptyForm: ProductForm = {
    type: 'single',
    name: '',
    slug: '',
    sku: '',
    category_id: '',
    owner_id: '',
    short_description: '',
    description: '',
    price: '50.00',
    original_price: '',
    initial_stock: 0,
    low_stock_threshold: '',
    status: 'draft',
    release_date: '',
    is_featured: false,
    weight_grams: '1.65',
    meta_title: '',
    meta_description: '',
    detail: {},
    deck_cards: [],
    lot_items: [],
    images: [],
    product_image_url: '',
};

export default function ProductFormPage(props: Props) {
    const product = props.product;
    const archetypeNameError = (
        formErrors: Record<string, string | undefined>,
    ) => formErrors['detail.new_archetype_name'];
    const form = useForm<ProductForm>(
        product
            ? {
                  ...emptyForm,
                  type: product.type,
                  name: product.name,
                  slug: product.slug,
                  sku: product.sku,
                  category_id: product.category_id ?? '',
                  owner_id: product.owner_id ?? '',
                  short_description: product.short_description ?? '',
                  description: product.description ?? '',
                  price: (product.price_cents / 100).toFixed(2),
                  original_price:
                      product.original_price_cents === null
                          ? ''
                          : (product.original_price_cents / 100).toFixed(2),
                  initial_stock: 0,
                  low_stock_threshold: product.low_stock_threshold ?? '',
                  status: product.status,
                  release_date: product.release_date ?? '',
                  is_featured: product.is_featured,
                  weight_grams: product.weight_grams ?? '',
                  meta_title: product.meta_title ?? '',
                  meta_description: product.meta_description ?? '',
                  detail:
                      props.is_platform_admin &&
                      (product.card_artworks?.length ?? 0) > 0
                          ? {
                                ...product.detail,
                                card_artwork_id:
                                    product.card_artworks?.find(
                                        (artwork) => artwork.is_primary,
                                    )?.id ?? null,
                            }
                          : product.detail,
                  deck_cards: product.deck_cards,
                  lot_items: product.lot_items,
              }
            : emptyForm,
    );
    const [files, setFiles] = useState<File[]>([]);
    const [cardImageFile, setCardImageFile] = useState<File | null>(null);
    const [deleteImage, setDeleteImage] = useState<ImageRow | null>(null);
    const [identifierLoading, setIdentifierLoading] = useState<
        'sku' | 'slug' | null
    >(null);
    const [identifierError, setIdentifierError] = useState('');
    const [ygoMode, setYgoMode] = useState<'name' | 'code' | 'id'>('code');
    const [ygoQuery, setYgoQuery] = useState('');
    const [ygoResults, setYgoResults] = useState<YgoResult[]>([]);
    const [ygoLoading, setYgoLoading] = useState(false);
    const [ygoError, setYgoError] = useState('');
    const [ygoStage, setYgoStage] = useState<YgoStage | null>(null);
    const [ygoPrintCode, setYgoPrintCode] = useState<Record<number, string>>(
        {},
    );
    const [ygoLanguageId, setYgoLanguageId] = useState<number | ''>(
        props.languages.find(
            (language) => language.code?.toLowerCase() === 'en',
        )?.id ?? '',
    );
    const [ygoEdition, setYgoEdition] = useState('unlimited');
    const newArchetypeError = archetypeNameError(
        form.errors as Record<string, string | undefined>,
    );
    const selectedStageArtwork =
        ygoStage?.artworks.find(
            (artwork) =>
                artwork.key === form.data.detail.ygoprodeck_artwork_key,
        ) ??
        ygoStage?.artworks.find((artwork) => artwork.is_primary) ??
        ygoStage?.artworks[0];
    const stagePreviewPath = selectedStageArtwork
        ? selectedStageArtwork.thumb_path || selectedStageArtwork.path
        : ygoStage?.image_thumb_path || ygoStage?.image_path;
    const updateDetail = (
        key: string,
        value: string | number | boolean | null,
    ) => form.setData('detail', { ...form.data.detail, [key]: value });
    const generateIdentifier = async (kind: 'sku' | 'slug') => {
        setIdentifierLoading(kind);
        setIdentifierError('');
        try {
            const url =
                kind === 'sku'
                    ? '/admin/products/generate-sku'
                    : `/admin/products/generate-slug?${new URLSearchParams({ name: form.data.name })}`;
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
            });
            const payload = (await response.json()) as {
                sku?: string;
                slug?: string;
                message?: string;
                errors?: Record<string, string[]>;
            };
            if (!response.ok) {
                const validationMessage = Object.values(payload.errors ?? {})
                    .flat()
                    .join(' ');
                throw new Error(
                    payload.message ??
                        validationMessage ??
                        'Could not generate this value.',
                );
            }
            form.setData(
                kind,
                kind === 'sku' ? (payload.sku ?? '') : (payload.slug ?? ''),
            );
        } catch (error) {
            setIdentifierError(
                error instanceof Error
                    ? error.message
                    : 'Could not generate this value.',
            );
        } finally {
            setIdentifierLoading(null);
        }
    };
    const searchYgoProDeck = async () => {
        setYgoLoading(true);
        setYgoError('');
        setYgoStage(null);
        setYgoResults([]);
        form.setData('detail', {
            ...form.data.detail,
            ygoprodeck_token: null,
            ygoprodeck_artwork_key: null,
            card_artwork_id: null,
            card_printing_id: null,
        });
        try {
            const params = new URLSearchParams({
                mode: ygoMode,
                q: ygoQuery.trim(),
            });
            const response = await fetch(
                `/admin/products/ygoprodeck/search?${params}`,
                {
                    headers: { Accept: 'application/json' },
                },
            );
            const payload = (await response.json()) as {
                data?: YgoResult[];
                message?: string;
            };
            if (!response.ok)
                throw new Error(payload.message ?? 'Card search failed.');
            setYgoResults(payload.data ?? []);
            setYgoPrintCode(
                Object.fromEntries(
                    (payload.data ?? []).map((item) => [
                        item.id,
                        item.printings[0]?.set_code ?? '',
                    ]),
                ),
            );
            if ((payload.data ?? []).length === 0)
                setYgoError('No matching cards found.');
        } catch (error) {
            setYgoError(
                error instanceof Error ? error.message : 'Card search failed.',
            );
        } finally {
            setYgoLoading(false);
        }
    };
    const stageYgoCard = async (result: YgoResult) => {
        const providerSetCode = ygoPrintCode[result.id] ?? '';
        const providerPrinting = result.printings.find(
            (printing) => printing.set_code === providerSetCode,
        );
        if (!providerPrinting || ygoLanguageId === '') {
            setYgoError(
                'Choose a printing and language before selecting this card.',
            );
            return;
        }
        const inputLanguage =
            ygoMode === 'code'
                ? ygoQuery
                      .trim()
                      .toUpperCase()
                      .match(
                          /^[A-Z0-9]+-(EN|FR|DE|IT|PT|ES|JA|KO)[A-Z0-9]+$/,
                      )?.[1]
                : undefined;
        const language =
            (inputLanguage
                ? props.languages.find(
                      (item) => item.code?.toUpperCase() === inputLanguage,
                  )
                : props.languages.find((item) => item.id === ygoLanguageId)) ??
            props.languages.find((item) => item.id === ygoLanguageId);
        if (!language) {
            setYgoError(
                'The requested language is not configured in the store.',
            );
            return;
        }
        setYgoLanguageId(language.id);
        const parts = providerSetCode
            .toUpperCase()
            .match(/^([A-Z0-9]+)-(?:(EN|FR|DE|IT|PT|ES|JA|KO))?([A-Z0-9]+)$/);
        if (!parts) {
            setYgoError('This printing code cannot be mapped safely.');
            return;
        }
        const localSetCode = `${parts[1]}-${language.code?.toUpperCase() ?? 'EN'}${parts[3]}`;
        const xsrf = document.cookie
            .split('; ')
            .find((item) => item.startsWith('XSRF-TOKEN='))
            ?.slice('XSRF-TOKEN='.length);
        setYgoLoading(true);
        setYgoError('');
        try {
            const response = await fetch('/admin/products/ygoprodeck/stage', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    ...(xsrf
                        ? { 'X-XSRF-TOKEN': decodeURIComponent(xsrf) }
                        : {}),
                },
                body: JSON.stringify({
                    card_id: result.id,
                    provider_set_code: providerSetCode,
                    local_set_code: localSetCode,
                    language_id: language.id,
                    edition: ygoEdition,
                }),
            });
            const payload = (await response.json()) as {
                data?: YgoStage;
                message?: string;
                errors?: Record<string, string[]>;
            };
            const validationMessage = Object.values(payload.errors ?? {})
                .flat()
                .join(' ');
            if (!response.ok || !payload.data)
                throw new Error(
                    payload.message ||
                        validationMessage ||
                        'Could not stage this card.',
                );
            setYgoStage(payload.data);
            form.setData('name', payload.data.name);
            form.setData('description', payload.data.description);
            form.setData('detail', {
                ...form.data.detail,
                ygoprodeck_token: payload.data.token,
                ygoprodeck_artwork_key: payload.data.selected_artwork_key,
                card_artwork_id: null,
                card_printing_id: null,
                condition_id:
                    form.data.detail.condition_id ??
                    props.conditions[0]?.id ??
                    null,
                language_id: language.id,
                edition: ygoEdition,
                archetype_id: null,
                new_archetype_name: '',
            });
        } catch (error) {
            setYgoError(
                error instanceof Error
                    ? error.message
                    : 'Could not stage this card.',
            );
        } finally {
            setYgoLoading(false);
        }
    };
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => {
            const payload = {
                ...data,
                images: files,
                card_image: cardImageFile,
            };
            if (props.is_platform_admin) return payload;

            const staffPayload = { ...payload };
            Reflect.deleteProperty(staffPayload, 'owner_id');
            return staffPayload;
        });
        if (props.mode === 'create')
            form.post('/admin/products', { forceFormData: true });
        else
            form.put(`/admin/products/${product?.ulid}`, {
                forceFormData: true,
            });
    };
    const field = (
        name: keyof ProductForm,
        label: string,
        type = 'text',
        required = false,
    ) => (
        <label className="block text-sm font-medium">
            {label}
            {required && <span aria-hidden="true"> *</span>}
            <input
                required={required}
                type={type}
                step={
                    name === 'weight_grams'
                        ? '0.01'
                        : type === 'number'
                          ? 'any'
                          : undefined
                }
                value={(() => {
                    const value = form.data[name];
                    return typeof value === 'string' ||
                        typeof value === 'number'
                        ? String(value)
                        : '';
                })()}
                onChange={(event) =>
                    form.setData(
                        name,
                        type === 'checkbox'
                            ? (event.target.checked as never)
                            : (event.target.value as never),
                    )
                }
                className="mt-1 block w-full rounded-md border bg-background px-3 py-2 font-normal"
            />
            {form.errors[name] && (
                <span className="mt-1 block text-xs text-destructive">
                    {String(form.errors[name])}
                </span>
            )}
        </label>
    );

    return (
        <>
            <Head
                title={
                    props.mode === 'create'
                        ? 'Add product'
                        : `Edit ${product?.name}`
                }
            />
            <main className="mx-auto w-full max-w-5xl space-y-6">
                <div>
                    <Link
                        href="/admin/products"
                        className="text-sm text-muted-foreground hover:underline"
                    >
                        ← Products
                    </Link>
                    <h1 className="mt-2 text-2xl font-semibold">
                        {props.mode === 'create'
                            ? 'Add product'
                            : 'Edit product'}
                    </h1>
                    {props.mode === 'create' && (
                        <Link
                            href="/admin/products/bulk-create"
                            className="inline-flex items-center gap-2 rounded-md border bg-background px-3 py-1.5 text-sm font-medium transition-colors hover:bg-muted"
                        >
                            Bulk create
                        </Link>
                    )}
                </div>
                <form onSubmit={submit} className="space-y-6">
                    <section className="space-y-4 rounded-lg border p-5">
                        <h2 className="font-semibold">Listing details</h2>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <label className="text-sm font-medium">
                                Product type
                                <select
                                    disabled={props.mode === 'edit'}
                                    value={form.data.type}
                                    onChange={(event) => {
                                        const nextType = event.target.value;
                                        form.setData('type', nextType);
                                        if (
                                            nextType === 'single' &&
                                            form.data.weight_grams === ''
                                        ) {
                                            form.setData(
                                                'weight_grams',
                                                '1.65',
                                            );
                                        } else if (
                                            form.data.type === 'single' &&
                                            form.data.weight_grams === '1.65'
                                        ) {
                                            form.setData('weight_grams', '');
                                        }
                                        setYgoStage(null);
                                        form.setData('detail', {
                                            ...form.data.detail,
                                            ygoprodeck_token: null,
                                            ygoprodeck_artwork_key: null,
                                            card_artwork_id: null,
                                            card_printing_id: null,
                                        });
                                    }}
                                    className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
                                >
                                    {Object.entries(props.types).map(
                                        ([value, label]) => (
                                            <option key={value} value={value}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </select>
                            </label>
                            {field('name', 'Name', 'text', true)}
                            {props.mode === 'create' ? (
                                <div className="space-y-1">
                                    <label className="block text-sm font-medium">
                                        SKU <span aria-hidden="true">*</span>
                                        <span className="mt-1 flex gap-2 font-normal">
                                            <input
                                                required
                                                value={form.data.sku}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'sku',
                                                        event.target.value,
                                                    )
                                                }
                                                className="min-w-0 flex-1 rounded-md border bg-background px-3 py-2"
                                            />
                                            <button
                                                type="button"
                                                disabled={
                                                    identifierLoading !== null
                                                }
                                                onClick={() =>
                                                    void generateIdentifier(
                                                        'sku',
                                                    )
                                                }
                                                className="rounded-md border px-3 py-2 text-sm disabled:opacity-50"
                                            >
                                                {identifierLoading === 'sku'
                                                    ? 'Generating…'
                                                    : 'Generate'}
                                            </button>
                                        </span>
                                    </label>
                                    {form.errors.sku && (
                                        <span className="block text-xs text-destructive">
                                            {form.errors.sku}
                                        </span>
                                    )}
                                </div>
                            ) : (
                                field('sku', 'SKU', 'text', true)
                            )}
                            {props.mode === 'create' ? (
                                <div className="space-y-1">
                                    <label className="block text-sm font-medium">
                                        Slug
                                        <span className="mt-1 flex gap-2 font-normal">
                                            <input
                                                value={form.data.slug}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'slug',
                                                        event.target.value,
                                                    )
                                                }
                                                className="min-w-0 flex-1 rounded-md border bg-background px-3 py-2"
                                            />
                                            <button
                                                type="button"
                                                disabled={
                                                    identifierLoading !== null
                                                }
                                                onClick={() =>
                                                    void generateIdentifier(
                                                        'slug',
                                                    )
                                                }
                                                className="rounded-md border px-3 py-2 text-sm disabled:opacity-50"
                                            >
                                                {identifierLoading === 'slug'
                                                    ? 'Generating…'
                                                    : 'Generate from name'}
                                            </button>
                                        </span>
                                    </label>
                                    {form.errors.slug && (
                                        <span className="block text-xs text-destructive">
                                            {form.errors.slug}
                                        </span>
                                    )}
                                </div>
                            ) : (
                                field('slug', 'Slug')
                            )}
                            {identifierError && (
                                <p
                                    role="alert"
                                    className="text-sm text-destructive sm:col-span-2"
                                >
                                    {identifierError}
                                </p>
                            )}
                            <label className="text-sm font-medium">
                                Category
                                <select
                                    value={form.data.category_id}
                                    onChange={(event) =>
                                        form.setData(
                                            'category_id',
                                            event.target.value
                                                ? Number(event.target.value)
                                                : '',
                                        )
                                    }
                                    className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
                                >
                                    <option value="">No category</option>
                                    {props.categories.map((item) => (
                                        <option key={item.id} value={item.id}>
                                            {item.name}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            {props.is_platform_admin ? (
                                <label className="text-sm font-medium">
                                    Product owner
                                    <select
                                        value={form.data.owner_id}
                                        onChange={(event) =>
                                            form.setData(
                                                'owner_id',
                                                event.target.value
                                                    ? Number(event.target.value)
                                                    : '',
                                            )
                                        }
                                        className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
                                    >
                                        <option value="">Platform admin</option>
                                        {props.owners.map((owner) => (
                                            <option
                                                key={owner.id}
                                                value={owner.id}
                                            >
                                                {owner.name} ({owner.email})
                                            </option>
                                        ))}
                                    </select>
                                    {form.errors.owner_id && (
                                        <span className="mt-1 block text-xs text-destructive">
                                            {form.errors.owner_id}
                                        </span>
                                    )}
                                </label>
                            ) : (
                                <p className="self-end text-sm text-muted-foreground">
                                    You will own this product.
                                </p>
                            )}
                            {field('price', 'Price (DA)', 'number', true)}
                            {field(
                                'original_price',
                                'Original price',
                                'number',
                            )}
                            {props.mode === 'create' ? (
                                field(
                                    'initial_stock',
                                    'Initial stock',
                                    'number',
                                )
                            ) : (
                                <p className="self-end text-sm text-muted-foreground">
                                    Current stock: {product?.stock_quantity}.
                                    Adjust stock from the product detail page.
                                </p>
                            )}
                            {field(
                                'low_stock_threshold',
                                'Low stock threshold',
                                'number',
                            )}
                            {field('weight_grams', 'Weight in grams', 'number')}
                            <label className="text-sm font-medium">
                                Release date
                                <input
                                    type="date"
                                    value={form.data.release_date}
                                    onChange={(event) =>
                                        form.setData(
                                            'release_date',
                                            event.target.value,
                                        )
                                    }
                                    className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
                                />
                            </label>
                            <label className="text-sm font-medium">
                                Status
                                <select
                                    value={form.data.status}
                                    onChange={(event) =>
                                        form.setData(
                                            'status',
                                            event.target.value,
                                        )
                                    }
                                    className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
                                >
                                    {Object.entries(props.statuses).map(
                                        ([value, label]) => (
                                            <option key={value} value={value}>
                                                {label}
                                            </option>
                                        ),
                                    )}
                                </select>
                            </label>
                            <label className="flex items-center gap-2 self-end pb-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={form.data.is_featured}
                                    onChange={(event) =>
                                        form.setData(
                                            'is_featured',
                                            event.target.checked,
                                        )
                                    }
                                />{' '}
                                Featured product
                            </label>
                        </div>
                        {field('short_description', 'Short description')}
                        <label className="block text-sm font-medium">
                            Description
                            <textarea
                                rows={5}
                                value={form.data.description}
                                onChange={(event) =>
                                    form.setData(
                                        'description',
                                        event.target.value,
                                    )
                                }
                                className="mt-1 block w-full rounded-md border bg-background px-3 py-2 font-normal"
                            />
                        </label>
                    </section>
                    <section className="space-y-4 rounded-lg border p-5">
                        <h2 className="font-semibold">
                            {props.types[form.data.type]} details
                        </h2>
                        {form.data.type === 'single' && (
                            <div className="grid gap-4 sm:grid-cols-2">
                                {props.mode === 'create' &&
                                    props.is_platform_admin && (
                                        <section className="space-y-4 rounded-md border bg-muted/20 p-4 sm:col-span-2">
                                            <div>
                                                <h3 className="font-medium">
                                                    Find card data with
                                                    YGOPRODeck
                                                </h3>
                                                <p className="mt-1 text-xs text-muted-foreground">
                                                    Search by card name,
                                                    printing code, or card ID.
                                                    Product price, stock,
                                                    condition, and edition
                                                    remain store-managed.
                                                </p>
                                            </div>
                                            <div className="flex flex-wrap items-end gap-2">
                                                <label className="text-sm">
                                                    Search by
                                                    <select
                                                        value={ygoMode}
                                                        onChange={(event) =>
                                                            setYgoMode(
                                                                event.target
                                                                    .value as
                                                                    | 'name'
                                                                    | 'code'
                                                                    | 'id',
                                                            )
                                                        }
                                                        className="mt-1 block rounded-md border bg-background px-3 py-2"
                                                    >
                                                        <option value="code">
                                                            Printing code
                                                        </option>
                                                        <option value="name">
                                                            Card name
                                                        </option>
                                                        <option value="id">
                                                            Card ID
                                                        </option>
                                                    </select>
                                                </label>
                                                <label className="min-w-56 flex-1 text-sm">
                                                    Search term
                                                    <input
                                                        value={ygoQuery}
                                                        onChange={(event) =>
                                                            setYgoQuery(
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        onKeyDown={(event) => {
                                                            if (
                                                                event.key ===
                                                                'Enter'
                                                            ) {
                                                                event.preventDefault();
                                                                void searchYgoProDeck();
                                                            }
                                                        }}
                                                        maxLength={100}
                                                        placeholder={
                                                            ygoMode === 'code'
                                                                ? 'LCKC-EN008 or LCKC-008'
                                                                : ygoMode ===
                                                                    'id'
                                                                  ? '6983839'
                                                                  : 'Card name'
                                                        }
                                                        className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
                                                    />
                                                </label>
                                                <label className="text-sm">
                                                    Printing language
                                                    <select
                                                        disabled={
                                                            ygoStage !== null
                                                        }
                                                        value={ygoLanguageId}
                                                        onChange={(event) =>
                                                            setYgoLanguageId(
                                                                event.target
                                                                    .value
                                                                    ? Number(
                                                                          event
                                                                              .target
                                                                              .value,
                                                                      )
                                                                    : '',
                                                            )
                                                        }
                                                        className="mt-1 block rounded-md border bg-background px-3 py-2 disabled:opacity-60"
                                                    >
                                                        {props.languages.map(
                                                            (language) => (
                                                                <option
                                                                    key={
                                                                        language.id
                                                                    }
                                                                    value={
                                                                        language.id
                                                                    }
                                                                >
                                                                    {
                                                                        language.name
                                                                    }{' '}
                                                                    (
                                                                    {
                                                                        language.code
                                                                    }
                                                                    )
                                                                </option>
                                                            ),
                                                        )}
                                                    </select>
                                                </label>
                                                <label className="text-sm">
                                                    Edition
                                                    <select
                                                        disabled={
                                                            ygoStage !== null
                                                        }
                                                        value={ygoEdition}
                                                        onChange={(event) =>
                                                            setYgoEdition(
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        className="mt-1 block rounded-md border bg-background px-3 py-2 disabled:opacity-60"
                                                    >
                                                        {Object.entries(
                                                            props.editions,
                                                        ).map(
                                                            ([
                                                                value,
                                                                label,
                                                            ]) => (
                                                                <option
                                                                    key={value}
                                                                    value={
                                                                        value
                                                                    }
                                                                >
                                                                    {label}
                                                                </option>
                                                            ),
                                                        )}
                                                    </select>
                                                </label>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        void searchYgoProDeck()
                                                    }
                                                    disabled={
                                                        ygoLoading ||
                                                        ygoQuery.trim() === ''
                                                    }
                                                    className="rounded-md border px-3 py-2 text-sm disabled:opacity-50"
                                                >
                                                    {ygoLoading
                                                        ? 'Searching…'
                                                        : 'Search API'}
                                                </button>
                                            </div>
                                            {ygoError && (
                                                <p
                                                    role="alert"
                                                    className="text-sm text-destructive"
                                                >
                                                    {ygoError}
                                                </p>
                                            )}
                                            {ygoStage && (
                                                <div className="flex flex-wrap items-start gap-4 rounded-md border bg-background p-3">
                                                    <div className="space-y-2">
                                                        {stagePreviewPath && (
                                                            <img
                                                                src={`/storage/${stagePreviewPath}`}
                                                                alt={`${ygoStage.name} card artwork`}
                                                                className="h-24 w-16 rounded border object-cover"
                                                            />
                                                        )}
                                                        {ygoStage.artworks
                                                            .length > 1 && (
                                                            <div
                                                                className="grid w-24 grid-cols-3 gap-1"
                                                                role="group"
                                                                aria-label="Card artworks"
                                                            >
                                                                {ygoStage.artworks.map(
                                                                    (
                                                                        artwork,
                                                                        index,
                                                                    ) => (
                                                                        <button
                                                                            type="button"
                                                                            key={
                                                                                artwork.key
                                                                            }
                                                                            aria-pressed={
                                                                                artwork.key ===
                                                                                selectedStageArtwork?.key
                                                                            }
                                                                            aria-label={`Artwork ${index + 1}`}
                                                                            onClick={() =>
                                                                                updateDetail(
                                                                                    'ygoprodeck_artwork_key',
                                                                                    artwork.key,
                                                                                )
                                                                            }
                                                                            className={`overflow-hidden rounded border ${
                                                                                artwork.key ===
                                                                                selectedStageArtwork?.key
                                                                                    ? 'border-primary ring-2 ring-primary'
                                                                                    : ''
                                                                            }`}
                                                                        >
                                                                            <img
                                                                                src={`/storage/${artwork.thumb_path || artwork.path}`}
                                                                                alt=""
                                                                                className="aspect-square w-full object-cover"
                                                                            />
                                                                        </button>
                                                                    ),
                                                                )}
                                                            </div>
                                                        )}
                                                    </div>
                                                    <div className="min-w-48 flex-1 text-sm">
                                                        <p className="font-medium">
                                                            Selected:{' '}
                                                            {ygoStage.name}
                                                        </p>
                                                        <p className="flex items-center gap-2 text-muted-foreground">
                                                            {
                                                                ygoStage
                                                                    .printing
                                                                    .set_name
                                                            }{' '}
                                                            ·{' '}
                                                            {
                                                                ygoStage
                                                                    .printing
                                                                    .set_code
                                                            }{' '}
                                                            <RarityBadge
                                                                rarity={
                                                                    ygoStage
                                                                        .printing
                                                                        .rarity
                                                                }
                                                            />{' '}
                                                            ·{' '}
                                                            {
                                                                ygoStage
                                                                    .printing
                                                                    .language
                                                            }{' '}
                                                            ·{' '}
                                                            {ygoStage.printing.edition.replaceAll(
                                                                '_',
                                                                ' ',
                                                            )}
                                                        </p>
                                                        {ygoStage.local_card_exists && (
                                                            <p className="mt-2 rounded bg-amber-100 p-2 text-amber-950">
                                                                This card
                                                                already exists
                                                                in your catalog.
                                                                You can still
                                                                add a different
                                                                condition,
                                                                language, or
                                                                edition.
                                                            </p>
                                                        )}
                                                        {ygoStage.local_listings
                                                            .length > 0 && (
                                                            <ul className="mt-2 list-inside list-disc text-xs text-muted-foreground">
                                                                {ygoStage.local_listings.map(
                                                                    (
                                                                        item,
                                                                        index,
                                                                    ) => (
                                                                        <li
                                                                            key={`${item.set_code}-${index}`}
                                                                        >
                                                                            {
                                                                                item.set_code
                                                                            }{' '}
                                                                            ·{' '}
                                                                            {
                                                                                item.language
                                                                            }{' '}
                                                                            ·{' '}
                                                                            {item.edition.replaceAll(
                                                                                '_',
                                                                                ' ',
                                                                            )}{' '}
                                                                            ·{' '}
                                                                            {item.conditions.join(
                                                                                ', ',
                                                                            ) ||
                                                                                'No listings'}
                                                                        </li>
                                                                    ),
                                                                )}
                                                            </ul>
                                                        )}
                                                    </div>
                                                    <button
                                                        type="button"
                                                        onClick={() => {
                                                            setYgoStage(null);
                                                            form.setData(
                                                                'detail',
                                                                {
                                                                    ...form.data
                                                                        .detail,
                                                                    ygoprodeck_token:
                                                                        null,
                                                                    ygoprodeck_artwork_key:
                                                                        null,
                                                                    card_artwork_id:
                                                                        null,
                                                                    card_printing_id:
                                                                        null,
                                                                },
                                                            );
                                                        }}
                                                        className="text-sm underline"
                                                    >
                                                        Clear API card
                                                    </button>
                                                </div>
                                            )}
                                            {ygoResults.length > 0 && (
                                                <div className="max-h-80 space-y-2 overflow-y-auto">
                                                    {ygoResults.map(
                                                        (result) => (
                                                            <div
                                                                key={result.id}
                                                                className="rounded-md border bg-background p-3"
                                                            >
                                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                                    <div>
                                                                        <p className="font-medium">
                                                                            {
                                                                                result.name
                                                                            }
                                                                        </p>
                                                                        <p className="text-xs text-muted-foreground">
                                                                            ID{' '}
                                                                            {
                                                                                result.id
                                                                            }{' '}
                                                                            ·{' '}
                                                                            {
                                                                                result.type
                                                                            }
                                                                            {result.archetype
                                                                                ? ` · ${result.archetype}`
                                                                                : ''}
                                                                        </p>
                                                                    </div>
                                                                    {result.local_card_exists && (
                                                                        <span className="rounded bg-amber-100 px-2 py-1 text-xs text-amber-950">
                                                                            Already
                                                                            in
                                                                            catalog
                                                                        </span>
                                                                    )}
                                                                </div>
                                                                {result
                                                                    .printings
                                                                    .length >
                                                                0 ? (
                                                                    <div className="mt-2 flex flex-wrap items-end gap-2">
                                                                        <label className="min-w-56 flex-1 text-xs">
                                                                            Printing
                                                                            <select
                                                                                value={
                                                                                    ygoPrintCode[
                                                                                        result
                                                                                            .id
                                                                                    ] ??
                                                                                    ''
                                                                                }
                                                                                onChange={(
                                                                                    event,
                                                                                ) =>
                                                                                    setYgoPrintCode(
                                                                                        {
                                                                                            ...ygoPrintCode,
                                                                                            [result.id]:
                                                                                                event
                                                                                                    .target
                                                                                                    .value,
                                                                                        },
                                                                                    )
                                                                                }
                                                                                className="mt-1 block w-full rounded-md border bg-background px-2 py-2 text-sm"
                                                                            >
                                                                                {result.printings.map(
                                                                                    (
                                                                                        printing,
                                                                                        index,
                                                                                    ) => (
                                                                                        <option
                                                                                            key={`${printing.set_code}-${index}`}
                                                                                            value={
                                                                                                printing.set_code
                                                                                            }
                                                                                        >
                                                                                            {
                                                                                                printing.set_code
                                                                                            }{' '}
                                                                                            ·{' '}
                                                                                            {
                                                                                                printing.set_name
                                                                                            }{' '}
                                                                                            ·{' '}
                                                                                            {printing.rarity ||
                                                                                                'Rarity unavailable'}
                                                                                        </option>
                                                                                    ),
                                                                                )}
                                                                            </select>
                                                                        </label>
                                                                        <button
                                                                            type="button"
                                                                            disabled={
                                                                                ygoLoading
                                                                            }
                                                                            onClick={() =>
                                                                                void stageYgoCard(
                                                                                    result,
                                                                                )
                                                                            }
                                                                            className="rounded-md border px-3 py-2 text-sm disabled:opacity-50"
                                                                        >
                                                                            Use
                                                                            this
                                                                            card
                                                                        </button>
                                                                    </div>
                                                                ) : (
                                                                    <p className="mt-2 text-xs text-muted-foreground">
                                                                        No
                                                                        printing
                                                                        data is
                                                                        available
                                                                        for this
                                                                        result.
                                                                    </p>
                                                                )}
                                                                {result.local_card_exists &&
                                                                    result
                                                                        .local_listings
                                                                        .length >
                                                                        0 && (
                                                                        <p className="mt-2 text-xs text-muted-foreground">
                                                                            Existing:{' '}
                                                                            {result.local_listings
                                                                                .map(
                                                                                    (
                                                                                        item,
                                                                                    ) =>
                                                                                        `${item.set_code} / ${item.language} / ${item.edition.replaceAll('_', ' ')}`,
                                                                                )
                                                                                .join(
                                                                                    '; ',
                                                                                )}
                                                                        </p>
                                                                    )}
                                                            </div>
                                                        ),
                                                    )}
                                                </div>
                                            )}
                                        </section>
                                    )}
                                <label className="text-sm">
                                    {ygoStage
                                        ? 'Card printing from API'
                                        : 'Card printing'}
                                    {ygoStage ? (
                                        <p className="mt-1 flex items-center gap-2 rounded-md border bg-muted/30 px-3 py-2">
                                            {ygoStage.printing.set_code} ·{' '}
                                            {ygoStage.printing.set_name}{' '}
                                            <RarityBadge
                                                rarity={
                                                    ygoStage.printing.rarity
                                                }
                                            />
                                        </p>
                                    ) : (
                                        <select
                                            required={
                                                !form.data.detail
                                                    .ygoprodeck_token
                                            }
                                            value={String(
                                                form.data.detail
                                                    .card_printing_id ?? '',
                                            )}
                                            onChange={(event) => {
                                                const nextPrintingId = event
                                                    .target.value
                                                    ? Number(event.target.value)
                                                    : null;
                                                const currentPrinting =
                                                    props.printings.find(
                                                        (item) =>
                                                            item.id ===
                                                            Number(
                                                                form.data.detail
                                                                    .card_printing_id,
                                                            ),
                                                    );
                                                const nextPrinting =
                                                    props.printings.find(
                                                        (item) =>
                                                            item.id ===
                                                            nextPrintingId,
                                                    );
                                                const cardChanged =
                                                    currentPrinting !==
                                                        undefined &&
                                                    nextPrinting !==
                                                        undefined &&
                                                    currentPrinting.card_id !==
                                                        nextPrinting.card_id;
                                                form.setData('detail', {
                                                    ...form.data.detail,
                                                    card_printing_id:
                                                        nextPrintingId,
                                                    ...(cardChanged
                                                        ? {
                                                              card_artwork_id:
                                                                  null,
                                                          }
                                                        : {}),
                                                });
                                            }}
                                            className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
                                        >
                                            <option value="">
                                                Choose printing
                                            </option>
                                            {props.printings.map((item) => (
                                                <option
                                                    key={item.id}
                                                    value={item.id}
                                                >
                                                    {item.label}
                                                </option>
                                            ))}
                                        </select>
                                    )}
                                </label>
                                <OptionSelect
                                    label="Condition"
                                    value={form.data.detail.condition_id}
                                    options={props.conditions}
                                    onChange={(value) =>
                                        updateDetail('condition_id', value)
                                    }
                                />
                                {props.mode === 'create' &&
                                    props.is_platform_admin && (
                                        <>
                                            <label className="text-sm">
                                                Archetype
                                                <select
                                                    value={String(
                                                        form.data.detail
                                                            .archetype_id ?? '',
                                                    )}
                                                    onChange={(event) => {
                                                        form.setData('detail', {
                                                            ...form.data.detail,
                                                            archetype_id: event
                                                                .target.value
                                                                ? Number(
                                                                      event
                                                                          .target
                                                                          .value,
                                                                  )
                                                                : null,
                                                            new_archetype_name:
                                                                '',
                                                        });
                                                    }}
                                                    className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
                                                >
                                                    <option value="">
                                                        Keep the card's current
                                                        archetype
                                                    </option>
                                                    {props.archetypes.map(
                                                        (archetype) => (
                                                            <option
                                                                key={
                                                                    archetype.id
                                                                }
                                                                value={
                                                                    archetype.id
                                                                }
                                                            >
                                                                {archetype.name}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                            </label>
                                            <label className="text-sm">
                                                Or add a new archetype
                                                <input
                                                    value={String(
                                                        form.data.detail
                                                            .new_archetype_name ??
                                                            '',
                                                    )}
                                                    onChange={(event) => {
                                                        form.setData('detail', {
                                                            ...form.data.detail,
                                                            new_archetype_name:
                                                                event.target
                                                                    .value,
                                                            ...(event.target
                                                                .value
                                                                ? {
                                                                      archetype_id:
                                                                          null,
                                                                  }
                                                                : {}),
                                                        });
                                                    }}
                                                    maxLength={255}
                                                    className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
                                                    placeholder="Archetype name"
                                                />
                                                {newArchetypeError && (
                                                    <span className="mt-1 block text-xs text-destructive">
                                                        {newArchetypeError}
                                                    </span>
                                                )}
                                                <span className="mt-1 block text-xs text-muted-foreground">
                                                    The selected card will be
                                                    linked to this archetype.
                                                    Matching names reuse the
                                                    existing record.
                                                </span>
                                            </label>
                                        </>
                                    )}
                            </div>
                        )}
                        {form.data.type === 'deck' && (
                            <>
                                <label className="block text-sm">
                                    Format
                                    <input
                                        value={String(
                                            form.data.detail.format ?? '',
                                        )}
                                        onChange={(event) =>
                                            updateDetail(
                                                'format',
                                                event.target.value,
                                            )
                                        }
                                        className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
                                    />
                                </label>
                                <DeckBuilder
                                    rows={form.data.deck_cards}
                                    printings={props.printings}
                                    onChange={(rows) =>
                                        form.setData('deck_cards', rows)
                                    }
                                />
                            </>
                        )}
                        {form.data.type === 'set' && (
                            <div className="grid gap-4 sm:grid-cols-2">
                                <OptionSelect
                                    label="Card set"
                                    value={form.data.detail.card_set_id}
                                    options={props.sets}
                                    onChange={(value) =>
                                        updateDetail('card_set_id', value)
                                    }
                                />
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={Boolean(
                                            form.data.detail
                                                .includes_full_set ?? true,
                                        )}
                                        onChange={(event) =>
                                            updateDetail(
                                                'includes_full_set',
                                                event.target.checked,
                                            )
                                        }
                                    />{' '}
                                    Includes full set
                                </label>
                            </div>
                        )}
                        {form.data.type === 'sealed' && (
                            <div className="grid gap-4 sm:grid-cols-2">
                                <OptionSelect
                                    label="Card set"
                                    value={form.data.detail.card_set_id}
                                    options={props.sets}
                                    onChange={(value) =>
                                        updateDetail('card_set_id', value)
                                    }
                                    allowEmpty
                                />
                                <OptionSelect
                                    label="Language"
                                    value={form.data.detail.language_id}
                                    options={props.languages}
                                    onChange={(value) =>
                                        updateDetail('language_id', value)
                                    }
                                />
                                <EnumSelect
                                    label="Sealed type"
                                    value={form.data.detail.sealed_type}
                                    values={[
                                        'booster_box',
                                        'booster_pack',
                                        'tin',
                                        'structure_deck',
                                        'special_edition',
                                        'other',
                                    ]}
                                    onChange={(value) =>
                                        updateDetail('sealed_type', value)
                                    }
                                />
                                <EnumSelect
                                    label="Edition"
                                    value={form.data.detail.edition}
                                    values={[
                                        'first_edition',
                                        'unlimited',
                                        'limited',
                                    ]}
                                    onChange={(value) =>
                                        updateDetail('edition', value)
                                    }
                                />
                                {detailInput(
                                    'release_date',
                                    'Release date',
                                    form.data.detail,
                                    updateDetail,
                                    'date',
                                )}
                                {detailInput(
                                    'manufacturer',
                                    'Manufacturer',
                                    form.data.detail,
                                    updateDetail,
                                )}
                            </div>
                        )}
                        {form.data.type === 'lot' && (
                            <>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    {detailInput(
                                        'card_count',
                                        'Card count',
                                        form.data.detail,
                                        updateDetail,
                                        'number',
                                    )}
                                    <OptionSelect
                                        label="Condition"
                                        value={form.data.detail.condition_id}
                                        options={props.conditions}
                                        onChange={(value) =>
                                            updateDetail('condition_id', value)
                                        }
                                        allowEmpty
                                    />
                                    <OptionSelect
                                        label="Language"
                                        value={form.data.detail.language_id}
                                        options={props.languages}
                                        onChange={(value) =>
                                            updateDetail('language_id', value)
                                        }
                                        allowEmpty
                                    />
                                </div>
                                <label className="block text-sm">
                                    Composition description
                                    <textarea
                                        value={String(
                                            form.data.detail
                                                .composition_description ?? '',
                                        )}
                                        onChange={(event) =>
                                            updateDetail(
                                                'composition_description',
                                                event.target.value,
                                            )
                                        }
                                        className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
                                    />
                                </label>
                                <LotBuilder
                                    rows={form.data.lot_items}
                                    onChange={(rows) =>
                                        form.setData('lot_items', rows)
                                    }
                                />
                            </>
                        )}
                        {form.data.type === 'accessory' && (
                            <div className="grid gap-4 sm:grid-cols-2">
                                <EnumSelect
                                    label="Accessory type"
                                    value={form.data.detail.accessory_type}
                                    values={[
                                        'playmat',
                                        'sleeves',
                                        'deck_box',
                                        'binder',
                                        'dice',
                                        'other',
                                    ]}
                                    onChange={(value) =>
                                        updateDetail('accessory_type', value)
                                    }
                                />
                                {['brand', 'model', 'color', 'dimensions'].map(
                                    (key) =>
                                        detailInput(
                                            key,
                                            key.replace('_', ' '),
                                            form.data.detail,
                                            updateDetail,
                                        ),
                                )}
                            </div>
                        )}
                        {form.errors.detail && (
                            <p className="text-sm text-destructive">
                                {form.errors.detail}
                            </p>
                        )}
                    </section>
                    <section className="space-y-4 rounded-lg border p-5">
                        <h2 className="font-semibold">Images</h2>
                        <label className="block text-sm">
                            Product image URL
                            <input
                                type="url"
                                value={form.data.product_image_url}
                                onChange={(event) =>
                                    form.setData(
                                        'product_image_url',
                                        event.target.value,
                                    )
                                }
                                placeholder="https://…"
                                className="mt-2 block w-full rounded-md border bg-background px-3 py-2"
                            />
                        </label>
                        <label className="block text-sm">
                            Upload product images
                            <input
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                multiple
                                onChange={(event) =>
                                    setFiles(
                                        Array.from(event.target.files ?? []),
                                    )
                                }
                                className="mt-2 block w-full text-sm"
                            />
                        </label>
                        {props.mode === 'edit' &&
                            props.is_platform_admin &&
                            (product?.card_artworks?.length ?? 0) > 0 && (
                                <div className="space-y-3 rounded-md border p-3">
                                    <div>
                                        <h3 className="text-sm font-medium">
                                            Primary card artwork
                                        </h3>
                                        <p className="text-xs text-muted-foreground">
                                            Used for this card across the
                                            catalog when no product image takes
                                            precedence.
                                        </p>
                                    </div>
                                    <div
                                        className="grid grid-cols-4 gap-2 sm:grid-cols-6"
                                        role="group"
                                        aria-label="Card artwork"
                                    >
                                        {(product?.card_artworks ?? []).map(
                                            (artwork, index) => {
                                                const selected =
                                                    Number(
                                                        form.data.detail
                                                            .card_artwork_id,
                                                    ) === artwork.id;

                                                return (
                                                    <button
                                                        type="button"
                                                        key={artwork.id}
                                                        aria-pressed={selected}
                                                        aria-label={`Select artwork ${index + 1}`}
                                                        onClick={() =>
                                                            updateDetail(
                                                                'card_artwork_id',
                                                                artwork.id,
                                                            )
                                                        }
                                                        className={`overflow-hidden rounded-md border bg-muted ${
                                                            selected
                                                                ? 'border-primary ring-2 ring-primary'
                                                                : 'hover:border-primary/60'
                                                        }`}
                                                    >
                                                        <img
                                                            src={`/storage/${artwork.thumb_path || artwork.path}`}
                                                            alt=""
                                                            className="aspect-square w-full object-cover"
                                                        />
                                                    </button>
                                                );
                                            },
                                        )}
                                    </div>
                                </div>
                            )}
                        {form.data.type === 'single' &&
                            props.is_platform_admin && (
                                <div className="space-y-3 rounded-md border p-3">
                                    <h3 className="text-sm font-medium">
                                        Card image
                                    </h3>
                                    <label className="block text-sm">
                                        Card image URL
                                        <input
                                            type="url"
                                            value={String(
                                                form.data.detail
                                                    .card_image_url ?? '',
                                            )}
                                            onChange={(event) =>
                                                updateDetail(
                                                    'card_image_url',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder="https://…"
                                            className="mt-2 block w-full rounded-md border bg-background px-3 py-2"
                                        />
                                    </label>
                                    <label className="block text-sm">
                                        Or upload a card image
                                        <input
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            onChange={(event) =>
                                                setCardImageFile(
                                                    event.target.files?.[0] ??
                                                        null,
                                                )
                                            }
                                            className="mt-2 block w-full text-sm"
                                        />
                                    </label>
                                </div>
                            )}
                        {props.mode === 'edit' && product?.images.length ? (
                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                {product.images.map((image) => (
                                    <div
                                        className="rounded border p-2"
                                        key={image.id}
                                    >
                                        <img
                                            src={`/storage/${image.thumb_path ?? image.path}`}
                                            alt={image.alt ?? product.name}
                                            className="aspect-square w-full object-cover"
                                        />
                                        <p className="mt-1 text-xs">
                                            {image.is_primary
                                                ? 'Primary'
                                                : `Order ${image.sort_order + 1}`}
                                        </p>
                                        <label className="mt-2 block text-xs">
                                            Alt text
                                            <input
                                                aria-label={`Alt text for image ${image.id}`}
                                                defaultValue={image.alt ?? ''}
                                                maxLength={255}
                                                onBlur={(event) =>
                                                    router.patch(
                                                        `/admin/products/${product.ulid}/images/${image.id}`,
                                                        {
                                                            alt: event
                                                                .currentTarget
                                                                .value,
                                                        },
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                                className="mt-1 w-full rounded border bg-background px-2 py-1"
                                            />
                                        </label>
                                        {!image.is_primary && (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    router.patch(
                                                        `/admin/products/${product.ulid}/images/${image.id}`,
                                                        { is_primary: true },
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                                className="mt-2 text-xs underline"
                                            >
                                                Set primary
                                            </button>
                                        )}
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setDeleteImage(image)
                                            }
                                            className="mt-1 text-xs underline"
                                        >
                                            Delete image
                                        </button>
                                    </div>
                                ))}
                            </div>
                        ) : null}
                    </section>
                    <section className="space-y-4 rounded-lg border p-5">
                        <h2 className="font-semibold">Search metadata</h2>
                        <div className="grid gap-4 sm:grid-cols-2">
                            {field('meta_title', 'Meta title')}
                            {field('meta_description', 'Meta description')}
                        </div>
                    </section>
                    {Object.keys(form.errors).length > 0 && (
                        <p role="alert" className="text-sm text-destructive">
                            Review the highlighted fields and try again.
                        </p>
                    )}
                    <div className="flex justify-end gap-3">
                        <Link
                            href="/admin/products"
                            className="rounded-md border px-4 py-2 text-sm"
                        >
                            Cancel
                        </Link>
                        <button
                            disabled={form.processing}
                            className="rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground disabled:opacity-50"
                        >
                            {form.processing ? 'Saving…' : 'Save product'}
                        </button>
                    </div>
                    <ConfirmDialog
                        open={deleteImage !== null}
                        onOpenChange={(open) => !open && setDeleteImage(null)}
                        title="Delete this product image?"
                        description="This image will be permanently removed from the product."
                        confirmLabel="Delete image"
                        destructive
                        onConfirm={() => {
                            if (!deleteImage || !product) return;
                            router.delete(
                                `/admin/products/${product.ulid}/images/${deleteImage.id}`,
                                { onSuccess: () => setDeleteImage(null) },
                            );
                        }}
                    />
                </form>
            </main>
        </>
    );
}

function OptionSelect({
    label,
    value,
    options,
    onChange,
    allowEmpty = false,
}: {
    label: string;
    value: string | number | boolean | null | undefined;
    options: Option[];
    onChange: (value: number | null) => void;
    allowEmpty?: boolean;
}) {
    return (
        <label className="text-sm">
            {label}
            <select
                required={!allowEmpty}
                value={String(value ?? '')}
                onChange={(event) =>
                    onChange(
                        event.target.value ? Number(event.target.value) : null,
                    )
                }
                className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
            >
                <option value="">{allowEmpty ? 'None' : 'Choose one'}</option>
                {options.map((item) => (
                    <option key={item.id} value={item.id}>
                        {item.name}
                        {item.code ? ` · ${item.code}` : ''}
                    </option>
                ))}
            </select>
        </label>
    );
}
function EnumSelect({
    label,
    value,
    values,
    onChange,
}: {
    label: string;
    value: string | number | boolean | null | undefined;
    values: string[];
    onChange: (value: string) => void;
}) {
    return (
        <label className="text-sm">
            {label}
            <select
                required
                value={String(value ?? '')}
                onChange={(event) => onChange(event.target.value)}
                className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
            >
                <option value="">Choose one</option>
                {values.map((option) => (
                    <option key={option} value={option}>
                        {option.replaceAll('_', ' ')}
                    </option>
                ))}
            </select>
        </label>
    );
}
function detailInput(
    key: string,
    label: string,
    data: Record<string, string | number | boolean | null>,
    update: (key: string, value: string | number | boolean | null) => void,
    type = 'text',
) {
    return (
        <label className="text-sm capitalize">
            {label}
            <input
                type={type}
                value={String(data[key] ?? '')}
                onChange={(event) =>
                    update(
                        key,
                        type === 'number'
                            ? Number(event.target.value)
                            : event.target.value,
                    )
                }
                className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
            />
        </label>
    );
}
function DeckBuilder({
    rows,
    printings,
    onChange,
}: {
    rows: DeckRow[];
    printings: Printing[];
    onChange: (rows: DeckRow[]) => void;
}) {
    const add = () =>
        onChange([
            ...rows,
            {
                card_id: printings[0]?.card_id ?? 0,
                card_printing_id: printings[0]?.id ?? null,
                zone: 'main',
                quantity: 1,
            },
        ]);
    return (
        <div className="space-y-3">
            <div className="flex items-center justify-between">
                <h3 className="text-sm font-medium">
                    Deck cards ({rows.length})
                </h3>
                <button
                    type="button"
                    onClick={add}
                    className="rounded border px-3 py-1 text-sm"
                >
                    Add card
                </button>
            </div>
            {rows.map((row, index) => (
                <div
                    key={index}
                    className="grid gap-2 rounded border p-3 sm:grid-cols-[1fr_100px_90px_auto]"
                >
                    <select
                        value={row.card_printing_id ?? ''}
                        onChange={(event) => {
                            const printing = printings.find(
                                (item) =>
                                    item.id === Number(event.target.value),
                            );
                            onChange(
                                rows.map((item, i) =>
                                    i === index
                                        ? {
                                              ...item,
                                              card_printing_id:
                                                  printing?.id ?? null,
                                              card_id:
                                                  printing?.card_id ??
                                                  item.card_id,
                                          }
                                        : item,
                                ),
                            );
                        }}
                        className="rounded border bg-background px-2 py-2"
                    >
                        <option value="">Choose card/printing</option>
                        {printings.map((item) => (
                            <option key={item.id} value={item.id}>
                                {item.label}
                            </option>
                        ))}
                    </select>
                    <select
                        value={row.zone}
                        onChange={(event) =>
                            onChange(
                                rows.map((item, i) =>
                                    i === index
                                        ? { ...item, zone: event.target.value }
                                        : item,
                                ),
                            )
                        }
                        className="rounded border bg-background px-2 py-2"
                    >
                        <option value="main">Main</option>
                        <option value="extra">Extra</option>
                        <option value="side">Side</option>
                    </select>
                    <input
                        type="number"
                        min="1"
                        max="99"
                        value={row.quantity}
                        onChange={(event) =>
                            onChange(
                                rows.map((item, i) =>
                                    i === index
                                        ? {
                                              ...item,
                                              quantity: Number(
                                                  event.target.value,
                                              ),
                                          }
                                        : item,
                                ),
                            )
                        }
                        className="rounded border bg-background px-2 py-2"
                    />
                    <button
                        type="button"
                        onClick={() =>
                            onChange(rows.filter((_, i) => i !== index))
                        }
                        className="text-sm underline"
                    >
                        Remove
                    </button>
                </div>
            ))}
        </div>
    );
}
function LotBuilder({
    rows,
    onChange,
}: {
    rows: LotRow[];
    onChange: (rows: LotRow[]) => void;
}) {
    return (
        <div className="space-y-2">
            <div className="flex items-center justify-between">
                <h3 className="text-sm font-medium">Lot contents</h3>
                <button
                    type="button"
                    onClick={() =>
                        onChange([
                            ...rows,
                            { card_id: null, description: '', quantity: 1 },
                        ])
                    }
                    className="rounded border px-3 py-1 text-sm"
                >
                    Add item
                </button>
            </div>
            {rows.map((row, index) => (
                <div
                    className="grid gap-2 sm:grid-cols-[1fr_100px_auto]"
                    key={index}
                >
                    <input
                        placeholder="Description"
                        value={row.description}
                        onChange={(event) =>
                            onChange(
                                rows.map((item, i) =>
                                    i === index
                                        ? {
                                              ...item,
                                              description: event.target.value,
                                          }
                                        : item,
                                ),
                            )
                        }
                        className="rounded border bg-background px-3 py-2"
                    />
                    <input
                        aria-label="Quantity"
                        type="number"
                        min="1"
                        value={row.quantity}
                        onChange={(event) =>
                            onChange(
                                rows.map((item, i) =>
                                    i === index
                                        ? {
                                              ...item,
                                              quantity: Number(
                                                  event.target.value,
                                              ),
                                          }
                                        : item,
                                ),
                            )
                        }
                        className="rounded border bg-background px-3 py-2"
                    />
                    <button
                        type="button"
                        onClick={() =>
                            onChange(rows.filter((_, i) => i !== index))
                        }
                        className="text-sm underline"
                    >
                        Remove
                    </button>
                </div>
            ))}
        </div>
    );
}
