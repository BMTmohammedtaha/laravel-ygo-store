import { Head, Link } from '@inertiajs/react';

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
    image_path: string | null;
    archetype: string | null;
};

type Paginated<T> = {
    data: T[];
};

type Props = {
    cards: Paginated<Card>;
};

export default function CardsIndex({ cards }: Props) {
    return (
        <>
            <Head title="Cards" />
            <main className="mx-auto max-w-6xl p-6">
                <h1 className="mb-6 text-2xl font-semibold">Cards</h1>
                {cards.data.length === 0 ? (
                    <p>No cards available.</p>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {cards.data.map((card) => (
                            <article
                                key={card.id}
                                className="rounded-lg border p-4"
                            >
                                <h2 className="font-medium">
                                    <Link href={`/cards/${card.slug}`}>
                                        {card.name}
                                    </Link>
                                </h2>
                                <p className="text-sm text-neutral-500">
                                    {card.card_type}
                                    {card.archetype
                                        ? ` · ${card.archetype}`
                                        : ''}
                                </p>
                            </article>
                        ))}
                    </div>
                )}
            </main>
        </>
    );
}
