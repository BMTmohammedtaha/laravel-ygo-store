import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';

type Props = {
    coupon: {
        id: number;
        code: string;
        description: string | null;
        type: string;
        value_formatted: string;
        min_order_formatted: string | null;
        max_discount_formatted: string | null;
        usage_limit: number | null;
        per_user_limit: number | null;
        scope: string;
        products: { id: number; ulid: string; name: string; sku: string }[];
        categories: { id: number; name: string }[];
        starts_at: string | null;
        expires_at: string | null;
        is_active: boolean;
        computed_status: string;
        has_usages: boolean;
    };
    usage: {
        valid_count: number;
        remaining: number | null;
        total_discount_formatted: string;
        per_user: {
            user_id: number | null;
            user_name: string;
            user_email: string | null;
            count: number;
        }[];
        items: {
            id: number;
            order_ulid: string | null;
            order_number: string | null;
            user_name: string;
            user_email: string | null;
            discount_formatted: string;
            used_at: string | null;
        }[];
    };
    errors?: Record<string, string>;
};

export default function AdminCouponShow({ coupon, usage, errors = {} }: Props) {
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [processing, setProcessing] = useState(false);

    const handleDelete = () => {
        setProcessing(true);
        router.delete(`/admin/coupons/${coupon.id}`, {
            onFinish: () => {
                setProcessing(false);
                setConfirmOpen(false);
            },
        });
    };

    return (
        <>
            <Head title={coupon.code} />
            <main className="mx-auto w-full max-w-6xl space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <Link
                            href="/admin/coupons"
                            className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                        >
                            <ArrowLeft className="size-4" />
                            Back to coupons
                        </Link>
                        <div className="mt-2 flex flex-wrap items-center gap-3">
                            <h1 className="font-mono text-2xl font-semibold">
                                {coupon.code}
                            </h1>
                            <StatusBadge status={coupon.computed_status} />
                        </div>
                        {coupon.description && (
                            <p className="mt-1 text-sm text-muted-foreground">
                                {coupon.description}
                            </p>
                        )}
                    </div>

                    <div className="flex gap-2">
                        <Button variant="outline" asChild>
                            <Link href={`/admin/coupons/${coupon.id}/edit`}>
                                Edit
                            </Link>
                        </Button>
                        <Button
                            variant="destructive"
                            onClick={() => setConfirmOpen(true)}
                        >
                            Delete
                        </Button>
                    </div>
                </div>

                <InputError message={errors.coupon} />

                <section className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <article className="rounded-lg border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Discount
                        </p>
                        <p className="mt-1 text-2xl font-semibold tabular-nums">
                            {coupon.value_formatted}
                        </p>
                    </article>
                    <article className="rounded-lg border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Valid uses (excl. cancelled)
                        </p>
                        <p className="mt-1 text-2xl font-semibold tabular-nums">
                            {usage.valid_count}
                            {coupon.usage_limit !== null
                                ? ` / ${coupon.usage_limit}`
                                : ''}
                        </p>
                    </article>
                    <article className="rounded-lg border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Remaining uses
                        </p>
                        <p className="mt-1 text-2xl font-semibold tabular-nums">
                            {usage.remaining === null
                                ? 'Unlimited'
                                : usage.remaining}
                        </p>
                    </article>
                    <article className="rounded-lg border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Total discounted
                        </p>
                        <p className="mt-1 text-2xl font-semibold tabular-nums">
                            {usage.total_discount_formatted}
                        </p>
                    </article>
                </section>

                <div className="grid gap-6 lg:grid-cols-3">
                    <section className="space-y-3 rounded-lg border p-4">
                        <h2 className="font-semibold">Rules</h2>
                        <dl className="space-y-2 text-sm">
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Type
                                </dt>
                                <dd className="capitalize">{coupon.type}</dd>
                            </div>
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Scope
                                </dt>
                                <dd className="capitalize">{coupon.scope}</dd>
                            </div>
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Min order
                                </dt>
                                <dd>{coupon.min_order_formatted ?? 'None'}</dd>
                            </div>
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Max discount
                                </dt>
                                <dd>
                                    {coupon.max_discount_formatted ?? 'None'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Per-user limit
                                </dt>
                                <dd>{coupon.per_user_limit ?? 'Unlimited'}</dd>
                            </div>
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Starts
                                </dt>
                                <dd>{coupon.starts_at ?? 'Immediately'}</dd>
                            </div>
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Expires
                                </dt>
                                <dd>{coupon.expires_at ?? 'Never'}</dd>
                            </div>
                        </dl>

                        {coupon.scope === 'products' &&
                            coupon.products.length > 0 && (
                                <div className="border-t pt-3">
                                    <h3 className="text-xs font-medium text-muted-foreground">
                                        Products
                                    </h3>
                                    <ul className="mt-1 space-y-1 text-sm">
                                        {coupon.products.map((product) => (
                                            <li key={product.id}>
                                                <Link
                                                    href={`/admin/products/${product.ulid}`}
                                                    className="underline"
                                                >
                                                    {product.name}
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}

                        {coupon.scope === 'categories' &&
                            coupon.categories.length > 0 && (
                                <div className="border-t pt-3">
                                    <h3 className="text-xs font-medium text-muted-foreground">
                                        Categories (exact)
                                    </h3>
                                    <ul className="mt-1 space-y-1 text-sm">
                                        {coupon.categories.map((category) => (
                                            <li key={category.id}>
                                                {category.name}
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}
                    </section>

                    <section className="space-y-6 lg:col-span-2">
                        <div className="overflow-hidden rounded-lg border">
                            <div className="border-b p-4">
                                <h2 className="font-semibold">Usage history</h2>
                            </div>
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[480px] text-sm">
                                    <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                                        <tr>
                                            <th className="px-4 py-2.5 font-medium">
                                                Order
                                            </th>
                                            <th className="px-4 py-2.5 font-medium">
                                                Customer
                                            </th>
                                            <th className="px-4 py-2.5 text-right font-medium">
                                                Discount
                                            </th>
                                            <th className="px-4 py-2.5 font-medium">
                                                Used at
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {usage.items.map((item) => (
                                            <tr key={item.id}>
                                                <td className="px-4 py-2.5 font-medium">
                                                    {item.order_ulid ? (
                                                        <Link
                                                            href={`/admin/orders/${item.order_ulid}`}
                                                            className="hover:underline"
                                                        >
                                                            {item.order_number}
                                                        </Link>
                                                    ) : (
                                                        '—'
                                                    )}
                                                </td>
                                                <td className="px-4 py-2.5">
                                                    <p>{item.user_name}</p>
                                                    {item.user_email && (
                                                        <p className="text-xs text-muted-foreground">
                                                            {item.user_email}
                                                        </p>
                                                    )}
                                                </td>
                                                <td className="px-4 py-2.5 text-right tabular-nums">
                                                    {item.discount_formatted}
                                                </td>
                                                <td className="px-4 py-2.5 text-muted-foreground">
                                                    {item.used_at
                                                        ? new Date(
                                                              item.used_at,
                                                          ).toLocaleString()
                                                        : '—'}
                                                </td>
                                            </tr>
                                        ))}
                                        {usage.items.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={4}
                                                    className="px-4 py-8 text-center text-muted-foreground"
                                                >
                                                    No non-cancelled usages yet.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {usage.per_user.length > 0 && (
                            <div className="overflow-hidden rounded-lg border">
                                <div className="border-b p-4">
                                    <h2 className="font-semibold">
                                        Uses per customer
                                    </h2>
                                </div>
                                <ul className="divide-y text-sm">
                                    {usage.per_user.map((row, idx) => (
                                        <li
                                            key={`${row.user_id ?? 'guest'}-${idx}`}
                                            className="flex items-center justify-between px-4 py-2.5"
                                        >
                                            <div>
                                                <p className="font-medium">
                                                    {row.user_name}
                                                </p>
                                                {row.user_email && (
                                                    <p className="text-xs text-muted-foreground">
                                                        {row.user_email}
                                                    </p>
                                                )}
                                            </div>
                                            <span className="font-semibold tabular-nums">
                                                {row.count}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </section>
                </div>
            </main>

            <ConfirmDialog
                open={confirmOpen}
                onOpenChange={setConfirmOpen}
                title="Delete coupon?"
                description={
                    coupon.has_usages
                        ? 'This coupon already has usage records. Deleting it will be blocked; deactivate it instead.'
                        : `Permanently delete coupon ${coupon.code}?`
                }
                confirmLabel="Delete"
                destructive
                processing={processing}
                onConfirm={handleDelete}
            />
        </>
    );
}
