import { Head, Link, useForm } from '@inertiajs/react';

type Card = {
    id: number;
    name: string;
    slug: string;
    status: string;
    card_type: string;
    attribute: string | null;
    level: number | null;
    rank: number | null;
    link_rating: number | null;
    atk: number | null;
    def: number | null;
    card_text: string | null;
    description: string | null;
    image_path: string | null;
    archetype: string | null;
};

type Listing = {
    id: number;
    ulid: string;
    name: string;
    price_cents: number;
    stock_quantity: number;
    availability: string;
    condition: string | null;
    set_name: string | null;
    set_code: string | null;
    rarity: string | null;
    language: string | null;
    image_path: string | null;
};

type Props = {
    card: Card;
    listings: Listing[];
};

export default function CardShow({ card, listings }: Props) {
    return (
        <>
            <Head title={card.name} />
            <main className="mx-auto max-w-4xl p-6">
                <Link href="/cards" className="text-sm text-neutral-500">
                    Back to cards
                </Link>
                <h1 className="mt-2 text-2xl font-semibold">{card.name}</h1>
                <p className="text-sm text-neutral-500">
                    {card.card_type}
                    {card.archetype ? ` · ${card.archetype}` : ''}
                </p>
                {card.card_text && <p className="mt-4">{card.card_text}</p>}
                <h2 className="mt-8 mb-3 text-lg font-medium">Listings</h2>
                {listings.length === 0 ? (
                    <p>No active listings.</p>
                ) : (
                    <div className="space-y-3">
                        {listings.map((listing) => (
                            <ListingRow key={listing.id} listing={listing} />
                        ))}
                    </div>
                )}
            </main>
        </>
    );
}

function ListingRow({ listing }: { listing: Listing }) {
    const form = useForm({
        product_id: listing.id,
        quantity: 1,
    });

    return (
        <div className="flex items-center justify-between rounded-lg border p-4">
            <div>
                <p className="font-medium">
                    <Link href={`/products/${listing.ulid}`}>
                        {listing.name}
                    </Link>
                </p>
                <p className="text-sm text-neutral-500">
                    {[listing.condition, listing.rarity, listing.language]
                        .filter(Boolean)
                        .join(' · ')}
                </p>
                <p className="text-sm">
                    {(listing.price_cents / 100).toFixed(2)} USD ·{' '}
                    {listing.stock_quantity} in stock
                </p>
            </div>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post('/cart/items');
                }}
            >
                <button
                    type="submit"
                    disabled={form.processing || listing.stock_quantity < 1}
                    className="rounded border px-3 py-1 text-sm"
                >
                    Add to cart
                </button>
            </form>
        </div>
    );
}
