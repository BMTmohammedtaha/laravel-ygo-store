import { Head, Link } from '@inertiajs/react';

type Order = {
    id: number;
    ulid: string;
    order_number: string;
    status: string;
    payment_status: string;
    subtotal_cents: number;
    grand_total_cents: number;
    currency: string;
    placed_at: string | null;
    items: {
        id: number;
        name: string;
        sku: string;
        quantity: number;
        unit_price_cents: number;
        line_total_cents: number;
    }[];
};

type Props = {
    order: Order;
};

export default function OrderConfirmation({ order }: Props) {
    return (
        <>
            <Head title={`Order ${order.order_number}`} />
            <main className="mx-auto max-w-3xl p-6">
                <h1 className="text-2xl font-semibold">
                    Order {order.order_number}
                </h1>
                <p className="text-sm text-neutral-500">
                    Status: {order.status} · Payment: {order.payment_status}
                </p>
                <p className="mt-4">
                    Your purchase is awaiting admin approval. The items are
                    hidden from the public store until it is approved or
                    cancelled.
                </p>
                <ul className="mt-6 space-y-2">
                    {order.items.map((item) => (
                        <li
                            key={item.id}
                            className="flex justify-between rounded border p-3"
                        >
                            <span>
                                {item.name} ({item.sku}) × {item.quantity}
                            </span>
                            <span>
                                {(item.line_total_cents / 100).toFixed(2)}{' '}
                                {order.currency}
                            </span>
                        </li>
                    ))}
                </ul>
                <p className="mt-4 font-semibold">
                    Total: {(order.grand_total_cents / 100).toFixed(2)}{' '}
                    {order.currency}
                </p>
                <Link href="/products" className="mt-6 inline-block underline">
                    Continue shopping
                </Link>
            </main>
        </>
    );
}
