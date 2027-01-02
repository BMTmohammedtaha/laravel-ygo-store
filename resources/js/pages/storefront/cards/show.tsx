import { Head, Link } from '@inertiajs/react';
import AddToCartButton from '@/components/store/add-to-cart-button';
import ArtworkGallery, {
    type GalleryArtwork,
} from '@/components/store/artwork-gallery';
import LanguageFlag from '@/components/store/language-flag';
import Pagination, {
    type PaginationPaginator,
} from '@/components/store/pagination';
import RarityBadge from '@/components/store/rarity-badge';
import StorefrontLayout from '@/layouts/storefront-layout';
import { formatAmount } from '@/lib/format';
import { useT } from '@/lib/i18n';

type Card = {
    name: string;
    card_type: string;
    monster_type: string | null;
    attribute: string | null;
    level: number | null;
    rank: number | null;
    link_rating: number | null;
    atk: number | null;
    def: number | null;
    card_text: string | null;
    description: string | null;
    image_path: string | null;
    artworks?: GalleryArtwork[];
    archetype: string | null;
};
type Listing = {
    id: number;
    ulid: string;
    name: string;
    price_cents: number;
    stock_quantity: number;
    is_purchasable: boolean;
    availability: string;
    image_path: string | null;
    condition: string | null;
    set_name: string | null;
    set_code: string | null;
    rarity: string | null;
    language: string | null;
    edition: string | null;
};
export default function CardShow({
    card,
    printings,
    listings,
    meta,
}: {
    card: Card;
    printings: PaginationPaginator & {
        data: {
            set: string | null;
            set_code: string;
            card_number: string;
            rarity: string | null;
            language: string | null;
            edition: string;
            set_image: string | null;
        }[];
    };
    listings: PaginationPaginator & { data: Listing[] };
    meta: { title: string; description: string };
}) {
    const t = useT();
    return (
        <StorefrontLayout>
            <Head title={meta.title}>
                <meta name="description" content={meta.description} />
                <link rel="canonical" href={window.location.href} />
                <meta property="og:title" content={meta.title} />
                <meta property="og:description" content={meta.description} />
            </Head>
            <main className="mx-auto max-w-7xl px-4 py-9 sm:px-6">
                <p className="mb-6 text-sm text-muted-foreground">
                    <Link href="/">{t('public.home')}</Link> /{' '}
                    <Link href="/cards">{t('public.cards')}</Link> / {card.name}
                </p>
                <div className="grid gap-8 lg:grid-cols-[340px_minmax(0,1fr)]">
                    <ArtworkGallery
                        artworks={card.artworks ?? []}
                        fallbackPath={card.image_path}
                        alt={card.name}
                        aspect="card"
                        unavailableText={t('card.image_unavailable')}
                    />
                    <section>
                        <p className="text-sm font-semibold text-primary">
                            {card.card_type.replaceAll('_', ' ')}
                        </p>
                        <h1 className="mt-2 text-4xl font-semibold">
                            {card.name}
                        </h1>
                        <dl className="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            {[
                                [t('product.attribute'), card.attribute],
                                [t('catalog.monster_type'), card.monster_type],
                                ['Level', card.level],
                                ['Rank', card.rank],
                                [t('card.link_rating'), card.link_rating],
                                ['ATK', card.atk],
                                ['DEF', card.def],
                                [t('catalog.archetype'), card.archetype],
                            ]
                                .filter(
                                    ([, value]) =>
                                        value !== null && value !== undefined,
                                )
                                .map(([label, value]) => (
                                    <div
                                        key={String(label)}
                                        className="rounded-xl border p-3"
                                    >
                                        <dt className="text-xs text-muted-foreground">
                                            {label}
                                        </dt>
                                        <dd className="mt-1 text-sm font-semibold">
                                            {value}
                                        </dd>
                                    </div>
                                ))}
                        </dl>
                        {card.description && (
                            <p className="mt-6 text-muted-foreground">
                                {card.description}
                            </p>
                        )}
                        {card.card_text && (
                            <p className="mt-4 rounded-xl bg-muted/50 p-4 text-sm leading-6 whitespace-pre-wrap">
                                {card.card_text}
                            </p>
                        )}
                    </section>
                </div>
                <section className="mt-14">
                    <h2 className="text-2xl font-semibold">
                        {t('card.available_listings')}
                    </h2>
                    {listings.data.length ? (
                        <div className="mt-4 overflow-x-auto rounded-2xl border">
                            <table className="w-full min-w-[700px] text-left text-sm">
                                <thead className="bg-muted/60 text-xs tracking-wide text-muted-foreground uppercase">
                                    <tr>
                                        <th className="p-4">
                                            {t('card.listing')}
                                        </th>
                                        <th className="p-4">
                                            {t('public.printing')}
                                        </th>
                                        <th className="p-4">
                                            {t('public.condition')}
                                        </th>
                                        <th className="p-4">
                                            {t('public.availability')}
                                        </th>
                                        <th className="p-4 text-right">
                                            {t('card.price')}
                                        </th>
                                        <th className="p-4">
                                            {t('public.action')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {listings.data.map((listing) => (
                                        <tr
                                            key={listing.id}
                                            className="border-t"
                                        >
                                            <td className="p-4">
                                                <Link
                                                    href={`/products/${listing.ulid}`}
                                                    className="font-medium hover:text-primary"
                                                >
                                                    {listing.name}
                                                </Link>
                                            </td>
                                            <td className="p-4">
                                                {listing.set_code} ·{' '}
                                                <RarityBadge
                                                    rarity={listing.rarity}
                                                    className="mx-1 align-middle"
                                                />{' '}
                                                · {listing.edition} ·{' '}
                                                <LanguageFlag
                                                    language={listing.language}
                                                />
                                            </td>
                                            <td className="p-4">
                                                {listing.condition || '—'}
                                            </td>
                                            <td className="p-4">
                                                {listing.stock_quantity > 0
                                                    ? t(
                                                        'catalog.quantity_in_stock',
                                                        {
                                                            count: listing.stock_quantity,
                                                        },
                                                    )
                                                    : t('catalog.out_of_stock')}
                                            </td>
                                            <td className="p-4 text-right font-semibold">
                                                DA{' '}
                                                {formatAmount(
                                                    listing.price_cents / 100,
                                                )}
                                            </td>
                                            <td className="p-4">
                                                <AddToCartButton
                                                    product={listing}
                                                    compact
                                                />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <p className="mt-4 rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                            {t('card.no_listings')}
                        </p>
                    )}
                    <Pagination paginator={listings} className="mt-4" />
                </section>
                <section className="mt-12">
                    <h2 className="text-2xl font-semibold">
                        {t('card.printings')}
                    </h2>
                    {printings.data.length ? (
                        <div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {printings.data.map((printing, index) => (
                                <article
                                    key={`${printing.set_code}-${index}`}
                                    className="rounded-xl border p-4 flex flex-col items-center gap-2"
                                >
                                    {printing.set_image ? (
                                        <img
                                            src={`/storage/${printing.set_image}`}
                                            alt={printing.set ?? t('card.set')}
                                            className="w-24 h-24 object-contain rounded-lg border"
                                        />
                                    ) :
                                        (<img
                                            src={`/storage/icons/box.png`}
                                            alt={printing.set ?? t('card.set')}
                                            className="w-24 h-24 object-contain rounded-lg border"
                                        />)
                                    }
                                    <p className="font-medium">
                                        {printing.set || t('card.set')}{' '}
                                        <span className="text-muted-foreground">
                                            {printing.set_code}
                                        </span>
                                    </p>
                                    <p className="mt-2 text-sm text-muted-foreground">
                                        #{printing.card_number} ·{' '}
                                        <RarityBadge
                                            rarity={printing.rarity}
                                            className="mx-1 align-middle"
                                        />{' '}
                                        ·{' '}
                                        <LanguageFlag
                                            language={printing.language}
                                        />{' '}
                                        · {printing.edition}
                                    </p>
                                </article>
                            ))}
                        </div>
                    ) : (
                        <p className="mt-3 text-sm text-muted-foreground">
                            {t('card.no_printings')}
                        </p>
                    )}
                    <Pagination paginator={printings} className="mt-4" />
                </section>
            </main>
        </StorefrontLayout>
    );
}
