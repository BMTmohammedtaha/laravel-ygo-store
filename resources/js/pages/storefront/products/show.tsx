import { Head, Link, useForm } from '@inertiajs/react';

type Product = {
    id: number;
    ulid: string;
    name: string;
    sku: string;
    price_cents: number;
    stock_quantity: number;
    availability: string;
    image_path: string | null;
    card: { name: string; slug: string; status: string } | null;
    set: { name: string; code: string } | null;
    rarity: string | null;
    condition: string | null;
};

type Props = {
    product: Product;
};

export default function ProductShow({ product }: Props) {
    const form = useForm({
        product_id: product.id,
        quantity: 1,
    });

    return (
        <>
            <Head title={product.name} />
            <main className="mx-auto max-w-3xl p-6">
                <Link href="/products" className="text-sm text-neutral-500">
                    Back to products
                </Link>
                <h1 className="mt-2 text-2xl font-semibold">{product.name}</h1>
                {product.card && (
                    <Link
                        href={`/cards/${product.card.slug}`}
                        className="text-sm text-neutral-500"
                    >
                        {product.card.name}
                    </Link>
                )}
                <p className="mt-4 text-lg">
                    {(product.price_cents / 100).toFixed(2)} USD
                </p>
                <p>{product.stock_quantity} in stock</p>
                <dl className="mt-4 grid grid-cols-2 gap-2 text-sm">
                    {product.set && (
                        <>
                            <dt>Set</dt>
                            <dd>
                                {product.set.name} ({product.set.code})
                            </dd>
                        </>
                    )}
                    {product.rarity && (
                        <>
                            <dt>Rarity</dt>
                            <dd>{product.rarity}</dd>
                        </>
                    )}
                    {product.condition && (
                        <>
                            <dt>Condition</dt>
                            <dd>{product.condition}</dd>
                        </>
                    )}
                </dl>
                <form
                    className="mt-6"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post('/cart/items');
                    }}
                >
                    <button
                        type="submit"
                        disabled={form.processing || product.stock_quantity < 1}
                        className="rounded border px-4 py-2"
                    >
                        Add to cart
                    </button>
                </form>
            </main>
        </>
    );
}
