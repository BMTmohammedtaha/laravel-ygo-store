import { Head, Link } from '@inertiajs/react';
import AddToCartButton from '@/components/store/add-to-cart-button';
import StorefrontLayout from '@/layouts/storefront-layout';
import { formatAmount } from '@/lib/format';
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
    products: Product[];
    cards: Card[];
    sets: Set[];
    meta: { title: string; description: string };
    noindex: boolean;
}) {
    return (
        <StorefrontLayout>
            <Head title={meta.title}>
                <meta name="description" content={meta.description} />
                {noindex && <meta name="robots" content="noindex,follow" />}
            </Head>
            <main className="mx-auto max-w-7xl px-4 py-10 sm:px-6">
                <p className="text-sm text-muted-foreground">Search results</p>
                <h1 className="mt-2 text-3xl font-semibold">
                    {term ? `Results for “${term}”` : 'Search the catalog'}
                </h1>
                {!term && (
                    <p className="mt-2 text-muted-foreground">
                        Enter a card name, set code, card number, or product
                        name in the search field above.
                    </p>
                )}
                {cards.length > 0 && (
                    <section className="mt-10">
                        <h2 className="text-xl font-semibold">Cards</h2>
                        <div className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                            {cards.map((card) => (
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
                {products.length > 0 && (
                    <section className="mt-10">
                        <h2 className="text-xl font-semibold">Products</h2>
                        <div className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                            {products.map((product) => (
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
                {sets.length > 0 && (
                    <section className="mt-10">
                        <h2 className="text-xl font-semibold">Card sets</h2>
                        <div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {sets.map((set) => (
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
                {term && products.length + cards.length + sets.length === 0 && (
                    <div className="mt-8 rounded-2xl border border-dashed p-10 text-center">
                        <h2 className="font-semibold">No matches found</h2>
                        <p className="mt-2 text-sm text-muted-foreground">
                            Check the spelling or try a different card name, set
                            code, or product.
                        </p>
                    </div>
                )}
            </main>
        </StorefrontLayout>
    );
}
