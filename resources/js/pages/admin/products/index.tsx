import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { formatAmount } from '@/lib/format';
import ConfirmDialog from '@/components/confirm-dialog';

type ProductRow = {
    id: number;
    ulid: string;
    name: string;
    sku: string;
    type: string;
    status: string;
    price_cents: number;
    stock_quantity: number;
    availability: string;
    category: string | null;
    owner_id: number | null;
    owner_name: string | null;
    images_count: number;
    image_path: string | null;
    image_alt: string;
    deleted_at: string | null;
};
type Page<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
};
type Props = {
    products: Page<ProductRow>;
    filters: Record<string, string | number | boolean | undefined>;
    types: Record<string, string>;
    categories: { id: number; name: string }[];
};

export default function ProductsIndex({
    products,
    filters,
    types,
    categories,
}: Props) {
    const [selected, setSelected] = useState<number[]>([]);
    const [archiveTarget, setArchiveTarget] = useState<ProductRow | null>(null);
    const bulk = useForm<{
        ids: number[];
        action: string;
        category_id: string;
        adjustment_type: 'fixed' | 'percent';
        adjustment_value: number;
        direction: 'increase' | 'decrease';
        quantity: number;
        status: string;
    }>({
        ids: [],
        action: 'activate',
        category_id: '',
        adjustment_type: 'fixed',
        adjustment_value: 0,
        direction: 'increase',
        quantity: 0,
        status: 'active',
    });
    const filter = (key: string, value: string) =>
        router.get(
            '/admin/products',
            { ...filters, [key]: value || undefined },
            { preserveState: true, replace: true },
        );
    const applyBulk = () => {
        bulk.setData('ids', selected);
        bulk.post('/admin/products/bulk');
    };

    return (
        <>
            <Head title="Products" />
            <main className="space-y-6">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold">Products</h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Manage listings, stock and catalog details.
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <a
                            className="rounded-md border px-3 py-2 text-sm"
                            href="/admin/products/export"
                        >
                            Export CSV
                        </a>
                        <Link
                            className="rounded-md border px-3 py-2 text-sm"
                            href="/admin/products/import"
                        >
                            Import CSV
                        </Link>
                        <Link
                            className="rounded-md bg-primary px-3 py-2 text-sm text-primary-foreground"
                            href="/admin/products/create"
                        >
                            Add product
                        </Link>
                    </div>
                </div>
                <div className="grid gap-3 rounded-lg border p-4 sm:grid-cols-2 lg:grid-cols-6">
                    <label className="text-sm">
                        Search
                        <input
                            className="mt-1 w-full rounded-md border bg-background px-3 py-2"
                            defaultValue={String(filters.search ?? '')}
                            placeholder="Name or SKU"
                            onKeyDown={(event) =>
                                event.key === 'Enter' &&
                                filter('search', event.currentTarget.value)
                            }
                        />
                    </label>
                    <label className="text-sm">
                        Type
                        <select
                            className="mt-1 w-full rounded-md border bg-background px-3 py-2"
                            value={String(filters.type ?? '')}
                            onChange={(event) =>
                                filter('type', event.target.value)
                            }
                        >
                            <option value="">All types</option>
                            {Object.entries(types).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="text-sm">
                        Status
                        <select
                            className="mt-1 w-full rounded-md border bg-background px-3 py-2"
                            value={String(filters.status ?? '')}
                            onChange={(event) =>
                                filter('status', event.target.value)
                            }
                        >
                            <option value="">Any status</option>
                            <option value="active">Active</option>
                            <option value="draft">Draft</option>
                            <option value="pending_purchase">
                                Pending purchase
                            </option>
                            <option value="low_stock">Low stock</option>
                            <option value="out_of_stock">Out of stock</option>
                        </select>
                    </label>
                    <label className="text-sm">
                        Category
                        <select
                            className="mt-1 w-full rounded-md border bg-background px-3 py-2"
                            value={String(filters.category_id ?? '')}
                            onChange={(event) =>
                                filter('category_id', event.target.value)
                            }
                        >
                            <option value="">All categories</option>
                            {categories.map((category) => (
                                <option key={category.id} value={category.id}>
                                    {category.name}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="flex items-center gap-2 self-end pb-2 text-sm">
                        <input
                            type="checkbox"
                            checked={Boolean(filters.archived)}
                            onChange={(event) =>
                                filter(
                                    'archived',
                                    event.target.checked ? '1' : '',
                                )
                            }
                        />{' '}
                        Archived
                    </label>
                    <label className="flex items-center gap-2 self-end pb-2 text-sm">
                        <input
                            type="checkbox"
                            checked={Boolean(filters.featured)}
                            onChange={(event) =>
                                filter(
                                    'featured',
                                    event.target.checked ? '1' : '',
                                )
                            }
                        />{' '}
                        Featured
                    </label>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <label className="text-sm">
                        Sort
                        <select
                            value={String(filters.sort ?? 'created_at')}
                            onChange={(event) =>
                                filter('sort', event.target.value)
                            }
                            className="ml-2 rounded-md border bg-background px-3 py-2"
                        >
                            <option value="created_at">Newest</option>
                            <option value="name">Name</option>
                            <option value="sku">SKU</option>
                            <option value="price_cents">Price</option>
                            <option value="stock_quantity">Stock</option>
                        </select>
                    </label>
                    <select
                        aria-label="Bulk action"
                        value={bulk.data.action}
                        onChange={(event) =>
                            bulk.setData('action', event.target.value)
                        }
                        className="rounded-md border bg-background px-3 py-2 text-sm"
                    >
                        <option value="activate">Activate</option>
                        <option value="draft">Move to draft</option>
                        <option value="archive">Archive</option>
                        <option value="change_category">Change category</option>
                        <option value="adjust_price">Adjust price</option>
                        <option value="set_quantity">Set stock quantity</option>
                        <option value="set_status">Change status</option>
                    </select>
                    {bulk.data.action === 'set_quantity' && (
                        <label className="text-sm">
                            Quantity
                            <input
                                aria-label="Bulk stock quantity"
                                type="number"
                                min="0"
                                max="1000000"
                                step="1"
                                value={bulk.data.quantity}
                                onChange={(event) =>
                                    bulk.setData(
                                        'quantity',
                                        Number(event.target.value),
                                    )
                                }
                                className="ml-2 w-28 rounded-md border bg-background px-3 py-2"
                            />
                        </label>
                    )}
                    {bulk.data.action === 'set_status' && (
                        <select
                            aria-label="Bulk product status"
                            value={bulk.data.status}
                            onChange={(event) =>
                                bulk.setData('status', event.target.value)
                            }
                            className="rounded-md border bg-background px-3 py-2 text-sm"
                        >
                            <option value="draft">Draft</option>
                            <option value="active">Active</option>
                            <option value="pending_purchase">
                                Pending purchase
                            </option>
                        </select>
                    )}
                    {bulk.data.action === 'change_category' && (
                        <select
                            aria-label="Bulk category"
                            value={bulk.data.category_id}
                            onChange={(event) =>
                                bulk.setData('category_id', event.target.value)
                            }
                            className="rounded-md border bg-background px-3 py-2 text-sm"
                        >
                            <option value="">Choose category</option>
                            {categories.map((category) => (
                                <option key={category.id} value={category.id}>
                                    {category.name}
                                </option>
                            ))}
                        </select>
                    )}
                    {bulk.data.action === 'adjust_price' && (
                        <div className="flex flex-wrap gap-2">
                            <select
                                aria-label="Price adjustment type"
                                value={bulk.data.adjustment_type}
                                onChange={(event) =>
                                    bulk.setData(
                                        'adjustment_type',
                                        event.target.value as
                                            | 'fixed'
                                            | 'percent',
                                    )
                                }
                                className="rounded-md border bg-background px-3 py-2 text-sm"
                            >
                                <option value="fixed">Amount</option>
                                <option value="percent">Percent</option>
                            </select>
                            <input
                                aria-label="Price adjustment value"
                                type="number"
                                min="0"
                                step="0.01"
                                value={bulk.data.adjustment_value}
                                onChange={(event) =>
                                    bulk.setData(
                                        'adjustment_value',
                                        Number(event.target.value),
                                    )
                                }
                                className="w-28 rounded-md border bg-background px-3 py-2 text-sm"
                            />
                            <select
                                aria-label="Price adjustment direction"
                                value={bulk.data.direction}
                                onChange={(event) =>
                                    bulk.setData(
                                        'direction',
                                        event.target.value as
                                            | 'increase'
                                            | 'decrease',
                                    )
                                }
                                className="rounded-md border bg-background px-3 py-2 text-sm"
                            >
                                <option value="increase">Increase</option>
                                <option value="decrease">Decrease</option>
                            </select>
                        </div>
                    )}
                    <button
                        disabled={!selected.length || bulk.processing}
                        onClick={applyBulk}
                        className="rounded-md border px-3 py-2 text-sm disabled:opacity-50"
                    >
                        Apply to {selected.length} selected
                    </button>
                    {Object.keys(bulk.errors).length > 0 && (
                        <span role="alert" className="text-sm text-destructive">
                            {Object.values(bulk.errors).join(' ')}
                        </span>
                    )}
                    <span className="text-sm text-muted-foreground">
                        {products.total} products
                    </span>
                </div>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[760px] text-left text-sm">
                        <thead className="bg-muted/50">
                            <tr>
                                <th className="p-3">
                                    <input
                                        aria-label="Select all on page"
                                        type="checkbox"
                                        checked={
                                            products.data.length > 0 &&
                                            selected.length ===
                                                products.data.length
                                        }
                                        onChange={(event) =>
                                            setSelected(
                                                event.target.checked
                                                    ? products.data.map(
                                                          (item) => item.id,
                                                      )
                                                    : [],
                                            )
                                        }
                                    />
                                </th>
                                <th className="p-3">Product</th>
                                <th className="p-3">Type</th>
                                <th className="p-3">Status</th>
                                <th className="p-3">Price</th>
                                <th className="p-3">Stock</th>
                                <th className="p-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {products.data.map((product) => (
                                <tr key={product.ulid}>
                                    <td className="p-3">
                                        <input
                                            aria-label={`Select ${product.name}`}
                                            type="checkbox"
                                            checked={selected.includes(
                                                product.id,
                                            )}
                                            onChange={(event) =>
                                                setSelected(
                                                    event.target.checked
                                                        ? [
                                                              ...selected,
                                                              product.id,
                                                          ]
                                                        : selected.filter(
                                                              (id) =>
                                                                  id !==
                                                                  product.id,
                                                          ),
                                                )
                                            }
                                        />
                                    </td>
                                    <td className="p-3">
                                        <div className="flex items-center gap-3">
                                            {product.image_path ? (
                                                <img
                                                    src={`/storage/${product.image_path}`}
                                                    alt={product.image_alt}
                                                    className="h-12 w-12 shrink-0 rounded border object-cover"
                                                    loading="lazy"
                                                />
                                            ) : (
                                                <div
                                                    role="img"
                                                    aria-label={`No image for ${product.name}`}
                                                    className="flex h-12 w-12 shrink-0 items-center justify-center rounded border bg-muted text-[10px] text-muted-foreground"
                                                >
                                                    No image
                                                </div>
                                            )}
                                            <div>
                                                <Link
                                                    className="font-medium hover:underline"
                                                    href={`/admin/products/${product.ulid}`}
                                                >
                                                    {product.name}
                                                </Link>
                                                <div className="text-xs text-muted-foreground">
                                                    {product.sku}
                                                    {product.category
                                                        ? ` · ${product.category}`
                                                        : ''}
                                                    {` · ${product.owner_name ?? 'Platform admin'}`}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td className="p-3 capitalize">
                                        {product.type.replaceAll('_', ' ')}
                                    </td>
                                    <td className="p-3 capitalize">
                                        {product.deleted_at
                                            ? 'Archived'
                                            : product.status.replaceAll(
                                                  '_',
                                                  ' ',
                                              )}
                                    </td>
                                    <td className="p-3">
                                        DA{' '}
                                        {formatAmount(
                                            product.price_cents / 100,
                                        )}
                                    </td>
                                    <td className="p-3">
                                        {product.stock_quantity}{' '}
                                        <span className="text-xs text-muted-foreground">
                                            {product.availability.replaceAll(
                                                '_',
                                                ' ',
                                            )}
                                        </span>
                                    </td>
                                    <td className="space-x-2 p-3">
                                        {product.deleted_at ? (
                                            <button
                                                className="underline"
                                                onClick={() =>
                                                    router.post(
                                                        `/admin/products/${product.ulid}/restore`,
                                                    )
                                                }
                                            >
                                                Restore
                                            </button>
                                        ) : (
                                            <>
                                                <Link
                                                    className="underline"
                                                    href={`/admin/products/${product.ulid}/edit`}
                                                >
                                                    Edit
                                                </Link>
                                                <button
                                                    className="underline"
                                                    onClick={() =>
                                                        setArchiveTarget(
                                                            product,
                                                        )
                                                    }
                                                >
                                                    Archive
                                                </button>
                                            </>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {products.data.length === 0 && (
                        <div className="p-10 text-center">
                            <h2 className="font-medium">No products found</h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Adjust filters or add the first listing.
                            </p>
                        </div>
                    )}
                </div>
                <nav
                    aria-label="Product pages"
                    className="flex flex-wrap gap-1"
                >
                    {products.links.map((link, index) => (
                        <button
                            key={`${link.label}-${index}`}
                            disabled={!link.url}
                            onClick={() => link.url && router.visit(link.url)}
                            className={`rounded border px-3 py-1 text-sm ${link.active ? 'bg-primary text-primary-foreground' : ''}`}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ))}
                </nav>
                <ConfirmDialog
                    open={archiveTarget !== null}
                    onOpenChange={(open) => !open && setArchiveTarget(null)}
                    title={`Archive ${archiveTarget?.name ?? 'product'}?`}
                    description="This product will be archived and removed from the active catalog."
                    confirmLabel="Archive product"
                    destructive
                    onConfirm={() => {
                        if (!archiveTarget) return;
                        router.delete(`/admin/products/${archiveTarget.ulid}`, {
                            onSuccess: () => setArchiveTarget(null),
                        });
                    }}
                />
            </main>
        </>
    );
}
