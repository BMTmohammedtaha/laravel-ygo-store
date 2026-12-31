import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import { formatAmount } from '@/lib/format';
import ConfirmDialog from '@/components/confirm-dialog';

type Product = {
    id: number;
    ulid: string;
    type: string;
    name: string;
    slug: string;
    sku: string;
    short_description: string | null;
    description: string | null;
    price_cents: number;
    stock_quantity: number;
    status: string;
    detail: Record<string, unknown>;
    images: {
        id: number;
        path: string;
        thumb_path: string | null;
        alt: string | null;
        is_primary: boolean;
        sort_order: number;
    }[];
    deleted_at?: string | null;
};
type Movement = {
    id: number;
    type: string;
    delta: number;
    before: number;
    after: number;
    reason: string | null;
    created_at: string | null;
    user: string | null;
};

export default function ProductShow({
    product,
    movements,
}: {
    product: Product;
    movements: Movement[];
}) {
    const [confirmArchive, setConfirmArchive] = useState(false);
    const stock = useForm({ delta: 1, reason: '' });
    const adjust = (event: FormEvent) => {
        event.preventDefault();
        stock.post(`/admin/products/${product.ulid}/stock`);
    };
    const archive = () => router.delete(`/admin/products/${product.ulid}`);

    return (
        <>
            <Head title={product.name} />
            <main className="space-y-6">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <Link
                            href="/admin/products"
                            className="text-sm text-muted-foreground hover:underline"
                        >
                            ← Products
                        </Link>
                        <h1 className="mt-2 text-2xl font-semibold">
                            {product.name}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {product.sku} · {product.type} · {product.status}
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Link
                            href={`/admin/products/${product.ulid}/edit`}
                            className="rounded-md border px-3 py-2 text-sm"
                        >
                            Edit
                        </Link>
                        {product.deleted_at ? (
                            <button
                                onClick={() =>
                                    router.post(
                                        `/admin/products/${product.ulid}/restore`,
                                    )
                                }
                                className="rounded-md bg-primary px-3 py-2 text-sm text-primary-foreground"
                            >
                                Restore
                            </button>
                        ) : (
                            <button
                                onClick={() => setConfirmArchive(true)}
                                className="rounded-md border px-3 py-2 text-sm"
                            >
                                Archive
                            </button>
                        )}
                    </div>
                </div>
                <ConfirmDialog
                    open={confirmArchive}
                    onOpenChange={setConfirmArchive}
                    title={`Archive ${product.name}?`}
                    description="This product will be archived and removed from the active catalog."
                    confirmLabel="Archive product"
                    destructive
                    onConfirm={archive}
                />
                <div className="grid gap-4 lg:grid-cols-[minmax(0,1fr)_360px]">
                    <section className="space-y-4 rounded-lg border p-5">
                        <h2 className="font-semibold">Listing</h2>
                        <dl className="grid gap-4 sm:grid-cols-2">
                            {[
                                [
                                    'Price',
                                    `DA ${formatAmount(product.price_cents / 100)}`,
                                ],
                                ['Stock', String(product.stock_quantity)],
                                ['Slug', product.slug],
                                ['Type', product.type],
                                ['Status', product.status],
                                [
                                    'Description',
                                    product.short_description ?? '—',
                                ],
                            ].map(([label, value]) => (
                                <div key={label}>
                                    <dt className="text-xs tracking-wide text-muted-foreground uppercase">
                                        {label}
                                    </dt>
                                    <dd className="mt-1 text-sm">{value}</dd>
                                </div>
                            ))}
                        </dl>
                        {product.description && (
                            <p className="border-t pt-4 text-sm whitespace-pre-wrap">
                                {product.description}
                            </p>
                        )}
                        <div className="border-t pt-4">
                            <h3 className="mb-2 text-sm font-medium">
                                Type details
                            </h3>
                            <pre className="overflow-x-auto rounded bg-muted p-3 text-xs">
                                {JSON.stringify(product.detail, null, 2)}
                            </pre>
                        </div>
                    </section>
                    <section className="space-y-4 rounded-lg border p-5">
                        <h2 className="font-semibold">Adjust stock</h2>
                        <form onSubmit={adjust} className="space-y-3">
                            <label className="block text-sm">
                                Quantity change
                                <input
                                    type="number"
                                    required
                                    value={stock.data.delta}
                                    onChange={(event) =>
                                        stock.setData(
                                            'delta',
                                            Number(event.target.value),
                                        )
                                    }
                                    className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
                                />
                                <span className="mt-1 block text-xs text-muted-foreground">
                                    Use a negative number to remove stock.
                                </span>
                            </label>
                            <label className="block text-sm">
                                Reason
                                <input
                                    required
                                    value={stock.data.reason}
                                    onChange={(event) =>
                                        stock.setData(
                                            'reason',
                                            event.target.value,
                                        )
                                    }
                                    className="mt-1 block w-full rounded-md border bg-background px-3 py-2"
                                />
                            </label>
                            {stock.errors.delta && (
                                <p className="text-xs text-destructive">
                                    {stock.errors.delta}
                                </p>
                            )}
                            <button
                                disabled={stock.processing}
                                className="rounded-md bg-primary px-3 py-2 text-sm text-primary-foreground"
                            >
                                Record adjustment
                            </button>
                        </form>
                    </section>
                </div>
                <section className="space-y-3 rounded-lg border p-5">
                    <h2 className="font-semibold">Images</h2>
                    {product.images.length ? (
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            {product.images.map((image) => (
                                <div
                                    key={image.id}
                                    className="rounded border p-2"
                                >
                                    <img
                                        src={`/storage/${image.thumb_path ?? image.path}`}
                                        alt={image.alt ?? product.name}
                                        className="aspect-square w-full object-cover"
                                    />
                                    {image.is_primary && (
                                        <p className="mt-1 text-xs">
                                            Primary image
                                        </p>
                                    )}
                                </div>
                            ))}
                        </div>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            No images uploaded.
                        </p>
                    )}
                </section>
                <section className="overflow-x-auto rounded-lg border">
                    <div className="p-5">
                        <h2 className="font-semibold">Inventory ledger</h2>
                    </div>
                    <table className="w-full min-w-[650px] text-left text-sm">
                        <thead className="bg-muted/50">
                            <tr>
                                <th className="p-3">When</th>
                                <th className="p-3">Type</th>
                                <th className="p-3">Change</th>
                                <th className="p-3">Before → after</th>
                                <th className="p-3">Reason</th>
                                <th className="p-3">User</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {movements.map((movement) => (
                                <tr key={movement.id}>
                                    <td className="p-3">
                                        {movement.created_at
                                            ? new Date(
                                                  movement.created_at,
                                              ).toLocaleString()
                                            : '—'}
                                    </td>
                                    <td className="p-3">{movement.type}</td>
                                    <td className="p-3">
                                        {movement.delta > 0 ? '+' : ''}
                                        {movement.delta}
                                    </td>
                                    <td className="p-3">
                                        {movement.before} → {movement.after}
                                    </td>
                                    <td className="p-3">
                                        {movement.reason ?? '—'}
                                    </td>
                                    <td className="p-3">
                                        {movement.user ?? 'System'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {movements.length === 0 && (
                        <p className="px-5 pb-5 text-sm text-muted-foreground">
                            No inventory movements have been recorded.
                        </p>
                    )}
                </section>
            </main>
        </>
    );
}
