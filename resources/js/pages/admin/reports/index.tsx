import { Head, Link, router } from '@inertiajs/react';
import {
    ReportBarChart,
    type SalesPoint,
} from '@/components/admin/report-bar-chart';
import { Pagination } from '@/components/store/pagination';
import { StatusBadge } from '@/components/status-badge';
import { Input } from '@/components/ui/input';
import type { Paginator } from '@/types';

type SalesReport = {
    days: number;
    from: string;
    to: string;
    series: SalesPoint[];
    totals: {
        orders_count: number;
        paid_orders_count: number;
        net_revenue_formatted: string;
        average_order_value_formatted: string;
    };
};

type ProductsReport = {
    best_sellers: {
        product_id: number | null;
        product_ulid: string | null;
        product_deleted: boolean;
        sku: string | null;
        product_name: string;
        quantity_sold: number;
        revenue_formatted: string;
    }[];
    sales_by_type: {
        product_type: string;
        quantity_sold: number;
        revenue_formatted: string;
    }[];
    sales_by_category: {
        category_id: number | null;
        category_name: string;
        quantity_sold: number;
        revenue_formatted: string;
    }[];
};

type InventoryMovementRow = {
    id: number;
    product_id: number;
    product_ulid: string | null;
    product_name: string;
    product_sku: string | null;
    product_deleted: boolean;
    quantity_delta: number;
    quantity_before: number;
    quantity_after: number;
    type: string;
    reason: string | null;
    reference_type: string | null;
    reference_id: number | null;
    user_name: string;
    created_at: string | null;
};

type InventoryReport = {
    global_threshold: number;
    low_stock_products: {
        id: number;
        ulid: string;
        name: string;
        sku: string;
        type: string;
        category: string | null;
        stock_quantity: number;
        effective_threshold: number;
        is_out_of_stock: boolean;
    }[];
    movements: Paginator<InventoryMovementRow>;
    movement_types: Record<string, string>;
};

type Props = {
    section: 'sales' | 'products' | 'inventory';
    sales: SalesReport | null;
    products: ProductsReport | null;
    inventory: InventoryReport | null;
    filters: {
        section: string;
        days: number;
        type: string | null;
        product: string | null;
        from: string | null;
        to: string | null;
    };
};

const tabs: { id: 'sales' | 'products' | 'inventory'; label: string }[] = [
    { id: 'sales', label: 'Sales' },
    { id: 'products', label: 'Products' },
    { id: 'inventory', label: 'Inventory' },
];

export default function AdminReportsIndex({
    section,
    sales,
    products,
    inventory,
    filters,
}: Props) {
    const switchSection = (next: 'sales' | 'products' | 'inventory') => {
        router.get(
            '/admin/reports',
            {
                section: next,
                days: next === 'sales' ? filters.days : undefined,
            },
            { preserveScroll: true, replace: true },
        );
    };

    const switchDays = (days: number) => {
        router.get(
            '/admin/reports',
            { section: 'sales', days },
            { preserveScroll: true, replace: true },
        );
    };

    const applyInventoryFilter = (
        key: 'type' | 'product' | 'from' | 'to',
        value: string,
    ) => {
        router.get(
            '/admin/reports',
            {
                section: 'inventory',
                type: filters.type || undefined,
                product: filters.product || undefined,
                from: filters.from || undefined,
                to: filters.to || undefined,
                [key]: value || undefined,
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Reports" />
            <main className="space-y-6">
                <header>
                    <h1 className="text-2xl font-semibold">Reports</h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Net revenue equals paid payments minus refunds,
                        excluding cancelled orders, attributed to order placed
                        date.
                    </p>
                </header>

                <div
                    role="tablist"
                    aria-label="Report sections"
                    className="flex flex-wrap gap-1 border-b pb-2"
                >
                    {tabs.map((tab) => {
                        const active = section === tab.id;
                        return (
                            <button
                                key={tab.id}
                                type="button"
                                role="tab"
                                aria-selected={active}
                                onClick={() => switchSection(tab.id)}
                                className={`rounded-md px-3 py-1.5 text-sm font-medium ${
                                    active
                                        ? 'bg-primary text-primary-foreground'
                                        : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                                }`}
                            >
                                {tab.label}
                            </button>
                        );
                    })}
                </div>

                {section === 'sales' && sales && (
                    <div className="space-y-6">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <p className="text-sm text-muted-foreground">
                                Showing {sales.from} to {sales.to}
                            </p>
                            <div className="flex gap-1">
                                {[7, 30, 90].map((d) => (
                                    <button
                                        key={d}
                                        type="button"
                                        onClick={() => switchDays(d)}
                                        className={`rounded-md border px-3 py-1.5 text-sm ${
                                            sales.days === d
                                                ? 'border-primary bg-primary text-primary-foreground'
                                                : 'hover:bg-muted'
                                        }`}
                                    >
                                        {d} days
                                    </button>
                                ))}
                            </div>
                        </div>

                        <section className="grid gap-3 sm:grid-cols-3">
                            <article className="rounded-lg border bg-card p-4">
                                <p className="text-xs text-muted-foreground">
                                    Net revenue
                                </p>
                                <p className="mt-1 text-2xl font-semibold tabular-nums">
                                    {sales.totals.net_revenue_formatted}
                                </p>
                            </article>
                            <article className="rounded-lg border bg-card p-4">
                                <p className="text-xs text-muted-foreground">
                                    Orders placed (excl. cancelled)
                                </p>
                                <p className="mt-1 text-2xl font-semibold tabular-nums">
                                    {sales.totals.orders_count}
                                </p>
                            </article>
                            <article className="rounded-lg border bg-card p-4">
                                <p className="text-xs text-muted-foreground">
                                    Average order value (
                                    {sales.totals.paid_orders_count} paid)
                                </p>
                                <p className="mt-1 text-2xl font-semibold tabular-nums">
                                    {sales.totals.average_order_value_formatted}
                                </p>
                            </article>
                        </section>

                        <section className="rounded-lg border p-4">
                            <ReportBarChart series={sales.series} />
                        </section>

                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full min-w-[420px] text-sm">
                                <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            Date
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Orders
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Net revenue
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {sales.series.map((row) => (
                                        <tr key={row.date}>
                                            <td className="px-4 py-2.5 font-mono text-xs">
                                                {row.date}
                                            </td>
                                            <td className="px-4 py-2.5 text-right tabular-nums">
                                                {row.orders_count}
                                            </td>
                                            <td className="px-4 py-2.5 text-right tabular-nums">
                                                {row.net_revenue_formatted}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                {section === 'products' && products && (
                    <div className="space-y-6">
                        <section className="overflow-hidden rounded-lg border">
                            <div className="border-b p-4">
                                <h2 className="font-semibold">
                                    Best sellers (top 20)
                                </h2>
                                <p className="text-xs text-muted-foreground">
                                    Excludes cancelled and refunded orders.
                                </p>
                            </div>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[520px] text-sm">
                                    <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                                        <tr>
                                            <th className="px-4 py-3 font-medium">
                                                Product
                                            </th>
                                            <th className="px-4 py-3 font-medium">
                                                SKU
                                            </th>
                                            <th className="px-4 py-3 text-right font-medium">
                                                Qty sold
                                            </th>
                                            <th className="px-4 py-3 text-right font-medium">
                                                Line revenue
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {products.best_sellers.map(
                                            (item, i) => (
                                                <tr
                                                    key={`${item.product_id ?? 'x'}-${i}`}
                                                >
                                                    <td className="px-4 py-2.5 font-medium">
                                                        {item.product_ulid &&
                                                        !item.product_deleted ? (
                                                            <Link
                                                                href={`/admin/products/${item.product_ulid}`}
                                                                className="hover:underline"
                                                            >
                                                                {
                                                                    item.product_name
                                                                }
                                                            </Link>
                                                        ) : (
                                                            <span>
                                                                {
                                                                    item.product_name
                                                                }
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-4 py-2.5 font-mono text-xs text-muted-foreground">
                                                        {item.sku ?? '—'}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-right tabular-nums">
                                                        {item.quantity_sold}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-right tabular-nums">
                                                        {item.revenue_formatted}
                                                    </td>
                                                </tr>
                                            ),
                                        )}
                                        {products.best_sellers.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={4}
                                                    className="px-4 py-8 text-center text-muted-foreground"
                                                >
                                                    No product sales yet.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <div className="grid gap-6 lg:grid-cols-2">
                            <section className="overflow-hidden rounded-lg border">
                                <div className="border-b p-4">
                                    <h2 className="font-semibold">
                                        Sales by product type
                                    </h2>
                                </div>
                                <table className="w-full text-sm">
                                    <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                                        <tr>
                                            <th className="px-4 py-2.5 font-medium">
                                                Type
                                            </th>
                                            <th className="px-4 py-2.5 text-right font-medium">
                                                Qty
                                            </th>
                                            <th className="px-4 py-2.5 text-right font-medium">
                                                Revenue
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {products.sales_by_type.map((row) => (
                                            <tr key={row.product_type}>
                                                <td className="px-4 py-2.5 capitalize">
                                                    {row.product_type.replaceAll(
                                                        '_',
                                                        ' ',
                                                    )}
                                                </td>
                                                <td className="px-4 py-2.5 text-right tabular-nums">
                                                    {row.quantity_sold}
                                                </td>
                                                <td className="px-4 py-2.5 text-right tabular-nums">
                                                    {row.revenue_formatted}
                                                </td>
                                            </tr>
                                        ))}
                                        {products.sales_by_type.length ===
                                            0 && (
                                            <tr>
                                                <td
                                                    colSpan={3}
                                                    className="px-4 py-8 text-center text-muted-foreground"
                                                >
                                                    No sales data yet.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </section>

                            <section className="overflow-hidden rounded-lg border">
                                <div className="border-b p-4">
                                    <h2 className="font-semibold">
                                        Sales by category
                                    </h2>
                                    <p className="text-xs text-muted-foreground">
                                        Uses current product category; deleted
                                        products appear under Uncategorized.
                                    </p>
                                </div>
                                <table className="w-full text-sm">
                                    <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                                        <tr>
                                            <th className="px-4 py-2.5 font-medium">
                                                Category
                                            </th>
                                            <th className="px-4 py-2.5 text-right font-medium">
                                                Qty
                                            </th>
                                            <th className="px-4 py-2.5 text-right font-medium">
                                                Revenue
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {products.sales_by_category.map(
                                            (row, i) => (
                                                <tr
                                                    key={`${row.category_id ?? 'uncat'}-${i}`}
                                                >
                                                    <td className="px-4 py-2.5">
                                                        {row.category_name}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-right tabular-nums">
                                                        {row.quantity_sold}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-right tabular-nums">
                                                        {row.revenue_formatted}
                                                    </td>
                                                </tr>
                                            ),
                                        )}
                                        {products.sales_by_category.length ===
                                            0 && (
                                            <tr>
                                                <td
                                                    colSpan={3}
                                                    className="px-4 py-8 text-center text-muted-foreground"
                                                >
                                                    No sales data yet.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </section>
                        </div>
                    </div>
                )}

                {section === 'inventory' && inventory && (
                    <div className="space-y-6">
                        <section className="overflow-hidden rounded-lg border">
                            <div className="border-b p-4">
                                <h2 className="font-semibold">
                                    Low stock &amp; out of stock active products
                                </h2>
                                <p className="text-xs text-muted-foreground">
                                    Global low-stock threshold:{' '}
                                    {inventory.global_threshold} (per-product
                                    overrides respected).
                                </p>
                            </div>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[600px] text-sm">
                                    <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                                        <tr>
                                            <th className="px-4 py-2.5 font-medium">
                                                Product
                                            </th>
                                            <th className="px-4 py-2.5 font-medium">
                                                SKU
                                            </th>
                                            <th className="px-4 py-2.5 font-medium">
                                                Category
                                            </th>
                                            <th className="px-4 py-2.5 text-right font-medium">
                                                Stock
                                            </th>
                                            <th className="px-4 py-2.5 text-right font-medium">
                                                Threshold
                                            </th>
                                            <th className="px-4 py-2.5 font-medium">
                                                Status
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {inventory.low_stock_products.map(
                                            (item) => (
                                                <tr key={item.id}>
                                                    <td className="px-4 py-2.5 font-medium">
                                                        <Link
                                                            href={`/admin/products/${item.ulid}`}
                                                            className="hover:underline"
                                                        >
                                                            {item.name}
                                                        </Link>
                                                    </td>
                                                    <td className="px-4 py-2.5 font-mono text-xs text-muted-foreground">
                                                        {item.sku}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-muted-foreground">
                                                        {item.category ?? '—'}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-right font-semibold tabular-nums">
                                                        {item.stock_quantity}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-right text-muted-foreground tabular-nums">
                                                        {
                                                            item.effective_threshold
                                                        }
                                                    </td>
                                                    <td className="px-4 py-2.5">
                                                        <StatusBadge
                                                            status={
                                                                item.is_out_of_stock
                                                                    ? 'out_of_stock'
                                                                    : 'low_stock'
                                                            }
                                                        />
                                                    </td>
                                                </tr>
                                            ),
                                        )}
                                        {inventory.low_stock_products.length ===
                                            0 && (
                                            <tr>
                                                <td
                                                    colSpan={6}
                                                    className="px-4 py-8 text-center text-muted-foreground"
                                                >
                                                    All active products are
                                                    above their stock
                                                    thresholds.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <section className="space-y-4">
                            <h2 className="font-semibold">
                                Inventory movements
                            </h2>

                            <div className="grid gap-3 rounded-lg border p-4 sm:grid-cols-4">
                                <label className="text-sm">
                                    <span className="text-xs text-muted-foreground">
                                        Type
                                    </span>
                                    <select
                                        className="mt-1 h-9 w-full rounded-md border bg-background px-3 text-sm"
                                        value={filters.type ?? ''}
                                        onChange={(e) =>
                                            applyInventoryFilter(
                                                'type',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        <option value="">All types</option>
                                        {Object.entries(
                                            inventory.movement_types,
                                        ).map(([value, label]) => (
                                            <option key={value} value={value}>
                                                {label}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                                <label className="text-sm">
                                    <span className="text-xs text-muted-foreground">
                                        Product ID
                                    </span>
                                    <Input
                                        className="mt-1"
                                        value={filters.product ?? ''}
                                        onChange={(e) =>
                                            applyInventoryFilter(
                                                'product',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="e.g. 42"
                                    />
                                </label>
                                <label className="text-sm">
                                    <span className="text-xs text-muted-foreground">
                                        From
                                    </span>
                                    <Input
                                        type="date"
                                        className="mt-1"
                                        value={filters.from ?? ''}
                                        onChange={(e) =>
                                            applyInventoryFilter(
                                                'from',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </label>
                                <label className="text-sm">
                                    <span className="text-xs text-muted-foreground">
                                        To
                                    </span>
                                    <Input
                                        type="date"
                                        className="mt-1"
                                        value={filters.to ?? ''}
                                        onChange={(e) =>
                                            applyInventoryFilter(
                                                'to',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </label>
                            </div>

                            <div className="overflow-x-auto rounded-lg border">
                                <table className="w-full min-w-[780px] text-sm">
                                    <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                                        <tr>
                                            <th className="px-4 py-2.5 font-medium">
                                                Date
                                            </th>
                                            <th className="px-4 py-2.5 font-medium">
                                                Product
                                            </th>
                                            <th className="px-4 py-2.5 font-medium">
                                                Type
                                            </th>
                                            <th className="px-4 py-2.5 text-right font-medium">
                                                Delta
                                            </th>
                                            <th className="px-4 py-2.5 text-right font-medium">
                                                Before → After
                                            </th>
                                            <th className="px-4 py-2.5 font-medium">
                                                Reason / Ref
                                            </th>
                                            <th className="px-4 py-2.5 font-medium">
                                                User
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {inventory.movements.data.map(
                                            (movement) => (
                                                <tr key={movement.id}>
                                                    <td className="px-4 py-2.5 text-xs whitespace-nowrap text-muted-foreground">
                                                        {movement.created_at
                                                            ? new Date(
                                                                  movement.created_at,
                                                              ).toLocaleString()
                                                            : '—'}
                                                    </td>
                                                    <td className="px-4 py-2.5 font-medium">
                                                        {movement.product_ulid &&
                                                        !movement.product_deleted ? (
                                                            <Link
                                                                href={`/admin/products/${movement.product_ulid}`}
                                                                className="hover:underline"
                                                            >
                                                                {
                                                                    movement.product_name
                                                                }
                                                            </Link>
                                                        ) : (
                                                            <span>
                                                                {
                                                                    movement.product_name
                                                                }
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-4 py-2.5 capitalize">
                                                        {movement.type.replaceAll(
                                                            '_',
                                                            ' ',
                                                        )}
                                                    </td>
                                                    <td
                                                        className={`px-4 py-2.5 text-right font-semibold tabular-nums ${
                                                            movement.quantity_delta >
                                                            0
                                                                ? 'text-emerald-600 dark:text-emerald-400'
                                                                : 'text-rose-600 dark:text-rose-400'
                                                        }`}
                                                    >
                                                        {movement.quantity_delta >
                                                        0
                                                            ? `+${movement.quantity_delta}`
                                                            : movement.quantity_delta}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-right text-muted-foreground tabular-nums">
                                                        {
                                                            movement.quantity_before
                                                        }{' '}
                                                        →{' '}
                                                        {
                                                            movement.quantity_after
                                                        }
                                                    </td>
                                                    <td className="px-4 py-2.5 text-xs text-muted-foreground">
                                                        {movement.reason ?? '—'}
                                                        {movement.reference_type &&
                                                            ` (${movement.reference_type} #${movement.reference_id})`}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-xs text-muted-foreground">
                                                        {movement.user_name}
                                                    </td>
                                                </tr>
                                            ),
                                        )}
                                        {inventory.movements.data.length ===
                                            0 && (
                                            <tr>
                                                <td
                                                    colSpan={7}
                                                    className="px-4 py-8 text-center text-muted-foreground"
                                                >
                                                    No inventory movements
                                                    found.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>

                            <Pagination paginator={inventory.movements} />
                        </section>
                    </div>
                )}
            </main>
        </>
    );
}
