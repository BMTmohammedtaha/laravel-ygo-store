import { Head, Link, useForm } from '@inertiajs/react';

type Order = {
    id: number;
    ulid: string;
    order_number: string;
    customer_email: string;
    customer_phone: string | null;
    status: string;
    payment_status: string;
    subtotal_cents: number;
    grand_total_cents: number;
    currency: string;
    customer_note: string | null;
    placed_at: string | null;
    confirmed_at: string | null;
    cancelled_at: string | null;
    items: {
        id: number;
        product_id: number | null;
        card_id: number | null;
        name: string;
        sku: string;
        quantity: number;
        unit_price_cents: number;
        line_total_cents: number;
        product_status: string | null;
        card_status: string | null;
    }[];
    addresses: {
        type: string;
        first_name: string;
        last_name: string;
        line_1: string;
        city: string;
        postal_code: string;
        country: string;
    }[];
    payments: {
        id: number;
        method: string;
        status: string;
        amount_cents: number;
    }[];
};

type Props = {
    order: Order;
};

export default function AdminOrderShow({ order }: Props) {
    const approve = useForm({});
    const cancel = useForm({});

    return (
        <>
            <Head title={`Order ${order.order_number}`} />
            <main className="mx-auto max-w-4xl p-6">
                <Link href="/admin/orders" className="text-sm text-neutral-500">
                    Back to orders
                </Link>
                <div className="mt-2 flex items-start justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold">
                            Order {order.order_number}
                        </h1>
                        <p className="text-sm text-neutral-500">
                            {order.customer_email} · Status: {order.status} ·
                            Payment: {order.payment_status}
                        </p>
                    </div>
                    {order.status === 'pending' && (
                        <div className="flex gap-2">
                            <button
                                type="button"
                                disabled={approve.processing}
                                onClick={() =>
                                    approve.post(
                                        `/admin/orders/${order.ulid}/approve`,
                                    )
                                }
                                className="rounded bg-black px-3 py-1 text-sm text-white"
                            >
                                Approve purchase
                            </button>
                            <button
                                type="button"
                                disabled={cancel.processing}
                                onClick={() =>
                                    cancel.post(
                                        `/admin/orders/${order.ulid}/cancel`,
                                    )
                                }
                                className="rounded border px-3 py-1 text-sm text-red-600"
                            >
                                Cancel purchase
                            </button>
                        </div>
                    )}
                </div>
                <h2 className="mt-8 mb-3 font-medium">Items</h2>
                <div className="space-y-2">
                    {order.items.map((item) => (
                        <div
                            key={item.id}
                            className="flex justify-between rounded border p-3 text-sm"
                        >
                            <div>
                                <p className="font-medium">{item.name}</p>
                                <p className="text-neutral-500">
                                    SKU {item.sku} · Qty {item.quantity} ·
                                    Product status: {item.product_status ?? '—'}{' '}
                                    · Card status: {item.card_status ?? '—'}
                                </p>
                            </div>
                            <span>
                                {(item.line_total_cents / 100).toFixed(2)}{' '}
                                {order.currency}
                            </span>
                        </div>
                    ))}
                </div>
                <h2 className="mt-8 mb-3 font-medium">Payments</h2>
                <ul className="space-y-2 text-sm">
                    {order.payments.map((payment) => (
                        <li key={payment.id}>
                            {payment.method} · {payment.status} ·{' '}
                            {(payment.amount_cents / 100).toFixed(2)}{' '}
                            {order.currency}
                        </li>
                    ))}
                </ul>
                <h2 className="mt-8 mb-3 font-medium">Shipping address</h2>
                {order.addresses.map((address) => (
                    <p key={address.type} className="text-sm">
                        {address.first_name} {address.last_name},{' '}
                        {address.line_1}, {address.city} {address.postal_code},{' '}
                        {address.country}
                    </p>
                ))}
            </main>
        </>
    );
}
