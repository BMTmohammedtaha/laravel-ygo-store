import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type BulkRow = {
    printing_code: string;
    name: string;
    price: string;
    status: string;
    quantity: number;
    image_url: string;
};

type Props = {
    statuses: Record<string, string>;
    languages: { id: number; name: string; code: string }[];
    defaultStatus: string;
};

const emptyRow: BulkRow = {
    printing_code: '',
    name: '',
    price: '',
    status: 'draft',
    quantity: 0,
    image_url: '',
};

export default function BulkCreatePage(props: Props) {
    const [rows, setRows] = useState<BulkRow[]>([emptyRow]);
    const [submitting, setSubmitting] = useState(false);

    const addRow = () => {
        setRows([...rows, emptyRow]);
    };

    const removeRow = (index: number) => {
        if (rows.length <= 1) {
            return;
        }
        setRows(rows.filter((_, i) => i !== index));
    };

    const updateRow = (
        index: number,
        field: keyof BulkRow,
        value: string | number,
    ) => {
        const next = [...rows];
        next[index] = { ...next[index], [field]: value };
        setRows(next);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        setSubmitting(true);
        router.post(
            '/admin/products/bulk-create',
            { rows },
            {
                onSuccess: () => {
                    setSubmitting(false);
                },
                onError: () => {
                    setSubmitting(false);
                },
                onFinish: () => {
                    setSubmitting(false);
                },
            },
        );
    };

    const rowErrors = (index: number) => {
        const errors: Record<string, string> = {};
        const routerErrors =
            (router as { errors?: Record<string, string | string[]> }).errors ??
            {};
        for (const [key, messages] of Object.entries(routerErrors)) {
            const match = key.match(`^rows\\.${index + 1}\\.(.+)$`);
            if (match) {
                errors[match[1]] = Array.isArray(messages)
                    ? messages[0]
                    : String(messages);
            }
        }
        return errors;
    };

    const routerErrors =
        (router as { errors?: Record<string, string | string[]> }).errors ?? {};
    const globalErrors = Object.values(routerErrors).flatMap((value) =>
        Array.isArray(value) ? value : [String(value)],
    );

    return (
        <>
            <Head title="Bulk create products" />
            <main className="mx-auto w-full max-w-5xl space-y-6">
                <div>
                    <Link
                        href="/admin/products/create"
                        className="text-sm text-muted-foreground hover:underline"
                    >
                        ← Add product
                    </Link>
                    <h1 className="mt-2 text-2xl font-semibold">
                        Bulk create products
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Add multiple products at once from YGOPRODeck printing
                        codes. Each row resolves the card, set, language, and
                        image server-side.
                    </p>
                </div>

                {globalErrors.length > 0 && (
                    <div className="rounded-lg border border-destructive bg-destructive/10 p-4">
                        <h3 className="text-sm font-semibold text-destructive">
                            Errors
                        </h3>
                        <ul className="mt-1 list-inside list-disc space-y-1 text-sm text-destructive">
                            {globalErrors.map((error, index) => (
                                <li key={index}>{error}</li>
                            ))}
                        </ul>
                    </div>
                )}

                <form onSubmit={submit} className="space-y-4">
                    <section className="rounded-lg border p-5">
                        <h2 className="flex items-center gap-2 font-semibold">
                            Rows
                            <button
                                type="button"
                                onClick={addRow}
                                disabled={submitting}
                                className="ml-auto text-sm hover:underline"
                            >
                                Add row
                            </button>
                        </h2>

                        <div className="mt-4 space-y-3">
                            {rows.map((row, index) => {
                                const errors = rowErrors(index);
                                return (
                                    <div
                                        key={index}
                                        className="space-y-3 rounded-lg border p-4"
                                    >
                                        <div className="flex items-end justify-between gap-2">
                                            <span className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                                Row {index + 1}
                                            </span>
                                            {rows.length > 1 && (
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        removeRow(index)
                                                    }
                                                    disabled={submitting}
                                                    className="text-xs text-muted-foreground underline hover:text-destructive"
                                                >
                                                    Remove
                                                </button>
                                            )}
                                        </div>

                                        <div className="grid gap-3 sm:grid-cols-4">
                                            <div className="space-y-2">
                                                <label className="text-sm font-medium">
                                                    Printing code
                                                </label>
                                                <input
                                                    name={`rows[${index}][printing_code]`}
                                                    value={row.printing_code}
                                                    onChange={(e) =>
                                                        updateRow(
                                                            index,
                                                            'printing_code',
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="SDK-EN009"
                                                    disabled={submitting}
                                                    className={`block w-full rounded-md border bg-transparent px-3 py-2 text-sm ${
                                                        errors.printing_code
                                                            ? 'border-destructive'
                                                            : ''
                                                    }`}
                                                />
                                                {errors.printing_code && (
                                                    <p className="text-xs text-destructive">
                                                        {errors.printing_code}
                                                    </p>
                                                )}
                                            </div>

                                            <div className="space-y-2">
                                                <label className="text-sm font-medium">
                                                    Name (optional)
                                                </label>
                                                <input
                                                    name={`rows[${index}][name]`}
                                                    value={row.name}
                                                    onChange={(e) =>
                                                        updateRow(
                                                            index,
                                                            'name',
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="Auto-filled from card"
                                                    disabled={submitting}
                                                    className="block w-full rounded-md border bg-transparent px-3 py-2 text-sm"
                                                />
                                            </div>

                                            <div className="space-y-2">
                                                <label className="text-sm font-medium">
                                                    Price
                                                </label>
                                                <input
                                                    name={`rows[${index}][price]`}
                                                    value={row.price}
                                                    onChange={(e) =>
                                                        updateRow(
                                                            index,
                                                            'price',
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="0.00"
                                                    disabled={submitting}
                                                    className={`block w-full rounded-md border bg-transparent px-3 py-2 text-sm ${
                                                        errors.price
                                                            ? 'border-destructive'
                                                            : ''
                                                    }`}
                                                />
                                                {errors.price && (
                                                    <p className="text-xs text-destructive">
                                                        {errors.price}
                                                    </p>
                                                )}
                                            </div>

                                            <div className="space-y-2">
                                                <label className="text-sm font-medium">
                                                    Status
                                                </label>
                                                <select
                                                    name={`rows[${index}][status]`}
                                                    value={row.status}
                                                    onChange={(e) =>
                                                        updateRow(
                                                            index,
                                                            'status',
                                                            e.target.value,
                                                        )
                                                    }
                                                    disabled={submitting}
                                                    className="block w-full rounded-md border bg-transparent px-3 py-2 text-sm"
                                                >
                                                    {Object.entries(
                                                        props.statuses,
                                                    ).map(([value, label]) => (
                                                        <option
                                                            key={value}
                                                            value={value}
                                                        >
                                                            {label}
                                                        </option>
                                                    ))}
                                                </select>
                                            </div>

                                            <div className="space-y-2">
                                                <label className="text-sm font-medium">
                                                    Quantity
                                                </label>
                                                <input
                                                    name={`rows[${index}][quantity]`}
                                                    value={row.quantity}
                                                    onChange={(e) =>
                                                        updateRow(
                                                            index,
                                                            'quantity',
                                                            e.target.value,
                                                        )
                                                    }
                                                    type="number"
                                                    min={0}
                                                    disabled={submitting}
                                                    className="block w-full rounded-md border bg-transparent px-3 py-2 text-sm"
                                                />
                                            </div>

                                            <div className="space-y-2">
                                                <label className="text-sm font-medium">
                                                    Image URL
                                                </label>
                                                <input
                                                    name={`rows[${index}][image_url]`}
                                                    value={row.image_url}
                                                    onChange={(e) =>
                                                        updateRow(
                                                            index,
                                                            'image_url',
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="https://example.com/image.jpg"
                                                    disabled={submitting}
                                                    className="block w-full rounded-md border bg-transparent px-3 py-2 text-sm"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </section>

                    <div className="flex justify-end">
                        <button
                            type="submit"
                            disabled={submitting}
                            className="rounded-md bg-primary px-6 py-2.5 text-sm text-primary-foreground disabled:opacity-50"
                        >
                            {submitting ? 'Creating…' : 'Create bulk'}
                        </button>
                    </div>
                </form>
            </main>
        </>
    );
}
