import { Head, Link } from '@inertiajs/react';
import AddToCartButton from '@/components/store/add-to-cart-button';
import Pagination, {
    type PaginationPaginator,
} from '@/components/store/pagination';
import StorefrontLayout from '@/layouts/storefront-layout';
import { formatAmount } from '@/lib/format';
import { useT } from '@/lib/i18n';
type Product = {
    id: number;
    name: string;
    ulid: string;
    price_cents: number;
    image_path: string | null;
    stock_quantity: number;
    is_purchasable: boolean;
};
type Card = { name: string; slug: string; image_path: string | null };
type Set = { id: number; name: string; code: string; slug: string };
export default function Search({
    term,
    products,
    cards,
    sets,
    meta,
    noindex,
}: {
    term: string;
    products: PaginationPaginator & { data: Product[] };
    cards: PaginationPaginator & { data: Card[] };
    sets: PaginationPaginator & { data: Set[] };
    meta: { title: string; description: string };
    noindex: boolean;
}) {
    const t = useT();
    return (
        <StorefrontLayout>
            <Head title={t('public.search_results')}>
                <meta name="description" content={meta.description} />
                {noindex && <meta name="robots" content="noindex,follow" />}
            </Head>
            <main className="mx-auto max-w-7xl px-4 py-10 sm:px-6">
                <p className="text-sm text-muted-foreground">
                    {t('public.search_results')}
                </p>
                <h1 className="mt-2 text-3xl font-semibold">
                    {term
                        ? t('public.results_for', { term })
                        : t('public.search_catalog')}
                </h1>
                {!term && (
                    <p className="mt-2 text-muted-foreground">
                        {t('public.search_hint')}
                    </p>
                )}
                {cards.data.length > 0 && (
                    <section className="mt-10">
                        <h2 className="text-xl font-semibold">
                            {t('public.cards')}
                        </h2>
                        <div className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                            {cards.data.map((card) => (
                                <Link
                                    key={card.slug}
                                    href={`/cards/${card.slug}`}
                                    className="overflow-hidden rounded-xl border"
                                >
                                    {card.image_path && (
                                        <img
                                            src={`/storage/${card.image_path}`}
                                            alt={card.name}
                                            className="aspect-[3/4] w-full object-cover"
                                        />
                                    )}
                                    <p className="p-3 text-sm font-medium">
                                        {card.name}
                                    </p>
                                </Link>
                            ))}
                        </div>
                    </section>
                )}
                <Pagination paginator={cards} />
                {products.data.length > 0 && (
                    <section className="mt-10">
                        <h2 className="text-xl font-semibold">
                            {t('public.products')}
                        </h2>
                        <div className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                            {products.data.map((product) => (
                                <article
                                    key={product.id}
                                    className="overflow-hidden rounded-xl border"
                                >
                                    <Link href={`/products/${product.ulid}`}>
                                        {product.image_path ? (
                                            <img
                                                src={`/storage/${product.image_path}`}
                                                alt={product.name}
                                                className="aspect-square w-full object-cover"
                                            />
                                        ) : (
                                            <div className="aspect-square bg-muted" />
                                        )}
                                        <div className="p-3">
                                            <p className="text-sm font-medium">
                                                {product.name}
                                            </p>
                                            <p className="mt-2 text-sm font-semibold">
                                                DA{' '}
                                                {formatAmount(
                                                    product.price_cents / 100,
                                                )}
                                            </p>
                                        </div>
                                    </Link>
                                    <div className="px-3 pb-3">
                                        <AddToCartButton
                                            product={product}
                                            compact
                                        />
                                    </div>
                                </article>
                            ))}
                        </div>
                    </section>
                )}
                <Pagination paginator={products} />
                {sets.data.length > 0 && (
                    <section className="mt-10">
                        <h2 className="text-xl font-semibold">
                            {t('public.card_sets')}
                        </h2>
                        <div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {sets.data.map((set) => (
                                <Link
                                    key={set.slug}
                                    href={`/advanced-search?card_set=${set.id}`}
                                    className="rounded-xl border p-4"
                                >
                                    <p className="text-sm font-semibold">
                                        {set.name}
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        {set.code}
                                    </p>
                                </Link>
                            ))}
                        </div>
                    </section>
                )}
                <Pagination paginator={sets} />
                {term &&
                    products.data.length +
                        cards.data.length +
                        sets.data.length ===
                        0 && (
                        <div className="mt-8 rounded-2xl border border-dashed p-10 text-center">
                            <h2 className="font-semibold">
                                {t('public.no_matches')}
                            </h2>
                            <p className="mt-2 text-sm text-muted-foreground">
                                {t('public.no_matches_hint')}
                            </p>
                        </div>
                    )}
            </main>
        </StorefrontLayout>
    );
}
