import { Head, Link } from '@inertiajs/react';
import AddToCartButton from '@/components/store/add-to-cart-button';
import LanguageFlag from '@/components/store/language-flag';
import RarityBadge from '@/components/store/rarity-badge';
import WishlistButton from '@/components/store/wishlist-button';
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
    availability: string;
    is_purchasable?: boolean;
    image_path: string | null;
    images: {
        path: string;
        thumb_path: string | null;
        alt: string;
        is_primary: boolean;
    }[];
    description: string | null;
    short_description: string | null;
};
type Detail = Record<string, unknown>;
export default function ProductShow({
    product,
    detail,
    related,
    wishlisted = false,
    meta,
}: {
    product: Product;
    detail: Detail;
    related: Product[];
    wishlisted?: boolean;
    meta: { title: string; description: string };
}) {
    const t = useT();
    const primary =
        product.images.find((image) => image.is_primary) ?? product.images[0];
    return (
        <StorefrontLayout>
            <Head title={meta.title}>
                <meta name="description" content={meta.description} />
                <link rel="canonical" href={window.location.href} />
                <meta property="og:type" content="product" />
                <meta property="og:title" content={meta.title} />
                <meta property="og:description" content={meta.description} />
            </Head>
            <main className="mx-auto max-w-7xl px-4 py-8 sm:px-6">
                <p className="mb-6 text-sm text-muted-foreground">
                    <Link href="/">{t('public.home')}</Link> /{' '}
                    <Link href="/products">{t('public.shop')}</Link> /{' '}
                    {product.name}
                </p>
                <div className="grid gap-8 lg:grid-cols-[1.05fr_0.95fr]">
                    <section>
                        <div className="overflow-hidden rounded-3xl border bg-muted">
                            {primary?.path || product.image_path ? (
                                <img
                                    src={`/storage/${primary?.path ?? product.image_path}`}
                                    alt={primary?.alt || product.name}
                                    className="aspect-square w-full object-contain"
                                />
                            ) : (
                                <div className="flex aspect-square items-center justify-center text-sm text-muted-foreground">
                                    {t('product.image_unavailable')}
                                </div>
                            )}
                        </div>
                        {product.images.length > 1 && (
                            <div className="mt-3 grid grid-cols-5 gap-2">
                                {product.images.map((image) => (
                                    <img
                                        key={image.path}
                                        src={`/storage/${image.thumb_path || image.path}`}
                                        alt={image.alt || product.name}
                                        className="aspect-square w-full rounded-lg border object-cover"
                                    />
                                ))}
                            </div>
                        )}
                    </section>
                    <section className="lg:sticky lg:top-36 lg:self-start">
                        <p className="text-sm font-medium text-primary">
                            {product.type.replaceAll('_', ' ')}
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">
                            {product.name}
                        </h1>
                        {product.short_description && (
                            <p className="mt-4 text-muted-foreground">
                                {product.short_description}
                            </p>
                        )}
                        <div className="mt-6 flex flex-wrap items-end gap-3">
                            <p className="text-3xl font-semibold">
                                DA {formatAmount(product.price_cents / 100)}
                            </p>
                            {product.original_price_cents &&
                                product.original_price_cents >
                                    product.price_cents && (
                                    <>
                                        <del className="text-lg text-muted-foreground">
                                            DA{' '}
                                            {formatAmount(
                                                product.original_price_cents /
                                                    100,
                                            )}
                                        </del>
                                        <span className="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-800">
                                            {Math.round(
                                                (1 -
                                                    product.price_cents /
                                                        product.original_price_cents) *
                                                    100,
                                            )}
                                            {t('product.discount')}
                                        </span>
                                    </>
                                )}
                        </div>
                        <div className="mt-6 space-y-3">
                            <AddToCartButton product={product} />
                            <WishlistButton
                                product={product}
                                wishlisted={wishlisted}
                            />
                        </div>
                        <div className="mt-8 rounded-2xl border p-5">
                            <h2 className="font-semibold">
                                {t('product.details')}
                            </h2>
                            <DetailView type={product.type} detail={detail} />
                        </div>
                    </section>
                </div>
                {product.description && (
                    <section className="mt-12 max-w-3xl">
                        <h2 className="text-xl font-semibold">
                            {t('product.description')}
                        </h2>
                        <p className="mt-3 leading-7 whitespace-pre-wrap text-muted-foreground">
                            {product.description}
                        </p>
                    </section>
                )}
                {related.length > 0 && (
                    <section className="mt-14">
                        <h2 className="text-2xl font-semibold">
                            {t('product.related')}
                        </h2>
                        <div className="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            {related.map((item) => (
                                <Link
                                    key={item.id}
                                    href={`/products/${item.ulid}`}
                                    className="overflow-hidden rounded-xl border"
                                >
                                    <div className="aspect-square bg-muted">
                                        {item.image_path && (
                                            <img
                                                src={`/storage/${item.image_path}`}
                                                alt={item.name}
                                                className="h-full w-full object-cover"
                                            />
                                        )}
                                    </div>
                                    <div className="p-3">
                                        <p className="line-clamp-2 text-sm font-medium">
                                            {item.name}
                                        </p>
                                        <p className="mt-2 text-sm font-semibold">
                                            DA{' '}
                                            {formatAmount(
                                                item.price_cents / 100,
                                            )}
                                        </p>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </section>
                )}
            </main>
        </StorefrontLayout>
    );
}

function DetailView({ type, detail }: { type: string; detail: Detail }) {
    const t = useT();
    if (type === 'single') {
        const card = detail.card as Record<string, unknown> | null;
        const set = detail.set as Record<string, unknown> | null;
        return (
            <div className="mt-4 space-y-4 text-sm">
                {(card || set) && (
                    <div className="grid gap-3 sm:grid-cols-2">
                        {card && (
                            <div className="overflow-hidden rounded-lg border">
                                {typeof card.image_path === 'string' && (
                                    <img
                                        src={`/storage/${card.image_path}`}
                                        alt={
                                            typeof card.name === 'string'
                                                ? card.name
                                                : ''
                                        }
                                        loading="lazy"
                                        decoding="async"
                                        className="aspect-[4/3] w-full bg-gradient-to-br from-muted/70 to-muted/20 p-4 object-contain"
                                    />
                                )}
                                <div className="p-3">
                                    <p className="text-xs text-muted-foreground">
                                        {t('product.card')}
                                    </p>
                                    {typeof card.slug === 'string' ? (
                                        <Link
                                            href={`/cards/${card.slug}`}
                                            className="mt-1 inline-block font-semibold text-primary hover:underline"
                                        >
                                            {typeof card.name === 'string'
                                                ? card.name
                                                : t('product.card')}
                                        </Link>
                                    ) : (
                                        <p className="mt-1 font-semibold">
                                            {typeof card.name === 'string'
                                                ? card.name
                                                : t('product.card')}
                                        </p>
                                    )}
                                </div>
                            </div>
                        )}
                        {set && (
                            <div className="overflow-hidden rounded-lg border">
                                {typeof set.image_path === 'string' && (
                                    <img
                                        src={`/storage/${set.image_path}`}
                                        alt={
                                            typeof set.name === 'string'
                                                ? set.name
                                                : ''
                                        }
                                        className="h-32 w-full bg-muted object-contain p-2"
                                    />
                                )}
                                <div className="p-3">
                                    <p className="text-xs text-muted-foreground">
                                        {t('product.set')}
                                    </p>
                                    <p className="mt-1 font-semibold">
                                        {typeof set.name === 'string'
                                            ? set.name
                                            : ''}
                                        {typeof set.code === 'string'
                                            ? ` · ${set.code}`
                                            : ''}
                                    </p>
                                    {typeof set.release_date === 'string' && (
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {set.release_date}
                                            {typeof set.total_cards === 'number'
                                                ? ` · ${set.total_cards} cards`
                                                : ''}
                                        </p>
                                    )}
                                </div>
                            </div>
                        )}
                    </div>
                )}
                <div className="grid grid-cols-2 gap-3">
                    {[
                        [t('product.card'), card?.name],
                        [t('product.card_type'), card?.card_type],
                        [t('product.attribute'), card?.attribute],
                        [
                            t('product.level_rank'),
                            card?.level ?? card?.rank ?? card?.link_rating,
                        ],
                        [t('product.atk'), card?.atk],
                        [t('product.def'), card?.def],
                        [t('product.set'), set?.name],
                        [t('product.set_code'), detail.set_code],
                        [t('product.card_number'), detail.card_number],
                        [t('product.rarity'), detail.rarity],
                        [t('product.edition'), detail.edition],
                        [t('product.language'), detail.language],
                        [t('product.condition'), detail.condition],
                    ]
                        .filter(
                            ([, value]) =>
                                value !== undefined &&
                                value !== null &&
                                value !== '',
                        )
                        .map(([label, value]) => (
                            <div key={String(label)}>
                                <p className="text-xs text-muted-foreground">
                                    {String(label)}
                                </p>
                                <p className="mt-1 font-medium">
                                    {label === 'Language' ? (
                                        <LanguageFlag
                                            language={String(value)}
                                        />
                                    ) : label === 'Rarity' ? (
                                        <RarityBadge rarity={String(value)} />
                                    ) : (
                                        String(value)
                                    )}
                                </p>
                            </div>
                        ))}
                </div>
                {typeof card?.slug === 'string' && (
                    <Link
                        href={`/cards/${card.slug}`}
                        className="col-span-2 text-primary hover:underline"
                    >
                        {t('product.view_card')}
                    </Link>
                )}
                {typeof card?.card_text === 'string' && (
                    <p className="col-span-2 mt-2 whitespace-pre-wrap text-muted-foreground">
                        {card.card_text}
                    </p>
                )}
                {typeof card?.description === 'string' && (
                    <p className="col-span-2 mt-2 text-muted-foreground">
                        {card.description}
                    </p>
                )}
            </div>
        );
    }
    if (type === 'deck') {
        const cards =
            (detail.cards as {
                zone: string;
                quantity: number;
                card?: {
                    name: string;
                    slug: string;
                    image_path: string | null;
                };
                printing?: { set_code: string; card_number: string };
            }[]) ?? [];
        return (
            <div className="mt-4 space-y-4">
                <p className="text-sm">
                    {t('product.format')}:{' '}
                    {typeof detail.format === 'string'
                        ? detail.format
                        : t('product.any')}
                </p>
                {['main', 'extra', 'side'].map((zone) => {
                    const rows = cards.filter((item) => item.zone === zone);
                    return rows.length ? (
                        <div key={zone}>
                            <h3 className="mb-2 font-medium capitalize">
                                {t(
                                    zone === 'main'
                                        ? 'product.main_deck'
                                        : zone === 'extra'
                                          ? 'product.extra_deck'
                                          : 'product.side_deck',
                                )}{' '}
                                <span className="text-xs text-muted-foreground">
                                    (
                                    {t('product.cards_count', {
                                        count: rows.reduce(
                                            (sum, item) => sum + item.quantity,
                                            0,
                                        ),
                                    })}
                                    )
                                </span>
                            </h3>
                            {rows.map((row, index) => (
                                <p
                                    key={`${zone}-${index}`}
                                    className="flex justify-between border-t py-2 text-sm"
                                >
                                    <span>
                                        {row.card?.name || t('product.card')}{' '}
                                        {row.printing?.set_code && (
                                            <span className="text-muted-foreground">
                                                · {row.printing.set_code}
                                            </span>
                                        )}
                                    </span>
                                    <span>×{row.quantity}</span>
                                </p>
                            ))}
                        </div>
                    ) : null;
                })}
            </div>
        );
    }
    if (type === 'set') {
        const cardSet = detail.card_set as {
            name: string;
            code: string;
            release_date: string | null;
            total_cards: number;
            image_path: string | null;
        } | null;
        const cards =
            (detail.cards as {
                name: string;
                slug: string;
                image_path: string | null;
            }[]) ?? [];
        return (
            <div className="mt-4 space-y-4 text-sm">
                {cardSet && (
                    <div className="flex items-center gap-3 rounded-xl bg-muted/50 p-3">
                        {cardSet.image_path && (
                            <img
                                src={`/storage/${cardSet.image_path}`}
                                alt=""
                                className="h-20 w-28 rounded bg-background object-contain p-1"
                            />
                        )}
                        <div>
                            <p className="font-semibold">
                                {cardSet.name} · {cardSet.code}
                            </p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                {cardSet.total_cards} cards
                                {cardSet.release_date
                                    ? ` · ${cardSet.release_date}`
                                    : ''}
                            </p>
                        </div>
                    </div>
                )}
                <p>
                    {detail.includes_full_set
                        ? t('product.includes_full')
                        : t('product.includes_selected')}
                </p>
                {typeof detail.notes === 'string' && (
                    <p className="text-muted-foreground">{detail.notes}</p>
                )}
                {cards.length > 0 && (
                    <div className="grid grid-cols-4 gap-2">
                        {cards.map((card) => (
                            <Link
                                key={card.slug}
                                href={`/cards/${card.slug}`}
                                title={card.name}
                                className="overflow-hidden rounded-lg border"
                            >
                                {card.image_path ? (
                                    <img
                                        src={`/storage/${card.image_path}`}
                                        alt={card.name}
                                        className="aspect-[3/4] w-full object-cover"
                                    />
                                ) : (
                                    <p className="p-2 text-xs">{card.name}</p>
                                )}
                            </Link>
                        ))}
                    </div>
                )}
            </div>
        );
    }
    if (type === 'lot') {
        const items =
            (detail.items as {
                quantity: number;
                description: string | null;
                card?: { name: string };
            }[]) ?? [];
        return (
            <div className="mt-4">
                {items.map((item, index) => (
                    <p key={index} className="border-t py-2 text-sm">
                        {item.card?.name ||
                            item.description ||
                            t('product.item')}{' '}
                        <span className="float-right">×{item.quantity}</span>
                    </p>
                ))}
            </div>
        );
    }
    if (type === 'sealed') {
        const cardSet = detail.card_set as {
            name: string;
            code: string;
            release_date: string | null;
            total_cards: number;
            image_path: string | null;
        } | null;
        return (
            <div className="mt-4 space-y-3 text-sm">
                {Object.entries(detail)
                    .filter(([key]) => key !== 'card_set')
                    .map(([key, value]) => (
                        <p
                            key={key}
                            className="flex justify-between gap-4 border-b pb-2"
                        >
                            <span className="text-muted-foreground">
                                {key.replaceAll('_', ' ')}
                            </span>
                            <span className="text-right font-medium">
                                {displayValue(value)}
                            </span>
                        </p>
                    ))}
                {cardSet && (
                    <div className="overflow-hidden rounded-lg border">
                        {cardSet.image_path && (
                            <img
                                src={`/storage/${cardSet.image_path}`}
                                alt={cardSet.name}
                                className="h-32 w-full bg-muted object-contain p-2"
                            />
                        )}
                        <div className="p-3">
                            <p className="font-semibold">
                                {cardSet.name} · {cardSet.code}
                            </p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                {cardSet.total_cards} cards
                                {cardSet.release_date
                                    ? ` · ${cardSet.release_date}`
                                    : ''}
                            </p>
                        </div>
                    </div>
                )}
            </div>
        );
    }
    return (
        <dl className="mt-4 grid grid-cols-2 gap-3 text-sm">
            {Object.entries(detail)
                .filter(
                    ([key, value]) =>
                        value !== null &&
                        !['product_id', 'created_at', 'updated_at'].includes(
                            key,
                        ),
                )
                .map(([key, value]) => (
                    <div key={key}>
                        <dt className="text-xs text-muted-foreground">
                            {key.replaceAll('_', ' ')}
                        </dt>
                        <dd className="mt-1 font-medium">
                            {displayValue(value)}
                        </dd>
                    </div>
                ))}
        </dl>
    );
}

function displayValue(value: unknown): string {
    if (value === null || value === undefined || value === '') return '—';
    if (typeof value === 'object') return JSON.stringify(value) ?? '';
    if (
        typeof value === 'string' ||
        typeof value === 'number' ||
        typeof value === 'boolean'
    )
        return value.toString();
    return '';
}
