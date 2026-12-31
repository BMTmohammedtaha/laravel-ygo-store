import { Head, Link, router, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import InputError from '@/components/input-error';
import ConfirmDialog from '@/components/confirm-dialog';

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
    const { errors } = usePage().props as { errors?: Record<string, string> };
    const [search, setSearch] = useState(filters.search ?? '');
    const [selected, setSelected] = useState<string[]>([]);
    const [confirmDelete, setConfirmDelete] = useState(false);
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
                <InputError message={errors?.ids} />
                <div className="overflow-x-auto rounded-lg border">
                    {selected.length > 0 && (
                        <div className="flex items-center justify-between gap-3 border-b bg-muted/30 px-3 py-2 text-sm">
                            <span>
                                {selected.length} card
                                {selected.length === 1 ? '' : 's'} selected
                            </span>
                            <button
                                type="button"
                                onClick={() => setConfirmDelete(true)}
                                className="rounded-md bg-destructive px-3 py-1.5 font-medium text-destructive-foreground"
                            >
                                Delete selected
                            </button>
                        </div>
                    )}
                    <table className="w-full min-w-[600px] text-left text-sm">
                        <thead className="bg-muted/50">
                            <tr>
                                <th className="w-10 p-3">
                                    <input
                                        type="checkbox"
                                        aria-label="Select all cards on this page"
                                        checked={
                                            cards.data.length > 0 &&
                                            cards.data.every((card) =>
                                                selected.includes(card.ulid),
                                            )
                                        }
                                        onChange={(event) =>
                                            setSelected(
                                                event.target.checked
                                                    ? Array.from(
                                                          new Set([
                                                              ...selected,
                                                              ...cards.data.map(
                                                                  (card) =>
                                                                      card.ulid,
                                                              ),
                                                          ]),
                                                      )
                                                    : selected.filter(
                                                          (id) =>
                                                              !cards.data.some(
                                                                  (card) =>
                                                                      card.ulid ===
                                                                      id,
                                                              ),
                                                      ),
                                            )
                                        }
                                    />
                                </th>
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
                                        <input
                                            type="checkbox"
                                            aria-label={`Select ${card.name}`}
                                            checked={selected.includes(
                                                card.ulid,
                                            )}
                                            onChange={(event) =>
                                                setSelected(
                                                    event.target.checked
                                                        ? [
                                                              ...selected,
                                                              card.ulid,
                                                          ]
                                                        : selected.filter(
                                                              (id) =>
                                                                  id !==
                                                                  card.ulid,
                                                          ),
                                                )
                                            }
                                        />
                                    </td>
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
                <ConfirmDialog
                    open={confirmDelete}
                    onOpenChange={setConfirmDelete}
                    title={`Delete ${selected.length} selected card${selected.length === 1 ? '' : 's'}?`}
                    description="Their unused printings will also be deleted. Cards linked to products, decks, or lots will block the entire action."
                    confirmLabel="Delete cards"
                    destructive
                    onConfirm={() =>
                        router.post(
                            '/admin/cards/bulk-delete',
                            { ids: selected },
                            {
                                onSuccess: () => {
                                    setSelected([]);
                                    setConfirmDelete(false);
                                },
                            },
                        )
                    }
                />
            </main>
        </>
    );
}
