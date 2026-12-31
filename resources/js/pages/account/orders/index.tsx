import { Link, router, useForm } from '@inertiajs/react';
import { Package } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { EmptyState } from '@/components/store/empty-state';
import { OrderStatusBadge } from '@/components/status-badge';
import { Pagination } from '@/components/store/pagination';
import { SeoHead } from '@/components/seo-head';

interface OrderRow {
    id: number;
    ulid: string;
    order_number: string;
    status: string;
    status_label: string;
    payment_status: string;
    payment_status_label: string;
    items_count: number;
    grand_total_cents: number;
    grand_total_formatted: string;
    placed_at: string | null;
    placed_at_formatted: string | null;
}

interface OrdersIndexProps {
    orders: {
        current_page: number;
        data: OrderRow[];
        first_page_url: string;
        from: number | null;
        last_page: number;
        last_page_url: string | null;
        links: { url: string | null; label: string; active: boolean }[];
        next_page_url: string | null;
        path: string;
        per_page: number;
        prev_page_url: string | null;
        to: number | null;
        total: number;
    };
    filters: { status: string | null };
    statuses: string[];
    meta: { title: string; description: string; noindex: boolean };
}

export default function OrdersIndex({
    orders,
    filters,
    statuses,
    meta,
}: OrdersIndexProps) {
    const form = useForm({ status: filters.status });

    const submitStatus = (status: string | null) => {
        form.setData('status', status);
        router.get('/account/orders', form.data, {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        });
    };

    return (
        <>
            <SeoHead title={meta.title} noindex={meta.noindex} />
            <div className="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                <header className="mb-8 space-y-1">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {meta.title}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {meta.description}
                    </p>
                </header>

                <section className="mb-8 flex flex-col gap-4 rounded-lg border p-5 md:flex-row md:items-center">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            router.get('/account/orders', form.data, {
                                preserveScroll: true,
                                preserveState: true,
                                replace: true,
                            });
                        }}
                        className="flex flex-col items-end gap-2 sm:flex-row sm:items-start"
                    >
                        <label htmlFor="status" className="sr-only">
                            Status filter
                        </label>
                        <select
                            id="status"
                            value={form.data.status ?? ''}
                            onChange={(event) =>
                                form.setData(
                                    'status',
                                    event.target.value || null,
                                )
                            }
                            className="rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm ring-offset-white file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <option value="">All statuses</option>
                            {statuses.map((status) => (
                                <option key={status} value={status}>
                                    {status.replaceAll('_', ' ')}
                                </option>
                            ))}
                        </select>
                        <Button type="submit">Filter</Button>
                        {form.data.status !== null && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => submitStatus(null)}
                            >
                                Clear
                            </Button>
                        )}
                    </form>
                </section>

                {orders.data.length === 0 ? (
                    <EmptyState
                        icon={Package}
                        title={
                            form.data.status
                                ? 'No orders match this status'
                                : 'No orders'
                        }
                        description="Your order history will appear here."
                        action={
                            <Button asChild>
                                <Link href="/products">Browse products</Link>
                            </Button>
                        }
                    />
                ) : (
                    <>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="text-xs text-muted-foreground uppercase">
                                    <tr>
                                        <th className="pb-3">Order</th>
                                        <th className="pb-3 text-right">
                                            Date
                                        </th>
                                        <th className="pb-3 text-right">
                                            Items
                                        </th>
                                        <th className="pb-3 text-right">
                                            Total
                                        </th>
                                        <th className="pb-3">Status</th>
                                        <th className="pb-3">Payment</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {orders.data.map((order) => (
                                        <tr key={order.id} className="group">
                                            <td className="py-4">
                                                <Link
                                                    href={`/account/orders/${order.ulid}`}
                                                    className="font-medium hover:underline"
                                                >
                                                    {order.order_number}
                                                </Link>
                                            </td>
                                            <td className="py-4 text-right">
                                                {order.placed_at_formatted ??
                                                    '—'}
                                            </td>
                                            <td className="py-4 text-right">
                                                {order.items_count}
                                            </td>
                                            <td className="py-4 text-right">
                                                {order.grand_total_formatted}
                                            </td>
                                            <td className="py-4 text-right">
                                                <OrderStatusBadge
                                                    status={order.status}
                                                />
                                            </td>
                                            <td className="py-4 text-right">
                                                <Badge variant="outline">
                                                    {order.payment_status_label}
                                                </Badge>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <Pagination paginator={orders} className="mt-4" />
                    </>
                )}
            </div>
        </>
    );
}
