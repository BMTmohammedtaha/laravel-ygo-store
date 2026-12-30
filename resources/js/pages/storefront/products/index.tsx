import { Head, Link, useForm } from '@inertiajs/react';

type Product = {
    id: number;
    ulid: string;
    name: string;
    sku: string;
    price_cents: number;
    stock_quantity: number;
    availability: string;
    status: string;
    image_path: string | null;
    card: { name: string; slug: string; status: string } | null;
};

type Paginated<T> = {
    data: T[];
};

type Props = {
    products: Paginated<Product>;
};

export default function ProductsIndex({ products }: Props) {
    return (
        <>
            <Head title="Products" />
            <main className="mx-auto max-w-6xl p-6">
                <h1 className="mb-6 text-2xl font-semibold">Products</h1>
                {products.data.length === 0 ? (
                    <p>No products available.</p>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {products.data.map((product) => (
                            <ProductCard key={product.id} product={product} />
                        ))}
                    </div>
                )}
            </main>
        </>
    );
}

function ProductCard({ product }: { product: Product }) {
    const form = useForm({
        product_id: product.id,
        quantity: 1,
    });

    return (
        <article className="rounded-lg border p-4">
            <h2 className="font-medium">
                <Link href={`/products/${product.ulid}`}>{product.name}</Link>
            </h2>
            {product.card && (
                <Link
                    href={`/cards/${product.card.slug}`}
                    className="text-sm text-neutral-500"
                >
                    {product.card.name}
                </Link>
            )}
            <p className="mt-2">{(product.price_cents / 100).toFixed(2)} USD</p>
            <p className="text-sm text-neutral-500">
                {product.stock_quantity > 0
                    ? `${product.stock_quantity} in stock`
                    : 'Out of stock'}
            </p>
            <form
                className="mt-3"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post('/cart/items');
                }}
            >
                <button
                    type="submit"
                    disabled={form.processing || product.stock_quantity < 1}
                    className="rounded border px-3 py-1 text-sm"
                >
                    Add to cart
                </button>
            </form>
        </article>
    );
}
