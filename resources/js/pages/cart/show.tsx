import { Head, Link, router } from '@inertiajs/react';

type CartItem = {
    id: number;
    product_id: number;
    name: string | null;
    quantity: number;
    price_cents: number | null;
    line_total_cents: number;
    stock_quantity: number | null;
};

type Props = {
    items: CartItem[];
    subtotal_cents: number;
};

export default function CartShow({ items, subtotal_cents }: Props) {
    return (
        <>
            <Head title="Cart" />
            <main className="mx-auto max-w-4xl p-6">
                <h1 className="mb-6 text-2xl font-semibold">Your cart</h1>
                {items.length === 0 ? (
                    <p>
                        Your cart is empty.{' '}
                        <Link href="/products" className="underline">
                            Browse products
                        </Link>
                    </p>
                ) : (
                    <>
                        <div className="space-y-3">
                            {items.map((item) => (
                                <div
                                    key={item.id}
                                    className="flex items-center justify-between rounded-lg border p-4"
                                >
                                    <div>
                                        <p className="font-medium">
                                            {item.name}
                                        </p>
                                        <p className="text-sm text-neutral-500">
                                            Qty {item.quantity} ·{' '}
                                            {(
                                                item.line_total_cents / 100
                                            ).toFixed(2)}{' '}
                                            USD
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        className="text-sm text-red-600"
                                        onClick={() =>
                                            router.delete(
                                                `/cart/items/${item.id}`,
                                            )
                                        }
                                    >
                                        Remove
                                    </button>
                                </div>
                            ))}
                        </div>
                        <div className="mt-6 flex items-center justify-between">
                            <p className="font-semibold">
                                Subtotal: {(subtotal_cents / 100).toFixed(2)}{' '}
                                USD
                            </p>
                            <Link
                                href="/checkout"
                                className="rounded bg-black px-4 py-2 text-white"
                            >
                                Checkout
                            </Link>
                        </div>
                    </>
                )}
            </main>
        </>
    );
}
