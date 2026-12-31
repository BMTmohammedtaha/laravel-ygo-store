import { Link } from '@inertiajs/react';
import { Package } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { EmptyState } from '@/components/store/empty-state';
import { OrderStatusBadge } from '@/components/status-badge';
import { SeoHead } from '@/components/seo-head';

interface RecentOrder {
    id: number;
    ulid: string;
    order_number: string;
    status: string;
    payment_status: string;
    items_count: number;
    grand_total_cents: number;
    grand_total_formatted: string;
    placed_at: string | null;
    placed_at_formatted: string | null;
}

interface AddressView {
    id: number;
    label?: string | null;
    first_name: string;
    last_name: string;
    company?: string | null;
    phone?: string | null;
    line_1: string;
    line_2?: string | null;
    city: string;
    state?: string | null;
    postal_code: string;
    country: string;
    is_default_shipping: boolean;
    is_default_billing: boolean;
    formatted_lines?: string[];
}

interface DashboardProps {
    user: {
        name: string;
        email: string;
        phone?: string | null;
        email_verified_at?: string | null;
    };
    recentOrders: RecentOrder[];
    defaultShippingAddress: AddressView | null;
    defaultBillingAddress: AddressView | null;
    wishlistCount: number;
    meta: { title: string; description: string; noindex: boolean };
}

export default function Dashboard({
    user,
    recentOrders,
    defaultShippingAddress,
    defaultBillingAddress,
    wishlistCount,
    meta,
}: DashboardProps) {
    return (
        <>
            <SeoHead title={meta.title} noindex={meta.noindex} />
            <div className="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                <header className="mb-8 space-y-1">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {meta.title}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {meta.description}
                    </p>
                </header>

                <section className="mb-8 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div className="rounded-lg border p-5">
                        <p className="text-xs tracking-wider text-muted-foreground uppercase">
                            Profile
                        </p>
                        <div className="mt-1 flex items-center gap-2">
                            <span className="font-medium">{user.name}</span>
                            {user.email_verified_at ? (
                                <Badge
                                    variant="outline"
                                    className="text-success"
                                >
                                    Verified
                                </Badge>
                            ) : null}
                        </div>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {user.email}
                        </p>
                        {user.phone && (
                            <p className="mt-1 text-sm text-muted-foreground">
                                {user.phone}
                            </p>
                        )}
                    </div>

                    <div className="rounded-lg border p-5">
                        <p className="text-xs tracking-wider text-muted-foreground uppercase">
                            Wishlist
                        </p>
                        <div className="mt-1 text-2xl font-semibold">
                            {wishlistCount}
                        </div>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {wishlistCount} saved{' '}
                            {wishlistCount === 1 ? 'product' : 'products'}
                        </p>
                        <Button asChild variant="outline" size="sm">
                            <Link href="/account/wishlist">View wishlist</Link>
                        </Button>
                    </div>
                </section>

                <section className="mb-8 rounded-lg border p-5">
                    <div className="flex flex-col items-start justify-between gap-4 lg:flex-row">
                        <h2 className="text-lg font-semibold">Recent orders</h2>
                        <Button asChild variant="outline" size="sm">
                            <Link href="/account/orders">View all orders</Link>
                        </Button>
                    </div>

                    {recentOrders.length === 0 ? (
                        <EmptyState
                            icon={Package}
                            title="No recent orders"
                            description="Your recent orders will appear here after you place an order."
                            action={
                                <Button asChild>
                                    <Link href="/products">
                                        Browse products
                                    </Link>
                                </Button>
                            }
                        />
                    ) : (
                        <table className="mt-4 w-full text-left text-sm">
                            <thead className="text-xs text-muted-foreground uppercase">
                                <tr>
                                    <th className="pb-3">Order</th>
                                    <th className="pb-3 text-right">Date</th>
                                    <th className="pb-3 text-right">Items</th>
                                    <th className="pb-3 text-right">Total</th>
                                    <th className="pb-3">Status</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {recentOrders.map((order) => (
                                    <tr key={order.id} className="group">
                                        <td className="py-4">
                                            <Link
                                                href={`/account/orders/${order.ulid}`}
                                                className="font-medium hover:underline"
                                            >
                                                {order.order_number}
                                            </Link>
                                        </td>
                                        <td className="py-4 text-right">
                                            {order.placed_at_formatted ?? '—'}
                                        </td>
                                        <td className="py-4 text-right">
                                            {order.items_count}
                                        </td>
                                        <td className="py-4 text-right">
                                            {order.grand_total_formatted}
                                        </td>
                                        <td className="py-4 text-right">
                                            <OrderStatusBadge
                                                status={order.status}
                                            />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </section>

                <section className="rounded-lg border p-5">
                    <h2 className="mb-4 text-lg font-semibold">
                        Default addresses
                    </h2>
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-2">
                        <div className="flex flex-col rounded-lg border p-4">
                            <p className="text-xs tracking-wider text-muted-foreground uppercase">
                                Default shipping
                            </p>
                            {defaultShippingAddress ? (
                                <div className="mt-1 flex-1 flex-col">
                                    <p className="font-medium">
                                        {defaultShippingAddress.first_name}{' '}
                                        {defaultShippingAddress.last_name}
                                    </p>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {defaultShippingAddress.formatted_lines
                                            ?.slice(1)
                                            .join(' ') ??
                                            defaultShippingAddress.line_1}
                                    </p>
                                    <p className="mt-auto text-sm font-medium text-success">
                                        Default shipping
                                    </p>
                                </div>
                            ) : (
                                <div className="mt-1 flex-1 flex-col">
                                    <p className="text-sm text-muted-foreground">
                                        No default shipping address
                                    </p>
                                    <Button asChild variant="outline" size="sm">
                                        <Link href="/account/addresses">
                                            Add address
                                        </Link>
                                    </Button>
                                </div>
                            )}
                        </div>
                        <div className="flex flex-col rounded-lg border p-4">
                            <p className="text-xs tracking-wider text-muted-foreground uppercase">
                                Default billing
                            </p>
                            {defaultBillingAddress ? (
                                <div className="mt-1 flex-1 flex-col">
                                    <p className="font-medium">
                                        {defaultBillingAddress.first_name}{' '}
                                        {defaultBillingAddress.last_name}
                                    </p>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {defaultBillingAddress.formatted_lines
                                            ?.slice(1)
                                            .join(' ') ??
                                            defaultBillingAddress.line_1}
                                    </p>
                                    <p className="mt-auto text-sm font-medium text-success">
                                        Default billing
                                    </p>
                                </div>
                            ) : (
                                <div className="mt-1 flex-1 flex-col">
                                    <p className="text-sm text-muted-foreground">
                                        No default billing address
                                    </p>
                                    <Button asChild variant="outline" size="sm">
                                        <Link href="/account/addresses">
                                            Add address
                                        </Link>
                                    </Button>
                                </div>
                            )}
                        </div>
                    </div>
                </section>
            </div>
        </>
    );
}
