import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import RarityBadge from '@/components/store/rarity-badge';
import ConfirmDialog from '@/components/confirm-dialog';

type Printing = {
    id: number;
    card_set_id: number;
    set_name: string;
    set_code: string;
    card_number: string;
    rarity: string;
    language: string;
    edition: string;
};
type Card = {
    slug: string;
    name: string;
    card_type: string;
    attribute: string | null;
    level: number | null;
    rank: number | null;
    link_rating: number | null;
    atk: number | null;
    def: number | null;
    card_text: string | null;
    description: string | null;
    archetype?: { name: string } | null;
};
type Option = { id: number; name: string; code?: string };
export default function CardShow({
    card,
    printings,
    sets,
    rarities,
    languages,
}: {
    card: Card;
    printings: Printing[];
    sets: Option[];
    rarities: Option[];
    languages: Option[];
}) {
    const [deletePrinting, setDeletePrinting] = useState<Printing | null>(null);
    const form = useForm({
        card_set_id: '',
        set_code: '',
        card_number: '',
        rarity_id: '',
        language_id: '',
        edition: 'unlimited',
    });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(`/admin/cards/${card.slug}/printings`);
    };
    return (
        <>
            <Head title={card.name} />
            <main className="space-y-6">
                <div className="flex justify-between gap-3">
                    <div>
                        <Link href="/admin/cards" className="text-sm underline">
                            ← Cards
                        </Link>
                        <h1 className="mt-2 text-2xl font-semibold">
                            {card.name}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {card.card_type}
                            {card.attribute ? ` · ${card.attribute}` : ''}
                            {card.archetype ? ` · ${card.archetype.name}` : ''}
                        </p>
                    </div>
                    <Link
                        href={`/admin/cards/${card.slug}/edit`}
                        className="h-fit rounded-md border px-3 py-2 text-sm"
                    >
                        Edit card
                    </Link>
                </div>
                <section className="rounded-lg border p-5">
                    <h2 className="font-semibold">Card details</h2>
                    <p className="mt-3 text-sm whitespace-pre-wrap">
                        {card.card_text || card.description || 'No card text.'}
                    </p>
                    <dl className="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                        {[
                            ['Level', card.level],
                            ['Rank', card.rank],
                            ['Link', card.link_rating],
                            ['ATK', card.atk],
                            ['DEF', card.def],
                        ].map(([key, value]) => (
                            <div key={String(key)}>
                                <dt className="text-xs text-muted-foreground">
                                    {key}
                                </dt>
                                <dd>{value ?? '—'}</dd>
                            </div>
                        ))}
                    </dl>
                </section>
                <section className="space-y-4 rounded-lg border p-5">
                    <h2 className="font-semibold">Printings</h2>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[600px] text-left text-sm">
                            <thead className="bg-muted/50">
                                <tr>
                                    {[
                                        'Set',
                                        'Number',
                                        'Rarity',
                                        'Language',
                                        'Edition',
                                        '',
                                    ].map((text) => (
                                        <th className="p-2" key={text}>
                                            {text}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {printings.map((printing) => (
                                    <tr key={printing.id}>
                                        <td className="p-2">
                                            {printing.set_name} (
                                            {printing.set_code})
                                        </td>
                                        <td className="p-2">
                                            {printing.card_number}
                                        </td>
                                        <td className="p-2">
                                            <RarityBadge
                                                rarity={printing.rarity}
                                            />
                                        </td>
                                        <td className="p-2">
                                            {printing.language}
                                        </td>
                                        <td className="p-2">
                                            {printing.edition}
                                        </td>
                                        <td className="p-2">
                                            <button
                                                className="underline"
                                                onClick={() =>
                                                    setDeletePrinting(printing)
                                                }
                                            >
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <form
                        onSubmit={submit}
                        className="grid gap-3 border-t pt-4 sm:grid-cols-3"
                    >
                        <Select
                            label="Set"
                            value={form.data.card_set_id}
                            options={sets}
                            onChange={(value) =>
                                form.setData('card_set_id', value)
                            }
                        />
                        <Field
                            label="Set code"
                            value={form.data.set_code}
                            onChange={(value) =>
                                form.setData('set_code', value)
                            }
                        />
                        <Field
                            label="Card number"
                            value={form.data.card_number}
                            onChange={(value) =>
                                form.setData('card_number', value)
                            }
                        />
                        <Select
                            label="Rarity"
                            value={form.data.rarity_id}
                            options={rarities}
                            onChange={(value) =>
                                form.setData('rarity_id', value)
                            }
                        />
                        <Select
                            label="Language"
                            value={form.data.language_id}
                            options={languages}
                            onChange={(value) =>
                                form.setData('language_id', value)
                            }
                        />
                        <label className="text-sm">
                            Edition
                            <select
                                value={form.data.edition}
                                onChange={(event) =>
                                    form.setData('edition', event.target.value)
                                }
                                className="mt-1 block w-full rounded border bg-background px-3 py-2"
                            >
                                <option value="first_edition">
                                    First edition
                                </option>
                                <option value="unlimited">Unlimited</option>
                                <option value="limited">Limited</option>
                            </select>
                        </label>
                        <button
                            disabled={form.processing}
                            className="w-fit rounded bg-primary px-3 py-2 text-sm text-primary-foreground"
                        >
                            Add printing
                        </button>
                    </form>
                </section>
                <ConfirmDialog
                    open={deletePrinting !== null}
                    onOpenChange={(open) => !open && setDeletePrinting(null)}
                    title="Delete this printing?"
                    description="A printing linked to a product or deck cannot be deleted."
                    confirmLabel="Delete printing"
                    destructive
                    onConfirm={() => {
                        if (!deletePrinting) return;
                        router.delete(
                            `/admin/cards/${card.slug}/printings/${deletePrinting.id}`,
                            { onSuccess: () => setDeletePrinting(null) },
                        );
                    }}
                />
            </main>
        </>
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
    options: Option[];
    onChange: (value: string) => void;
}) {
    return (
        <label className="text-sm">
            {label}
            <select
                required
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="mt-1 block w-full rounded border bg-background px-3 py-2"
            >
                <option value="">Choose one</option>
                {options.map((option) => (
                    <option key={option.id} value={option.id}>
                        {option.name}
                        {option.code ? ` (${option.code})` : ''}
                    </option>
                ))}
            </select>
        </label>
    );
}
function Field({
    label,
    value,
    onChange,
}: {
    label: string;
    value: string;
    onChange: (value: string) => void;
}) {
    return (
        <label className="text-sm">
            {label}
            <input
                required
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="mt-1 block w-full rounded border bg-background px-3 py-2"
            />
        </label>
    );
}
