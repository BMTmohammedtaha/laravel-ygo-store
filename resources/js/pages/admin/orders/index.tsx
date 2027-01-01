import { Head, Link, router } from '@inertiajs/react';
import { Search, X, Plus } from 'lucide-react';
import { useState } from 'react';
import { formatAmount } from '@/lib/format';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type OrderRow = {
    id: number;
    ulid: string;
    order_number: string;
    customer_email: string;
    customer_name: string | null;
    status: string;
    payment_status: string;
    grand_total_cents: number;
    currency: string;
    grand_total_formatted?: string;
    items_count: number;
    placed_at: string | null;
    created_at: string | null;
};

type Page<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
    from: number | null;
    to: number | null;
};

type Filters = {
    status: string | null;
    payment_status: string | null;
    date_from: string | null;
    date_to: string | null;
    search: string | null;
};

type Props = {
    orders: Page<OrderRow>;
    filters: Filters;
    statuses: string[];
    payment_statuses: string[];
    can: {
        create: boolean;
    };
};

const statusLabel = (value: string) =>
    value.replaceAll('_', ' ').replace(/^\w/, (char) => char.toUpperCase());

export default function AdminOrdersIndex({
    orders,
    filters,
    statuses,
    payment_statuses,
    can,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');

    const applyFilter = (key: keyof Filters, value: string) => {
        router.get(
            '/admin/orders',
            {
                ...filters,
                [key]: value || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    const clearFilters = () =>
        router.get('/admin/orders', {}, { preserveState: true, replace: true });

    const hasFilters = Object.values(filters).some(
        (value) => value !== null && value !== '',
    );

    return (
        <>
            <Head title="Orders" />
            <main className="space-y-6">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">Orders</h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Review payments, fulfilment, cancellations, and
                            refunds.
                        </p>
                    </div>
                    {can.create && (
                        <Link
                            href="/admin/orders/create"
                            className="inline-flex items-center gap-1 px-3 py-1.5 text-sm font-medium transition-colors"
                        >
                            <Plus className="size-4" /> Create order
                        </Link>
                    )}
                    <p className="text-sm text-muted-foreground">
                        {orders.total} {orders.total === 1 ? 'order' : 'orders'}
                    </p>
                </div>

                <div className="grid gap-3 rounded-lg border p-4 sm:grid-cols-2 lg:grid-cols-6">
                    <form
                        className="sm:col-span-2"
                        onSubmit={(event) => {
                            event.preventDefault();
                            applyFilter('search', search);
                        }}
                    >
                        <label
                            className="text-xs text-muted-foreground"
                            htmlFor="order-search"
                        >
                            Search
                        </label>
                        <div className="mt-1 flex gap-2">
                            <Input
                                id="order-search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Order number, email, name"
                            />
                            <Button type="submit" variant="outline" size="icon">
                                <Search className="size-4" />
                            </Button>
                        </div>
                    </form>

                    <label className="text-sm">
                        <span className="text-xs text-muted-foreground">
                            Status
                        </span>
                        <select
                            className="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                            value={filters.status ?? ''}
                            onChange={(event) =>
                                applyFilter('status', event.target.value)
                            }
                        >
                            <option value="">Any status</option>
                            {statuses.map((status) => (
                                <option key={status} value={status}>
                                    {statusLabel(status)}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="text-sm">
                        <span className="text-xs text-muted-foreground">
                            Payment
                        </span>
                        <select
                            className="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                            value={filters.payment_status ?? ''}
                            onChange={(event) =>
                                applyFilter(
                                    'payment_status',
                                    event.target.value,
                                )
                            }
                        >
                            <option value="">Any payment status</option>
                            {payment_statuses.map((status) => (
                                <option key={status} value={status}>
                                    {statusLabel(status)}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="text-sm">
                        <span className="text-xs text-muted-foreground">
                            From
                        </span>
                        <Input
                            type="date"
                            className="mt-1"
                            value={filters.date_from ?? ''}
                            onChange={(event) =>
                                applyFilter('date_from', event.target.value)
                            }
                        />
                    </label>

                    <label className="text-sm">
                        <span className="text-xs text-muted-foreground">
                            To
                        </span>
                        <Input
                            type="date"
                            className="mt-1"
                            value={filters.date_to ?? ''}
                            onChange={(event) =>
                                applyFilter('date_to', event.target.value)
                            }
                        />
                    </label>

                    {hasFilters && (
                        <div className="flex items-end sm:col-span-2 lg:col-span-6">
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={clearFilters}
                            >
                                <X className="size-4" /> Clear filters
                            </Button>
                        </div>
                    )}
                </div>

                <div className="overflow-x-auto rounded-xl border border-border">
                    <table className="w-full min-w-[760px] text-left text-sm">
                        <thead className="border-b border-border bg-muted/40 text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3 font-medium">Order</th>
                                <th className="px-4 py-3 font-medium">
                                    Customer
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Payment
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Total
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    Placed
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {orders.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="px-4 py-10 text-center text-muted-foreground"
                                    >
                                        No orders match these filters.
                                    </td>
                                </tr>
                            ) : (
                                orders.data.map((order) => (
                                    <tr
                                        key={order.id}
                                        className="hover:bg-muted/20"
                                    >
                                        <td className="px-4 py-3">
                                            <Link
                                                href={`/admin/orders/${order.ulid}`}
                                                className="font-medium underline-offset-4 hover:underline"
                                            >
                                                {order.order_number}
                                            </Link>
                                            <p className="text-xs text-muted-foreground">
                                                {order.items_count}{' '}
                                                {order.items_count === 1
                                                    ? 'item'
                                                    : 'items'}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3">
                                            <p>
                                                {order.customer_name ??
                                                    order.customer_email}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {order.customer_email}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge variant="outline">
                                                {statusLabel(order.status)}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Badge variant="outline">
                                                {statusLabel(
                                                    order.payment_status,
                                                )}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3 text-right font-medium">
                                            {order.grand_total_formatted ??
                                                `${formatAmount(order.grand_total_cents / 100)} DA`}
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {order.placed_at
                                                ? new Date(
                                                      order.placed_at,
                                                  ).toLocaleString()
                                                : '—'}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                {orders.links.length > 3 && (
                    <nav
                        aria-label="Order pagination"
                        className="flex flex-wrap gap-1"
                    >
                        {orders.links.map((link, index) =>
                            link.url ? (
                                <Link
                                    key={`${link.label}-${index}`}
                                    href={link.url}
                                    preserveState
                                    className={`rounded-md border px-3 py-1.5 text-sm ${link.active ? 'border-primary bg-primary text-primary-foreground' : 'border-border'}`}
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ) : (
                                <span
                                    key={`${link.label}-${index}`}
                                    className="rounded-md border border-border px-3 py-1.5 text-sm text-muted-foreground opacity-50"
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ),
                        )}
                    </nav>
                )}
            </main>
        </>
    );
}
