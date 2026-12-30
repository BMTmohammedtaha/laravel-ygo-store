import { Head, Link } from '@inertiajs/react';

type Order = {
    id: number;
    ulid: string;
    order_number: string;
    customer_email: string;
    status: string;
    payment_status: string;
    grand_total_cents: number;
    currency: string;
    items_count: number;
    placed_at: string | null;
    created_at: string | null;
};

type Paginated<T> = {
    data: T[];
};

type Props = {
    orders: Paginated<Order>;
};

export default function AdminOrdersIndex({ orders }: Props) {
    return (
        <>
            <Head title="Admin orders" />
            <main className="mx-auto max-w-5xl p-6">
                <h1 className="mb-6 text-2xl font-semibold">Orders</h1>
                <div className="space-y-3">
                    {orders.data.map((order) => (
                        <article
                            key={order.id}
                            className="flex items-center justify-between rounded-lg border p-4"
                        >
                            <div>
                                <Link
                                    href={`/admin/orders/${order.ulid}`}
                                    className="font-medium underline"
                                >
                                    {order.order_number}
                                </Link>
                                <p className="text-sm text-neutral-500">
                                    {order.customer_email} · {order.items_count}{' '}
                                    items
                                </p>
                            </div>
                            <div className="text-right text-sm">
                                <p>Status: {order.status}</p>
                                <p>Payment: {order.payment_status}</p>
                                <p>
                                    {(order.grand_total_cents / 100).toFixed(2)}{' '}
                                    {order.currency}
                                </p>
                            </div>
                        </article>
                    ))}
                </div>
            </main>
        </>
    );
}
