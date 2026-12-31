import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';

type Props = {
    customer: {
        id: number;
        name: string;
        email: string;
        phone: string | null;
        is_active: boolean;
        email_verified_at: string | null;
        last_login_at: string | null;
        created_at: string | null;
        roles: { id: number; name: string; label: string }[];
        orders_count: number;
        orders_value_cents: number;
        orders_value_formatted: string;
        last_order_at: string | null;
        addresses: {
            id: number;
            label: string | null;
            first_name: string;
            last_name: string;
            company: string | null;
            phone: string | null;
            line_1: string;
            line_2: string | null;
            city: string;
            state: string | null;
            postal_code: string | null;
            country: string;
            is_default_shipping: boolean;
            is_default_billing: boolean;
        }[];
        recent_orders: {
            ulid: string;
            order_number: string;
            status: string;
            payment_status: string;
            grand_total_formatted: string;
            placed_at: string | null;
        }[];
    };
    can: { manage: boolean };
};

export default function AdminCustomerShow({ customer, can }: Props) {
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [processing, setProcessing] = useState(false);

    const toggleStatus = () => {
        setProcessing(true);
        router.patch(
            `/admin/customers/${customer.id}/status`,
            { is_active: !customer.is_active },
            {
                preserveScroll: true,
                onFinish: () => {
                    setProcessing(false);
                    setConfirmOpen(false);
                },
            },
        );
    };

    return (
        <>
            <Head title={customer.name} />
            <main className="mx-auto w-full max-w-6xl space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <Link
                            href="/admin/customers"
                            className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                        >
                            <ArrowLeft className="size-4" />
                            Back to customers
                        </Link>
                        <div className="mt-2 flex flex-wrap items-center gap-3">
                            <h1 className="text-2xl font-semibold">
                                {customer.name}
                            </h1>
                            <StatusBadge
                                status={
                                    customer.is_active ? 'active' : 'inactive'
                                }
                            />
                        </div>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {customer.email}
                            {customer.phone ? ` · ${customer.phone}` : ''}
                        </p>
                    </div>

                    {can.manage && (
                        <Button
                            variant={
                                customer.is_active ? 'destructive' : 'default'
                            }
                            onClick={() => setConfirmOpen(true)}
                        >
                            {customer.is_active
                                ? 'Deactivate account'
                                : 'Reactivate account'}
                        </Button>
                    )}
                </div>

                <section className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <article className="rounded-lg border bg-card p-4">
                        <p className="text-xs text-muted-foreground">Orders</p>
                        <p className="mt-1 text-2xl font-semibold tabular-nums">
                            {customer.orders_count}
                        </p>
                    </article>
                    <article className="rounded-lg border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Order value (excl. cancelled/refunded)
                        </p>
                        <p className="mt-1 text-2xl font-semibold tabular-nums">
                            {customer.orders_value_formatted}
                        </p>
                    </article>
                    <article className="rounded-lg border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Last order
                        </p>
                        <p className="mt-1 text-sm font-medium">
                            {customer.last_order_at
                                ? new Date(
                                      customer.last_order_at,
                                  ).toLocaleDateString()
                                : 'None'}
                        </p>
                    </article>
                    <article className="rounded-lg border bg-card p-4">
                        <p className="text-xs text-muted-foreground">
                            Last login
                        </p>
                        <p className="mt-1 text-sm font-medium">
                            {customer.last_login_at
                                ? new Date(
                                      customer.last_login_at,
                                  ).toLocaleString()
                                : 'Never'}
                        </p>
                    </article>
                </section>

                <div className="grid gap-6 lg:grid-cols-3">
                    <section className="space-y-4 rounded-lg border p-4">
                        <h2 className="font-semibold">Account details</h2>
                        <dl className="space-y-2 text-sm">
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Registered
                                </dt>
                                <dd>
                                    {customer.created_at
                                        ? new Date(
                                              customer.created_at,
                                          ).toLocaleString()
                                        : '—'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Email verification
                                </dt>
                                <dd>
                                    {customer.email_verified_at
                                        ? `Verified ${new Date(customer.email_verified_at).toLocaleDateString()}`
                                        : 'Unverified'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Roles
                                </dt>
                                <dd className="mt-1 flex flex-wrap gap-1">
                                    {customer.roles.length > 0 ? (
                                        customer.roles.map((role) => (
                                            <span
                                                key={role.id}
                                                className="rounded bg-muted px-2 py-0.5 text-xs"
                                            >
                                                {role.label}
                                            </span>
                                        ))
                                    ) : (
                                        <span className="text-muted-foreground">
                                            Customer
                                        </span>
                                    )}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section className="overflow-hidden rounded-lg border lg:col-span-2">
                        <div className="border-b p-4">
                            <h2 className="font-semibold">Recent orders</h2>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[520px] text-sm">
                                <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                                    <tr>
                                        <th className="px-4 py-2.5 font-medium">
                                            Order
                                        </th>
                                        <th className="px-4 py-2.5 font-medium">
                                            Status
                                        </th>
                                        <th className="px-4 py-2.5 font-medium">
                                            Payment
                                        </th>
                                        <th className="px-4 py-2.5 text-right font-medium">
                                            Total
                                        </th>
                                        <th className="px-4 py-2.5 font-medium">
                                            Date
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {customer.recent_orders.map((order) => (
                                        <tr
                                            key={order.ulid}
                                            className="hover:bg-muted/40"
                                        >
                                            <td className="px-4 py-2.5 font-medium">
                                                <Link
                                                    href={`/admin/orders/${order.ulid}`}
                                                    className="hover:underline"
                                                >
                                                    {order.order_number}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-2.5">
                                                <StatusBadge
                                                    status={order.status}
                                                />
                                            </td>
                                            <td className="px-4 py-2.5">
                                                <StatusBadge
                                                    status={
                                                        order.payment_status
                                                    }
                                                />
                                            </td>
                                            <td className="px-4 py-2.5 text-right tabular-nums">
                                                {order.grand_total_formatted}
                                            </td>
                                            <td className="px-4 py-2.5 text-muted-foreground">
                                                {order.placed_at
                                                    ? new Date(
                                                          order.placed_at,
                                                      ).toLocaleDateString()
                                                    : '—'}
                                            </td>
                                        </tr>
                                    ))}
                                    {customer.recent_orders.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={5}
                                                className="px-4 py-8 text-center text-muted-foreground"
                                            >
                                                No orders placed yet.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <section className="space-y-3 rounded-lg border p-4">
                    <h2 className="font-semibold">Saved addresses</h2>
                    {customer.addresses.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No saved addresses.
                        </p>
                    ) : (
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {customer.addresses.map((address) => (
                                <div
                                    key={address.id}
                                    className="rounded-md border p-3 text-sm"
                                >
                                    <p className="font-medium">
                                        {address.label ||
                                            `${address.first_name} ${address.last_name}`}
                                    </p>
                                    <p className="text-muted-foreground">
                                        {address.first_name} {address.last_name}
                                    </p>
                                    {address.company && (
                                        <p className="text-muted-foreground">
                                            {address.company}
                                        </p>
                                    )}
                                    <p>{address.line_1}</p>
                                    {address.line_2 && <p>{address.line_2}</p>}
                                    <p>
                                        {[
                                            address.city,
                                            address.state,
                                            address.postal_code,
                                        ]
                                            .filter(Boolean)
                                            .join(', ')}
                                    </p>
                                    <p>{address.country}</p>
                                    {(address.is_default_shipping ||
                                        address.is_default_billing) && (
                                        <div className="mt-2 flex gap-1">
                                            {address.is_default_shipping && (
                                                <span className="rounded bg-muted px-1.5 py-0.5 text-xs">
                                                    Default shipping
                                                </span>
                                            )}
                                            {address.is_default_billing && (
                                                <span className="rounded bg-muted px-1.5 py-0.5 text-xs">
                                                    Default billing
                                                </span>
                                            )}
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            </main>

            <ConfirmDialog
                open={confirmOpen}
                onOpenChange={setConfirmOpen}
                title={
                    customer.is_active
                        ? 'Deactivate customer account?'
                        : 'Reactivate customer account?'
                }
                description={
                    customer.is_active
                        ? 'This customer will be signed out of active sessions and blocked from logging in. They will receive an email notification.'
                        : 'This customer will regain access to sign in and place orders. They will receive an email notification.'
                }
                confirmLabel={customer.is_active ? 'Deactivate' : 'Reactivate'}
                destructive={customer.is_active}
                processing={processing}
                onConfirm={toggleStatus}
            />
        </>
    );
}
