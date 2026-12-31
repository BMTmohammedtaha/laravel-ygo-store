import { Head, Link, router } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';

type ShippingMethodRow = {
    id: number;
    name: string;
    code: string;
    description: string | null;
    rate_formatted: string;
    free_over_formatted: string | null;
    is_active: boolean;
    sort_order: number;
    orders_count: number;
};

type Props = {
    methods: ShippingMethodRow[];
};

export default function AdminShippingMethodsIndex({ methods }: Props) {
    const [pendingDelete, setPendingDelete] =
        useState<ShippingMethodRow | null>(null);
    const [processing, setProcessing] = useState(false);

    const confirmDelete = () => {
        if (!pendingDelete) return;
        setProcessing(true);
        router.delete(`/admin/shipping-methods/${pendingDelete.id}`, {
            onFinish: () => {
                setProcessing(false);
                setPendingDelete(null);
            },
        });
    };

    return (
        <>
            <Head title="Shipping methods" />
            <main className="space-y-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            Shipping methods
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Configure shipping options, flat rates, and
                            free-shipping thresholds.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href="/admin/shipping-methods/create">
                            <Plus className="mr-1.5 size-4" />
                            New method
                        </Link>
                    </Button>
                </header>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[650px] text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3 font-medium">Order</th>
                                <th className="px-4 py-3 font-medium">Name</th>
                                <th className="px-4 py-3 font-medium">Code</th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Rate
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Free over
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Orders
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {methods.map((method) => (
                                <tr
                                    key={method.id}
                                    className="hover:bg-muted/40"
                                >
                                    <td className="px-4 py-3 tabular-nums">
                                        {method.sort_order}
                                    </td>
                                    <td className="px-4 py-3">
                                        <p className="font-medium">
                                            {method.name}
                                        </p>
                                        {method.description && (
                                            <p className="text-xs text-muted-foreground">
                                                {method.description}
                                            </p>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 font-mono text-xs text-muted-foreground">
                                        {method.code}
                                    </td>
                                    <td className="px-4 py-3 text-right tabular-nums">
                                        {method.rate_formatted}
                                    </td>
                                    <td className="px-4 py-3 text-right tabular-nums">
                                        {method.free_over_formatted ?? '—'}
                                    </td>
                                    <td className="px-4 py-3 text-right tabular-nums">
                                        {method.orders_count}
                                    </td>
                                    <td className="px-4 py-3">
                                        <StatusBadge
                                            status={
                                                method.is_active
                                                    ? 'active'
                                                    : 'inactive'
                                            }
                                        />
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <div className="inline-flex items-center gap-2">
                                            <Link
                                                href={`/admin/shipping-methods/${method.id}/edit`}
                                                className="text-sm underline"
                                            >
                                                Edit
                                            </Link>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Delete ${method.name}`}
                                                onClick={() =>
                                                    setPendingDelete(method)
                                                }
                                            >
                                                <Trash2 className="size-4 text-destructive" />
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {methods.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={8}
                                        className="px-4 py-10 text-center text-muted-foreground"
                                    >
                                        No shipping methods configured.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </main>

            <ConfirmDialog
                open={pendingDelete !== null}
                onOpenChange={(open) => {
                    if (!open) setPendingDelete(null);
                }}
                title="Delete shipping method?"
                description={`Delete "${pendingDelete?.name}"? Existing orders retain their shipping method name snapshot.`}
                confirmLabel="Delete"
                destructive
                processing={processing}
                onConfirm={confirmDelete}
            />
        </>
    );
}
