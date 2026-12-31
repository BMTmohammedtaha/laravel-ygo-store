import { Head, Link } from '@inertiajs/react';

type Stats = {
    orders_total: number;
    orders_pending: number;
    orders_approved: number;
    orders_cancelled: number;
    products_total: number;
    products_pending_purchase: number;
    products_active: number;
    products_draft: number;
    products_low_stock: number;
    products_out_of_stock: number;
    customers_total: number;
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
    recent_products,
    recent_activity,
}: {
    stats: Stats;
    products_by_type: Record<string, number>;
    recent_products: Product[];
    recent_activity: Activity[];
}) {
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
                            Current catalog and operations at a glance.
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Link
                            href="/admin/products"
                            className="rounded-md border px-3 py-2 text-sm"
                        >
                            Manage products
                        </Link>
                        <Link
                            href="/admin/orders"
                            className="rounded-md bg-primary px-3 py-2 text-sm text-primary-foreground"
                        >
                            View orders
                        </Link>
                    </div>
                </header>
                <section
                    aria-label="Store metrics"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    {[
                        ['Products', stats.products_total],
                        ['Active listings', stats.products_active],
                        ['Drafts', stats.products_draft],
                        ['Low stock', stats.products_low_stock],
                        ['Out of stock', stats.products_out_of_stock],
                        ['Customers', stats.customers_total],
                        ['Orders', stats.orders_total],
                        ['Pending orders', stats.orders_pending],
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
                                    <span className="shrink-0 text-sm">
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
                    <section className="overflow-hidden rounded-lg border">
                        <div className="border-b p-4">
                            <h2 className="font-semibold">Recent activity</h2>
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
                                    Catalog activity will appear here.
                                </p>
                            )}
                        </div>
                    </section>
                </div>
                <section className="rounded-lg border p-4">
                    <h2 className="font-semibold">Catalog mix</h2>
                    <div className="mt-3 flex flex-wrap gap-2">
                        {Object.entries(products_by_type).map(
                            ([type, count]) => (
                                <span
                                    key={type}
                                    className="rounded-full bg-muted px-3 py-1 text-sm capitalize"
                                >
                                    {type.replaceAll('_', ' ')} · {count}
                                </span>
                            ),
                        )}
                        {Object.keys(products_by_type).length === 0 && (
                            <span className="text-sm text-muted-foreground">
                                No catalog products yet.
                            </span>
                        )}
                    </div>
                </section>
            </main>
        </>
    );
}
