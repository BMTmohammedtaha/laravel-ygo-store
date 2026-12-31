import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type Card = {
    ulid: string;
    name: string;
    slug: string;
    image_path: string | null;
    card_type: string;
    attribute: string | null;
    archetype?: { name: string } | null;
    printings_count: number;
};
export default function CardsIndex({
    cards,
    types,
    filters,
}: {
    cards: {
        data: Card[];
        links: { url: string | null; label: string; active: boolean }[];
    };
    types: Record<string, string>;
    filters: Record<string, string>;
}) {
    const [search, setSearch] = useState(filters.search ?? '');
    const submit = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            '/admin/cards',
            { search, card_type: filters.card_type },
            { preserveState: true },
        );
    };
    return (
        <>
            <Head title="Cards" />
            <main className="space-y-5">
                <header className="flex items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            Card database
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Manage canonical cards and their set printings.
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Link
                            href="/admin/card-imports"
                            className="rounded-md border px-3 py-2 text-sm"
                        >
                            Import CSV/JSON
                        </Link>
                        <Link
                            href="/admin/cards/create"
                            className="rounded-md bg-primary px-3 py-2 text-sm text-primary-foreground"
                        >
                            Add card
                        </Link>
                    </div>
                </header>
                <form onSubmit={submit} className="flex flex-wrap gap-2">
                    <input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Search cards"
                        className="min-w-60 rounded-md border bg-background px-3 py-2 text-sm"
                    />
                    <select
                        aria-label="Card type"
                        value={filters.card_type ?? ''}
                        onChange={(event) =>
                            router.get('/admin/cards', {
                                search,
                                card_type: event.target.value,
                            })
                        }
                        className="rounded-md border bg-background px-3 py-2 text-sm"
                    >
                        <option value="">All types</option>
                        {Object.entries(types).map(([key, value]) => (
                            <option key={key} value={key}>
                                {value}
                            </option>
                        ))}
                    </select>
                    <button className="rounded-md border px-3 py-2 text-sm">
                        Search
                    </button>
                </form>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[600px] text-left text-sm">
                        <thead className="bg-muted/50">
                            <tr>
                                <th className="p-3">Card</th>
                                <th className="p-3">Type</th>
                                <th className="p-3">Attribute</th>
                                <th className="p-3">Archetype</th>
                                <th className="p-3">Printings</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {cards.data.map((card) => (
                                <tr key={card.ulid}>
                                    <td className="p-3">
                                        <div className="flex items-center gap-3">
                                            {card.image_path ? (
                                                <img
                                                    src={`/storage/${card.image_path}`}
                                                    alt=""
                                                    className="size-12 shrink-0 rounded-md border bg-muted object-cover"
                                                />
                                            ) : (
                                                <div
                                                    aria-hidden="true"
                                                    className="flex size-12 shrink-0 items-center justify-center rounded-md border bg-muted text-[10px] text-muted-foreground"
                                                >
                                                    No image
                                                </div>
                                            )}
                                            <Link
                                                href={`/admin/cards/${card.slug}`}
                                                className="font-medium underline"
                                            >
                                                {card.name}
                                            </Link>
                                        </div>
                                    </td>
                                    <td className="p-3">
                                        {types[card.card_type] ??
                                            card.card_type}
                                    </td>
                                    <td className="p-3">
                                        {card.attribute ?? '—'}
                                    </td>
                                    <td className="p-3">
                                        {card.archetype?.name ?? '—'}
                                    </td>
                                    <td className="p-3">
                                        {card.printings_count}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {cards.data.length === 0 && (
                        <p className="p-8 text-center text-sm text-muted-foreground">
                            No cards found.
                        </p>
                    )}
                </div>
                <nav className="flex gap-1">
                    {cards.links.map((link, index) => (
                        <button
                            key={index}
                            disabled={!link.url}
                            onClick={() => link.url && router.visit(link.url)}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                            className={`rounded border px-3 py-1 text-sm ${link.active ? 'bg-primary text-primary-foreground' : ''}`}
                        />
                    ))}
                </nav>
            </main>
        </>
    );
}
