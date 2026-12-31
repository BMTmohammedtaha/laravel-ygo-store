import { Head, router, useForm, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
type Item = {
    id: number;
    name: string;
    slug?: string;
    code?: string;
    abbreviation?: string;
    sort_order?: number;
    is_active?: boolean;
    product_type?: string | null;
    parent_id?: number | null;
    products_count?: number;
    children_count?: number;
};
export default function ReferenceIndex({
    kind,
    items,
    types,
}: {
    kind: string;
    items: Item[];
    types: Record<string, string>;
}) {
    const label = kind.replaceAll('-', ' ').replace(/s$/, '');
    return (
        <>
            <Head title={`${label} reference data`} />
            <main className="space-y-5">
                <header>
                    <h1 className="text-2xl font-semibold capitalize">
                        {kind === 'categories' ? 'Product categories' : kind}
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Edit catalog references used by cards and products.
                    </p>
                </header>
                <ReferenceForm kind={kind} types={types} />
                <div className="space-y-2">
                    {items.map((item) => (
                        <ReferenceRow
                            key={item.id}
                            item={item}
                            kind={kind}
                            types={types}
                        />
                    ))}
                </div>
                {items.length === 0 && (
                    <p className="rounded border p-8 text-center text-sm text-muted-foreground">
                        No reference data found.
                    </p>
                )}
            </main>
        </>
    );
}
function ReferenceForm({
    kind,
    types,
}: {
    kind: string;
    types: Record<string, string>;
}) {
    const label = kind.replace(/s$/, '');
    const form = useForm({
        name: '',
        code: '',
        abbreviation: '',
        description: '',
        sort_order: 0,
        is_active: true,
        product_type: '',
        parent_id: '' as number | '',
    });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(`/admin/${kind}`);
    };
    return (
        <form
            onSubmit={submit}
            className="grid gap-3 rounded-lg border p-4 sm:grid-cols-2 lg:grid-cols-5"
        >
            <Field
                label="Name"
                value={form.data.name}
                onChange={(value) => form.setData('name', value)}
                required
            />
            {kind === 'languages' && (
                <Field
                    label="Code"
                    value={form.data.code}
                    onChange={(value) => form.setData('code', value)}
                    required
                />
            )}
            {kind === 'conditions' && (
                <Field
                    label="Abbreviation"
                    value={form.data.abbreviation}
                    onChange={(value) => form.setData('abbreviation', value)}
                    required
                />
            )}
            {['rarities', 'conditions', 'languages', 'categories'].includes(
                kind,
            ) && (
                <Field
                    label="Sort order"
                    type="number"
                    value={String(form.data.sort_order)}
                    onChange={(value) =>
                        form.setData('sort_order', Number(value))
                    }
                />
            )}
            {kind === 'categories' && (
                <label className="text-sm">
                    Product type
                    <select
                        value={form.data.product_type}
                        onChange={(event) =>
                            form.setData('product_type', event.target.value)
                        }
                        className="mt-1 block w-full rounded border bg-background px-3 py-2"
                    >
                        <option value="">Any type</option>
                        {Object.entries(types).map(([value, name]) => (
                            <option key={value} value={value}>
                                {name}
                            </option>
                        ))}
                    </select>
                </label>
            )}
            {kind === 'categories' && (
                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={form.data.is_active}
                        onChange={(event) =>
                            form.setData('is_active', event.target.checked)
                        }
                    />{' '}
                    Active
                </label>
            )}
            <button
                disabled={form.processing}
                className="rounded bg-primary px-3 py-2 text-sm text-primary-foreground"
            >
                Add {label}
            </button>
        </form>
    );
}
function ReferenceRow({
    item,
    kind,
    types,
}: {
    item: Item;
    kind: string;
    types: Record<string, string>;
}) {
    const [confirmDelete, setConfirmDelete] = useState(false);
    const { errors } = usePage().props as { errors?: Record<string, string> };
    const form = useForm({
        name: item.name,
        code: item.code ?? '',
        abbreviation: item.abbreviation ?? '',
        sort_order: item.sort_order ?? 0,
        is_active: item.is_active ?? true,
        product_type: item.product_type ?? '',
    });
    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.patch(`/admin/${kind}/${item.id}`);
    };
    return (
        <form
            onSubmit={submit}
            className="grid items-center gap-2 rounded-lg border p-3 sm:grid-cols-[minmax(150px,1fr)_100px_100px_auto]"
        >
            <Field
                label="Name"
                value={form.data.name}
                onChange={(value) => form.setData('name', value)}
            />
            {kind === 'languages' && (
                <Field
                    label="Code"
                    value={form.data.code}
                    onChange={(value) => form.setData('code', value)}
                />
            )}
            {kind === 'conditions' && (
                <Field
                    label="Abbr."
                    value={form.data.abbreviation}
                    onChange={(value) => form.setData('abbreviation', value)}
                />
            )}
            {['rarities', 'conditions', 'languages'].includes(kind) && (
                <Field
                    label="Order"
                    type="number"
                    value={String(form.data.sort_order)}
                    onChange={(value) =>
                        form.setData('sort_order', Number(value))
                    }
                />
            )}
            {kind === 'categories' && (
                <label className="text-xs">
                    Type
                    <select
                        value={form.data.product_type}
                        onChange={(event) =>
                            form.setData('product_type', event.target.value)
                        }
                        className="mt-1 w-full rounded border bg-background px-2 py-2"
                    >
                        {Object.entries({ '': 'Any type', ...types }).map(
                            ([value, name]) => (
                                <option key={value} value={value}>
                                    {name}
                                </option>
                            ),
                        )}
                    </select>
                </label>
            )}
            <div className="flex gap-3">
                <button
                    disabled={form.processing}
                    className="text-sm underline"
                >
                    Save
                </button>
                <button
                    type="button"
                    onClick={() => setConfirmDelete(true)}
                    className="text-sm text-destructive underline"
                >
                    Delete
                </button>
            </div>
            <ConfirmDialog
                open={confirmDelete}
                onOpenChange={setConfirmDelete}
                title={`Delete ${item.name}?`}
                description={
                    errors?.reference ??
                    (kind === 'categories'
                        ? 'Products will become uncategorized and child categories will move to the top level.'
                        : 'This reference item can only be deleted when it is not used elsewhere.')
                }
                confirmLabel="Delete"
                destructive
                onConfirm={() =>
                    router.delete(`/admin/${kind}/${item.id}`, {
                        onSuccess: () => setConfirmDelete(false),
                    })
                }
            />
        </form>
    );
}
function Field({
    label,
    value,
    onChange,
    type = 'text',
    required = false,
}: {
    label: string;
    value: string;
    onChange: (value: string) => void;
    type?: string;
    required?: boolean;
}) {
    return (
        <label className="text-xs capitalize">
            {label}
            <input
                required={required}
                type={type}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="mt-1 block w-full rounded border bg-background px-2 py-2 text-sm"
            />
        </label>
    );
}
