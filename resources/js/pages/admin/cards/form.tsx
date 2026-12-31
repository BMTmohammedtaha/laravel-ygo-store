import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type Card = {
    id: number;
    slug: string;
    name: string;
    card_type: string;
    monster_type: string | null;
    attribute: string | null;
    level: number | null;
    rank: number | null;
    link_rating: number | null;
    atk: number | null;
    def: number | null;
    archetype_id: number | null;
    card_text: string | null;
    description: string | null;
    image_source_url: string | null;
    status: string;
};
type Data = {
    name: string;
    card_type: string;
    monster_type: string;
    attribute: string;
    level: number | '';
    rank: number | '';
    link_rating: number | '';
    atk: number | '';
    def: number | '';
    archetype_id: number | '';
    card_text: string;
    description: string;
    image_source_url: string;
    status: string;
};
export default function CardForm({
    mode,
    card,
    types,
    attributes,
    archetypes,
}: {
    mode: 'create' | 'edit';
    card: Card | null;
    types: Record<string, string>;
    attributes: Record<string, string>;
    archetypes: { id: number; name: string }[];
}) {
    const form = useForm<Data>({
        name: card?.name ?? '',
        card_type: card?.card_type ?? 'effect_monster',
        monster_type: card?.monster_type ?? '',
        attribute: card?.attribute ?? '',
        level: card?.level ?? '',
        rank: card?.rank ?? '',
        link_rating: card?.link_rating ?? '',
        atk: card?.atk ?? '',
        def: card?.def ?? '',
        archetype_id: card?.archetype_id ?? '',
        card_text: card?.card_text ?? '',
        description: card?.description ?? '',
        image_source_url: card?.image_source_url ?? '',
        status: card?.status ?? 'active',
    });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (mode === 'create') {
            form.post('/admin/cards');
        } else {
            form.put(`/admin/cards/${card?.slug}`);
        }
    };
    const input = (key: keyof Data, label: string, type = 'text') => (
        <label className="block text-sm capitalize">
            {label}
            <input
                type={type}
                value={String(form.data[key])}
                onChange={(event) =>
                    form.setData(
                        key,
                        (type === 'number'
                            ? Number(event.target.value)
                            : event.target.value) as never,
                    )
                }
                className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
            />
            {form.errors[key] && (
                <span className="text-xs text-destructive">
                    {String(form.errors[key])}
                </span>
            )}
        </label>
    );
    return (
        <>
            <Head
                title={mode === 'create' ? 'Add card' : `Edit ${card?.name}`}
            />
            <main className="mx-auto w-full max-w-4xl space-y-5">
                <Link href="/admin/cards" className="text-sm underline">
                    ← Cards
                </Link>
                <h1 className="text-2xl font-semibold">
                    {mode === 'create' ? 'Add card' : 'Edit card'}
                </h1>
                <form
                    onSubmit={submit}
                    className="space-y-5 rounded-lg border p-5"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        {input('name', 'Name')}
                        <Select
                            label="Card type"
                            value={form.data.card_type}
                            options={types}
                            onChange={(value) =>
                                form.setData('card_type', value)
                            }
                        />
                        <InputSelect
                            label="Attribute"
                            value={form.data.attribute}
                            options={attributes}
                            onChange={(value) =>
                                form.setData('attribute', value)
                            }
                            allowEmpty
                        />
                        <label className="text-sm">
                            Archetype
                            <select
                                value={form.data.archetype_id}
                                onChange={(event) =>
                                    form.setData(
                                        'archetype_id',
                                        event.target.value
                                            ? Number(event.target.value)
                                            : '',
                                    )
                                }
                                className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
                            >
                                <option value="">None</option>
                                {archetypes.map((item) => (
                                    <option value={item.id} key={item.id}>
                                        {item.name}
                                    </option>
                                ))}
                            </select>
                        </label>
                        {input('monster_type', 'Monster type')}
                        {input('level', 'Level', 'number')}
                        {input('rank', 'Rank', 'number')}
                        {input('link_rating', 'Link rating', 'number')}
                        {input('atk', 'ATK', 'number')}
                        {input('def', 'DEF', 'number')}
                        {input('image_source_url', 'Image source URL')}
                    </div>
                    <label className="block text-sm">
                        Card text
                        <textarea
                            value={form.data.card_text}
                            onChange={(event) =>
                                form.setData('card_text', event.target.value)
                            }
                            className="mt-1 block w-full rounded-md border bg-background p-3"
                        />
                    </label>
                    <label className="block text-sm">
                        Description
                        <textarea
                            value={form.data.description}
                            onChange={(event) =>
                                form.setData('description', event.target.value)
                            }
                            className="mt-1 block w-full rounded-md border bg-background p-3"
                        />
                    </label>
                    <Select
                        label="Status"
                        value={form.data.status}
                        options={{
                            active: 'Active',
                            pending_purchase: 'Pending purchase',
                            archived: 'Archived',
                        }}
                        onChange={(value) => form.setData('status', value)}
                    />
                    <div className="flex justify-end gap-2">
                        <Link
                            href="/admin/cards"
                            className="rounded-md border px-4 py-2 text-sm"
                        >
                            Cancel
                        </Link>
                        <button
                            disabled={form.processing}
                            className="rounded-md bg-primary px-4 py-2 text-sm text-primary-foreground"
                        >
                            Save card
                        </button>
                    </div>
                </form>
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
    options: Record<string, string>;
    onChange: (value: string) => void;
}) {
    return (
        <label className="text-sm">
            {label}
            <select
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
            >
                {Object.entries(options).map(([key, label]) => (
                    <option key={key} value={key}>
                        {label}
                    </option>
                ))}
            </select>
        </label>
    );
}
function InputSelect({
    label,
    value,
    options,
    onChange,
    allowEmpty = false,
}: {
    label: string;
    value: string;
    options: Record<string, string>;
    onChange: (value: string) => void;
    allowEmpty?: boolean;
}) {
    return (
        <label className="text-sm">
            {label}
            <select
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
            >
                {allowEmpty && <option value="">None</option>}
                {Object.entries(options).map(([key, label]) => (
                    <option key={key} value={key}>
                        {label}
                    </option>
                ))}
            </select>
        </label>
    );
}
