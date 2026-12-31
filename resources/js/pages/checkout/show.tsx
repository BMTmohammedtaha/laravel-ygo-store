import { Head, useForm } from '@inertiajs/react';
import { formatAmount } from '@/lib/format';

type CartItem = {
    id: number;
    product_id: number;
    name: string | null;
    quantity: number;
    price_cents: number | null;
    line_total_cents: number;
};

type Props = {
    items: CartItem[];
    subtotal_cents: number;
    payment_methods: string[];
};

export default function CheckoutShow({
    items,
    subtotal_cents,
    payment_methods,
}: Props) {
    const form = useForm({
        payment_method: payment_methods[0] ?? 'manual',
        customer_note: '',
        shipping: {
            first_name: '',
            last_name: '',
            line_1: '',
            city: '',
            postal_code: '',
            country: 'US',
        },
    });

    return (
        <>
            <Head title="Checkout" />
            <main className="mx-auto max-w-4xl p-6">
                <h1 className="mb-6 text-2xl font-semibold">Checkout</h1>
                {items.length === 0 ? (
                    <p>Your cart is empty.</p>
                ) : (
                    <div className="grid gap-8 md:grid-cols-2">
                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                form.post('/checkout');
                            }}
                            className="space-y-3"
                        >
                            <h2 className="font-medium">Shipping address</h2>
                            <input
                                className="w-full rounded border p-2"
                                placeholder="First name"
                                value={form.data.shipping.first_name}
                                onChange={(event) =>
                                    form.setData('shipping', {
                                        ...form.data.shipping,
                                        first_name: event.target.value,
                                    })
                                }
                            />
                            <input
                                className="w-full rounded border p-2"
                                placeholder="Last name"
                                value={form.data.shipping.last_name}
                                onChange={(event) =>
                                    form.setData('shipping', {
                                        ...form.data.shipping,
                                        last_name: event.target.value,
                                    })
                                }
                            />
                            <input
                                className="w-full rounded border p-2"
                                placeholder="Address"
                                value={form.data.shipping.line_1}
                                onChange={(event) =>
                                    form.setData('shipping', {
                                        ...form.data.shipping,
                                        line_1: event.target.value,
                                    })
                                }
                            />
                            <input
                                className="w-full rounded border p-2"
                                placeholder="City"
                                value={form.data.shipping.city}
                                onChange={(event) =>
                                    form.setData('shipping', {
                                        ...form.data.shipping,
                                        city: event.target.value,
                                    })
                                }
                            />
                            <input
                                className="w-full rounded border p-2"
                                placeholder="Postal code"
                                value={form.data.shipping.postal_code}
                                onChange={(event) =>
                                    form.setData('shipping', {
                                        ...form.data.shipping,
                                        postal_code: event.target.value,
                                    })
                                }
                            />
                            <input
                                className="w-full rounded border p-2"
                                placeholder="Country code"
                                value={form.data.shipping.country}
                                onChange={(event) =>
                                    form.setData('shipping', {
                                        ...form.data.shipping,
                                        country: event.target.value,
                                    })
                                }
                            />
                            <select
                                className="w-full rounded border p-2"
                                value={form.data.payment_method}
                                onChange={(event) =>
                                    form.setData(
                                        'payment_method',
                                        event.target.value,
                                    )
                                }
                            >
                                {payment_methods.map((method) => (
                                    <option key={method} value={method}>
                                        {method}
                                    </option>
                                ))}
                            </select>
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="rounded bg-black px-4 py-2 text-white"
                            >
                                Place order
                            </button>
                        </form>
                        <aside>
                            <h2 className="font-medium">Order summary</h2>
                            <ul className="mt-3 space-y-2 text-sm">
                                {items.map((item) => (
                                    <li
                                        key={item.id}
                                        className="flex justify-between"
                                    >
                                        <span>
                                            {item.name} × {item.quantity}
                                        </span>
                                        <span>
                                            {formatAmount(
                                                item.line_total_cents / 100,
                                            )}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                            <p className="mt-4 font-semibold">
                                Total: {formatAmount(subtotal_cents / 100)} DA
                            </p>
                        </aside>
                    </div>
                )}
            </main>
        </>
    );
}
