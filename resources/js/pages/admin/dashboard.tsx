import { Head, Link } from '@inertiajs/react';
import { StatusBadge } from '@/components/status-badge';

type Stats = {
    orders_total: number;
    orders_pending: number;
    orders_in_progress: number;
    orders_approved: number;
    orders_cancelled: number;
    paid_orders_count: number;
    net_revenue_all_time_cents: number;
    net_revenue_all_time_formatted: string;
    net_revenue_this_month_cents: number;
    net_revenue_this_month_formatted: string;
    average_order_value_cents: number;
    average_order_value_formatted: string;
    currency: string;
    products_total: number;
    products_pending_purchase: number;
    products_active: number;
    products_draft: number;
    products_low_stock: number;
    products_out_of_stock: number;
    customers_total: number;
    low_stock_threshold: number;
};

type RecentOrder = {
    ulid: string;
    order_number: string;
    customer_name: string;
    email: string;
    status: string;
    payment_status: string;
    grand_total_cents: number;
    grand_total_formatted: string;
    currency: string;
    placed_at: string | null;
};

type Product = {
    ulid: string;
    name: string;
    sku: string;
    type: string;
    status: string;
    stock_quantity: number;
    created_at: string;
};

type Activity = {
    id: number;
    event: string;
    description: string | null;
    created_at: string;
    user: { name: string } | null;
};

export default function AdminDashboard({
    stats,
    products_by_type,
    recent_orders = [],
    recent_products = [],
    recent_activity = [],
    owner_dashboard = false,
    owner_stats,
    owner_notifications = [],
}: {
    stats?: Stats;
    products_by_type?: Record<string, number>;
    recent_orders?: RecentOrder[];
    recent_products?: Product[];
    recent_activity?: Activity[];
    owner_dashboard?: boolean;
    owner_stats?: {
        products_total: number;
        products_active: number;
        products_low_stock: number;
    };
    owner_notifications?: {
        id: string;
        data: {
            order_number?: string;
            items?: { name: string; quantity: number }[];
        };
        created_at: string | null;
        read_at: string | null;
    }[];
}) {
    if (owner_dashboard) {
        return (
            <>
                <Head title="Product owner dashboard" />
                <main className="mx-auto w-full max-w-7xl space-y-6">
                    <header>
                        <h1 className="text-2xl font-semibold">
                            Your products
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Products assigned to your account and purchase
                            updates.
                        </p>
                    </header>
                    <section
                        className="grid gap-3 sm:grid-cols-3"
                        aria-label="Product metrics"
                    >
                        {[
                            ['Products', owner_stats?.products_total ?? 0],
                            ['Active', owner_stats?.products_active ?? 0],
                            ['Low stock', owner_stats?.products_low_stock ?? 0],
                        ].map(([label, value]) => (
                            <article
                                key={String(label)}
                                className="rounded-lg border bg-card p-4"
                            >
                                <p className="text-sm text-muted-foreground">
                                    {label}
                                </p>
                                <p className="mt-2 text-2xl font-semibold">
                                    {value}
                                </p>
                            </article>
                        ))}
                    </section>
                    <section className="rounded-lg border p-5">
                        <h2 className="font-semibold">
                            Purchase notifications
                        </h2>
                        {owner_notifications.length ? (
                            <ul className="mt-3 divide-y">
                                {owner_notifications.map((notification) => (
                                    <li key={notification.id} className="py-3">
                                        <p className="font-medium">
                                            Order{' '}
                                            {notification.data.order_number ??
                                                'placed'}
                                        </p>
                                        <ul className="mt-1 text-sm text-muted-foreground">
                                            {(
                                                notification.data.items ?? []
                                            ).map((item, index) => (
                                                <li
                                                    key={`${item.name}-${index}`}
                                                >
                                                    {item.name} ×{' '}
                                                    {item.quantity}
                                                </li>
                                            ))}
                                        </ul>
                                        {notification.created_at && (
                                            <time className="mt-1 block text-xs text-muted-foreground">
                                                {new Date(
                                                    notification.created_at,
                                                ).toLocaleString()}
                                            </time>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <p className="mt-2 text-sm text-muted-foreground">
                                No purchases have been recorded for your
                                products.
                            </p>
                        )}
                    </section>
                </main>
            </>
        );
    }

    if (!stats) return null;
    return (
        <>
            <Head title="Admin dashboard" />
            <main className="mx-auto w-full max-w-7xl space-y-7">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            Store overview
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Live sales, catalog, customer, and operations
                            metrics.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Link
                            href="/admin/reports"
                            className="rounded-md border px-3 py-2 text-sm hover:bg-accent"
                        >
                            View reports
                        </Link>
                        <Link
                            href="/admin/products"
                            className="rounded-md border px-3 py-2 text-sm hover:bg-accent"
                        >
                            Manage products
                        </Link>
                        <Link
                            href="/admin/orders"
                            className="rounded-md bg-primary px-3 py-2 text-sm text-primary-foreground hover:bg-primary/90"
                        >
                            View orders
                        </Link>
                    </div>
                </header>

                {owner_notifications.length > 0 && (
                    <section className="rounded-lg border p-5">
                        <h2 className="font-semibold">
                            Product purchase notifications
                        </h2>
                        <ul className="mt-3 divide-y">
                            {owner_notifications.map((notification) => (
                                <li key={notification.id} className="py-3">
                                    <p className="font-medium">
                                        Order{' '}
                                        {notification.data.order_number ??
                                            'placed'}
                                    </p>
                                    <ul className="mt-1 text-sm text-muted-foreground">
                                        {(notification.data.items ?? []).map(
                                            (item, index) => (
                                                <li
                                                    key={`${item.name}-${index}`}
                                                >
                                                    {item.name} ×{' '}
                                                    {item.quantity}
                                                </li>
                                            ),
                                        )}
                                    </ul>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                <section
                    aria-label="Revenue metrics"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3"
                >
                    <article className="rounded-lg border bg-card p-4">
                        <p className="text-sm text-muted-foreground">
                            Net revenue (all time)
                        </p>
                        <p className="mt-2 text-2xl font-semibold tabular-nums">
                            {stats.net_revenue_all_time_formatted}
                        </p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Paid minus refunded, excl. cancelled orders
                        </p>
                    </article>
                    <article className="rounded-lg border bg-card p-4">
                        <p className="text-sm text-muted-foreground">
                            Net revenue (this month)
                        </p>
                        <p className="mt-2 text-2xl font-semibold tabular-nums">
                            {stats.net_revenue_this_month_formatted}
                        </p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Attributed to order placed date
                        </p>
                    </article>
                    <article className="rounded-lg border bg-card p-4">
                        <p className="text-sm text-muted-foreground">
                            Average order value
                        </p>
                        <p className="mt-2 text-2xl font-semibold tabular-nums">
                            {stats.average_order_value_formatted}
                        </p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Across {stats.paid_orders_count} paid orders
                        </p>
                    </article>
                </section>

                <section
                    aria-label="Store metrics"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    {[
                        ['Orders (excl. cancelled)', stats.orders_total],
                        ['Pending orders', stats.orders_pending],
                        ['Awaiting shipment', stats.orders_in_progress],
                        ['Customers', stats.customers_total],
                        ['Products', stats.products_total],
                        ['Active listings', stats.products_active],
                        [
                            `Low stock (≤${stats.low_stock_threshold})`,
                            stats.products_low_stock,
                        ],
                        ['Out of stock', stats.products_out_of_stock],
                    ].map(([label, value]) => (
                        <article
                            key={String(label)}
                            className="rounded-lg border bg-card p-4"
                        >
                            <p className="text-sm text-muted-foreground">
                                {label}
                            </p>
                            <p className="mt-2 text-2xl font-semibold tabular-nums">
                                {value}
                            </p>
                        </article>
                    ))}
                </section>

                <div className="grid gap-6 xl:grid-cols-2">
                    <section className="overflow-hidden rounded-lg border">
                        <div className="flex items-center justify-between border-b p-4">
                            <h2 className="font-semibold">Recent orders</h2>
                            <Link
                                href="/admin/orders"
                                className="text-sm underline"
                            >
                                All orders
                            </Link>
                        </div>
                        <div className="divide-y">
                            {recent_orders.map((order) => (
                                <Link
                                    href={`/admin/orders/${order.ulid}`}
                                    key={order.ulid}
                                    className="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-muted/50"
                                >
                                    <div className="min-w-0">
                                        <p className="text-sm font-medium">
                                            {order.order_number}
                                        </p>
                                        <p className="truncate text-xs text-muted-foreground">
                                            {order.customer_name}
                                        </p>
                                    </div>
                                    <div className="flex shrink-0 items-center gap-2">
                                        <StatusBadge status={order.status} />
                                        <span className="text-sm font-medium tabular-nums">
                                            {order.grand_total_formatted}
                                        </span>
                                    </div>
                                </Link>
                            ))}
                            {recent_orders.length === 0 && (
                                <p className="p-8 text-center text-sm text-muted-foreground">
                                    No orders yet.
                                </p>
                            )}
                        </div>
                    </section>

                    <section className="overflow-hidden rounded-lg border">
                        <div className="flex items-center justify-between border-b p-4">
                            <h2 className="font-semibold">Recent activity</h2>
                            <Link
                                href="/admin/activity-logs"
                                className="text-sm underline"
                            >
                                Activity log
                            </Link>
                        </div>
                        <div className="divide-y">
                            {recent_activity.map((item) => (
                                <div key={item.id} className="p-4">
                                    <p className="text-sm font-medium">
                                        {item.description ?? item.event}
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        {item.user?.name ?? 'System'} ·{' '}
                                        {new Date(
                                            item.created_at,
                                        ).toLocaleString()}
                                    </p>
                                </div>
                            ))}
                            {recent_activity.length === 0 && (
                                <p className="p-8 text-center text-sm text-muted-foreground">
                                    Activity will appear here as your store is
                                    managed.
                                </p>
                            )}
                        </div>
                    </section>
                </div>

                <div className="grid gap-6 xl:grid-cols-2">
                    <section className="overflow-hidden rounded-lg border">
                        <div className="flex items-center justify-between border-b p-4">
                            <h2 className="font-semibold">Recent products</h2>
                            <Link
                                href="/admin/products"
                                className="text-sm underline"
                            >
                                All products
                            </Link>
                        </div>
                        <div className="divide-y">
                            {recent_products.map((product) => (
                                <Link
                                    href={`/admin/products/${product.ulid}`}
                                    key={product.ulid}
                                    className="flex items-center justify-between gap-3 p-4 hover:bg-muted/50"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-medium">
                                            {product.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {product.sku} · {product.type}
                                        </p>
                                    </div>
                                    <span className="shrink-0 text-sm tabular-nums">
                                        Stock {product.stock_quantity}
                                    </span>
                                </Link>
                            ))}
                            {recent_products.length === 0 && (
                                <p className="p-8 text-center text-sm text-muted-foreground">
                                    Your catalog is empty.
                                </p>
                            )}
                        </div>
                    </section>

                    <section className="rounded-lg border p-4">
                        <h2 className="font-semibold">Catalog mix</h2>
                        <div className="mt-3 flex flex-wrap gap-2">
                            {Object.entries(products_by_type ?? {}).map(
                                ([type, count]) => (
                                    <span
                                        key={type}
                                        className="rounded-full bg-muted px-3 py-1 text-sm capitalize"
                                    >
                                        {type.replaceAll('_', ' ')} · {count}
                                    </span>
                                ),
                            )}
                            {Object.keys(products_by_type ?? {}).length ===
                                0 && (
                                <span className="text-sm text-muted-foreground">
                                    No catalog products yet.
                                </span>
                            )}
                        </div>
                    </section>
                </div>
            </main>
        </>
    );
}
