import { Head, Link } from '@inertiajs/react';

type Stats = {
    orders_total: number;
    orders_pending: number;
    orders_approved: number;
    orders_cancelled: number;
    products_total: number;
    products_pending_purchase: number;
};

type Props = {
    stats: Stats;
};

export default function AdminDashboard({ stats }: Props) {
    return (
        <>
            <Head title="Admin dashboard" />
            <main className="mx-auto max-w-5xl p-6">
                <h1 className="mb-6 text-2xl font-semibold">Admin dashboard</h1>
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <Stat label="Total orders" value={stats.orders_total} />
                    <Stat label="Pending orders" value={stats.orders_pending} />
                    <Stat
                        label="Approved orders"
                        value={stats.orders_approved}
                    />
                    <Stat
                        label="Cancelled orders"
                        value={stats.orders_cancelled}
                    />
                    <Stat label="Products" value={stats.products_total} />
                    <Stat
                        label="Pending purchase products"
                        value={stats.products_pending_purchase}
                    />
                </div>
                <Link
                    href="/admin/orders"
                    className="mt-6 inline-block underline"
                >
                    Manage orders
                </Link>
            </main>
        </>
    );
}

function Stat({ label, value }: { label: string; value: number }) {
    return (
        <div className="rounded-lg border p-4">
            <p className="text-sm text-neutral-500">{label}</p>
            <p className="text-2xl font-semibold">{value}</p>
        </div>
    );
}
