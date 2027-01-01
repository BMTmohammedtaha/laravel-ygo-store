import { Head, Link, useForm } from '@inertiajs/react';
import { Download, Package, Printer, RefreshCw, Truck } from 'lucide-react';
import { useState } from 'react';
import { formatAmount } from '@/lib/format';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type OrderAddress = {
    id: number;
    type: string;
    first_name: string;
    last_name: string;
    company: string | null;
    phone: string | null;
    line_1: string;
    line_2: string | null;
    city: string;
    state: string | null;
    postal_code: string;
    country: string;
};

type OrderItem = {
    id: number;
    product_id: number | null;
    card_id: number | null;
    name: string;
    product_slug: string | null;
    sku: string;
    product_type: string;
    image_path: string | null;
    quantity: number;
    unit_price_cents: number;
    line_total_cents: number;
    unit_price_formatted: string;
    line_total_formatted: string;
    product_snapshot: Record<string, unknown> | null;
    owner_name: string;
    owner_email: string;
    product_status: string | null;
    card_status: string | null;
};

type Payment = {
    id: number;
    ulid: string;
    method: string;
    gateway: string | null;
    status: string;
    amount_cents: number;
    refunded_amount_cents: number;
    currency: string;
    amount_formatted: string;
    refunded_amount_formatted: string;
    paid_at: string | null;
    refunded_at: string | null;
    notes: string | null;
};

type Shipment = {
    id: number;
    carrier: string | null;
    service: string | null;
    tracking_number: string | null;
    tracking_url: string | null;
    status: string;
    shipped_at: string | null;
    delivered_at: string | null;
    notes: string | null;
};

type Order = {
    id: number;
    ulid: string;
    order_number: string;
    customer_email: string;
    customer_phone: string | null;
    customer_name: string | null;
    status: string;
    payment_status: string;
    currency: string;
    subtotal_cents: number;
    discount_total_cents: number;
    shipping_total_cents: number;
    tax_total_cents: number;
    grand_total_cents: number;
    subtotal_formatted: string;
    discount_total_formatted: string;
    shipping_total_formatted: string;
    tax_total_formatted: string;
    grand_total_formatted: string;
    coupon_id: number | null;
    coupon_code: string | null;
    shipping_method_id: number | null;
    shipping_method_name: string | null;
    shipping_method_code: string | null;
    customer_note: string | null;
    admin_note: string | null;
    placed_at: string | null;
    available_transitions: string[];
    items: OrderItem[];
    addresses: OrderAddress[];
    payments: Payment[];
    shipments: Shipment[];
};

type Props = {
    order: Order;
    can: { manage: boolean; refund: boolean };
};

const statusLabel = (value: string) =>
    value.replaceAll('_', ' ').replace(/^\w/, (char) => char.toUpperCase());

const shipmentStatuses = ['pending', 'shipped', 'delivered', 'returned'];

function ShipmentEditForm({
    order,
    shipment,
    canManage,
}: {
    order: Order;
    shipment: Shipment;
    canManage: boolean;
}) {
    const form = useForm({
        carrier: shipment.carrier ?? '',
        service: shipment.service ?? '',
        tracking_number: shipment.tracking_number ?? '',
        tracking_url: shipment.tracking_url ?? '',
        notes: shipment.notes ?? '',
        status: shipment.status,
    });
    const syncForm = useForm({});
    const syncErrors = syncForm.errors as Record<string, string | undefined>;

    return (
        <form
            className="space-y-3 rounded-lg border border-border p-3"
            onSubmit={(event) => {
                event.preventDefault();
                form.patch(
                    `/admin/orders/${order.ulid}/shipments/${shipment.id}`,
                    { preserveScroll: true },
                );
            }}
        >
            <div className="grid gap-2 sm:grid-cols-2">
                <Input
                    placeholder="Carrier"
                    value={form.data.carrier}
                    onChange={(event) =>
                        form.setData('carrier', event.target.value)
                    }
                />
                <Input
                    placeholder="Service"
                    value={form.data.service}
                    onChange={(event) =>
                        form.setData('service', event.target.value)
                    }
                />
                <Input
                    placeholder="Tracking number"
                    value={form.data.tracking_number}
                    onChange={(event) =>
                        form.setData('tracking_number', event.target.value)
                    }
                />
                <Input
                    placeholder="Tracking URL"
                    value={form.data.tracking_url}
                    onChange={(event) =>
                        form.setData('tracking_url', event.target.value)
                    }
                />
                <select
                    className="rounded-md border bg-background px-3 py-2 text-sm"
                    value={form.data.status}
                    onChange={(event) =>
                        form.setData('status', event.target.value)
                    }
                >
                    {shipmentStatuses.map((status) => (
                        <option key={status} value={status}>
                            {statusLabel(status)}
                        </option>
                    ))}
                </select>
                <Input
                    placeholder="Notes"
                    value={form.data.notes}
                    onChange={(event) =>
                        form.setData('notes', event.target.value)
                    }
                />
            </div>
            <div className="flex items-center justify-between gap-2">
                <p className="text-xs text-muted-foreground">
                    {shipment.shipped_at
                        ? `Shipped ${new Date(shipment.shipped_at).toLocaleString()}`
                        : 'Not shipped yet'}
                </p>
                <div className="flex gap-2">
                    {canManage &&
                        shipment.carrier?.toLowerCase() === 'zr express' &&
                        shipment.tracking_number && (
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                disabled={
                                    syncForm.processing || form.processing
                                }
                                onClick={() =>
                                    syncForm.post(
                                        `/admin/orders/${order.ulid}/shipments/${shipment.id}/zr-express-sync`,
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <RefreshCw className="mr-1 size-3" />
                                Sync status
                            </Button>
                        )}
                    <Button type="submit" size="sm" disabled={form.processing}>
                        Update shipment
                    </Button>
                </div>
            </div>
            {form.errors.status && (
                <p className="text-xs text-destructive">{form.errors.status}</p>
            )}
            {syncErrors.shipment && (
                <p className="text-xs text-destructive">
                    {syncErrors.shipment}
                </p>
            )}
        </form>
    );
}

export default function AdminOrderShow({ order, can }: Props) {
    const [selectedTransition, setSelectedTransition] = useState(
        order.available_transitions[0] ?? '',
    );

    const transitionForm = useForm({ transition: selectedTransition });
    const approveForm = useForm({});
    const cancelForm = useForm({ reason: '' });
    const paymentForm = useForm({});
    const refundForm = useForm({
        amount: (
            (order.grand_total_cents -
                order.payments.reduce(
                    (sum, p) => sum + p.refunded_amount_cents,
                    0,
                )) /
            100
        ).toFixed(2),
        restock: false,
        reason: '',
    });
    const shipmentForm = useForm({
        carrier: '',
        service: '',
        tracking_number: '',
        tracking_url: '',
        notes: '',
        status: 'shipped',
    });
    const bookingForm = useForm({
        amount: (order.grand_total_cents / 100).toFixed(2),
    });
    const bookingErrors = bookingForm.errors as Record<
        string,
        string | undefined
    >;
    const hasZrExpressShipment = order.shipments.some(
        (shipment) => shipment.carrier?.toLowerCase() === 'zr express',
    );

    const shipmentErrors = shipmentForm.errors as Record<
        string,
        string | undefined
    >;
    const transitionErrors = transitionForm.errors as Record<
        string,
        string | undefined
    >;
    const cancelErrors = cancelForm.errors as Record<
        string,
        string | undefined
    >;
    const refundErrors = refundForm.errors as Record<
        string,
        string | undefined
    >;

    const shipping = order.addresses.find(
        (address) => address.type === 'shipping',
    );
    const billing = order.addresses.find(
        (address) => address.type === 'billing',
    );
    const paidTotal = order.payments.reduce(
        (sum, payment) => sum + payment.amount_cents,
        0,
    );
    const refundedTotal = order.payments.reduce(
        (sum, payment) => sum + payment.refunded_amount_cents,
        0,
    );

    return (
        <>
            <Head title={`Order ${order.order_number}`} />
            <main className="space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <Link
                            href="/admin/orders"
                            className="text-sm text-muted-foreground hover:underline"
                        >
                            ← Back to orders
                        </Link>
                        <div className="mt-2 flex flex-wrap items-center gap-2">
                            <h1 className="text-2xl font-semibold">
                                Order {order.order_number}
                            </h1>
                            <Badge variant="outline">
                                {statusLabel(order.status)}
                            </Badge>
                            <Badge variant="outline">
                                Payment: {statusLabel(order.payment_status)}
                            </Badge>
                        </div>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {order.customer_name
                                ? `${order.customer_name} · `
                                : ''}
                            {order.customer_email}
                            {order.customer_phone
                                ? ` · ${order.customer_phone}`
                                : ''}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            Placed{' '}
                            {order.placed_at
                                ? new Date(order.placed_at).toLocaleString()
                                : '—'}
                            {order.shipping_method_name
                                ? ` · ${order.shipping_method_name}`
                                : ''}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline" size="sm">
                            <a href={`/admin/orders/${order.ulid}/invoice`}>
                                <Download className="size-4" /> Invoice
                            </a>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <a
                                href={`/admin/orders/${order.ulid}/packing-slip`}
                            >
                                <Printer className="size-4" /> Packing slip
                            </a>
                        </Button>
                    </div>
                </div>

                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
                    <div className="space-y-6">
                        <section className="rounded-xl border border-border p-5">
                            <h2 className="font-semibold">Items</h2>
                            <div className="mt-3 overflow-x-auto rounded-lg border">
                                <table className="w-full text-left text-sm">
                                    <thead className="bg-muted/50">
                                        <tr>
                                            <th className="p-3">Image</th>
                                            <th className="p-3">Product</th>
                                            <th className="p-3">SKU</th>
                                            <th className="p-3">Type</th>
                                            <th className="p-3 text-right">
                                                Qty
                                            </th>
                                            <th className="p-3 text-right">
                                                Unit price
                                            </th>
                                            <th className="p-3 text-right">
                                                Line total
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-border">
                                        {order.items.map((item) => (
                                            <tr
                                                key={item.id}
                                                className="text-sm"
                                            >
                                                <td className="p-3">
                                                    {item.image_path ? (
                                                        <img
                                                            src={`/storage/${item.image_path}`}
                                                            alt={item.name}
                                                            className="h-12 w-12 shrink-0 rounded border object-cover"
                                                            loading="lazy"
                                                        />
                                                    ) : (
                                                        <div
                                                            role="img"
                                                            aria-label={`No image for ${item.name}`}
                                                            className="flex h-12 w-12 shrink-0 items-center justify-center rounded border bg-muted text-[10px] text-muted-foreground"
                                                        >
                                                            No image
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="p-3">
                                                    <p className="font-medium">
                                                        {item.name}
                                                    </p>
                                                    <p className="mt-1 text-xs text-muted-foreground">
                                                        Owner: {item.owner_name}{' '}
                                                        · {item.owner_email}
                                                    </p>
                                                    {(item.product_status ||
                                                        item.card_status) && (
                                                        <p className="text-xs text-muted-foreground">
                                                            Product:{' '}
                                                            {item.product_status ??
                                                                '—'}{' '}
                                                            · Card:{' '}
                                                            {item.card_status ??
                                                                '—'}
                                                        </p>
                                                    )}
                                                </td>
                                                <td className="p-3 text-muted-foreground">
                                                    {item.sku}
                                                </td>
                                                <td className="p-3 text-muted-foreground capitalize">
                                                    {statusLabel(
                                                        item.product_type,
                                                    )}
                                                </td>
                                                <td className="p-3 text-right font-medium">
                                                    {item.quantity}
                                                </td>
                                                <td className="p-3 text-right">
                                                    {item.unit_price_formatted}
                                                </td>
                                                <td className="p-3 text-right font-medium">
                                                    {item.line_total_formatted}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <div className="grid gap-4 sm:grid-cols-2">
                            {[shipping, billing]
                                .filter(Boolean)
                                .map((address) =>
                                    address ? (
                                        <section
                                            key={address.id}
                                            className="rounded-xl border border-border p-5 text-sm"
                                        >
                                            <h2 className="font-semibold">
                                                {statusLabel(address.type)}{' '}
                                                address
                                            </h2>
                                            <p className="mt-2">
                                                {address.first_name}{' '}
                                                {address.last_name}
                                            </p>
                                            {address.company && (
                                                <p>{address.company}</p>
                                            )}
                                            <p>{address.line_1}</p>
                                            {address.line_2 && (
                                                <p>{address.line_2}</p>
                                            )}
                                            <p>
                                                {address.city}
                                                {address.state
                                                    ? `, ${address.state}`
                                                    : ''}{' '}
                                                {address.postal_code}
                                            </p>
                                            <p>{address.country}</p>
                                            {address.phone && (
                                                <p className="mt-1 text-muted-foreground">
                                                    {address.phone}
                                                </p>
                                            )}
                                        </section>
                                    ) : null,
                                )}
                        </div>

                        <section className="rounded-xl border border-border p-5">
                            <h2 className="flex items-center gap-2 font-semibold">
                                <Package className="size-4" /> Payments
                            </h2>
                            {order.payments.length === 0 ? (
                                <p className="mt-2 text-sm text-muted-foreground">
                                    No payments recorded.
                                </p>
                            ) : (
                                <ul className="mt-3 space-y-2 text-sm">
                                    {order.payments.map((payment) => (
                                        <li
                                            key={payment.id}
                                            className="flex flex-wrap justify-between gap-2 rounded-lg border border-border p-3"
                                        >
                                            <div>
                                                <p className="font-medium">
                                                    {statusLabel(
                                                        payment.method,
                                                    )}{' '}
                                                    {payment.gateway
                                                        ? `· ${payment.gateway}`
                                                        : ''}
                                                </p>
                                                <p className="text-muted-foreground">
                                                    {statusLabel(
                                                        payment.status,
                                                    )}
                                                    {payment.paid_at
                                                        ? ` · paid ${new Date(payment.paid_at).toLocaleString()}`
                                                        : ''}
                                                    {payment.refunded_amount_cents >
                                                    0
                                                        ? ` · refunded ${payment.refunded_amount_formatted}`
                                                        : ''}
                                                </p>
                                                {payment.notes && (
                                                    <p className="text-xs text-muted-foreground">
                                                        {payment.notes}
                                                    </p>
                                                )}
                                            </div>
                                            <span className="font-medium">
                                                {payment.amount_formatted}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                            <p className="mt-3 text-xs text-muted-foreground">
                                Paid {formatAmount(paidTotal / 100)} DA ·
                                Refunded {formatAmount(refundedTotal / 100)} DA
                            </p>
                        </section>

                        <section className="rounded-xl border border-border p-5">
                            <h2 className="flex items-center gap-2 font-semibold">
                                <Truck className="size-4" /> Shipments
                            </h2>
                            {order.shipments.length === 0 ? (
                                <p className="mt-2 text-sm text-muted-foreground">
                                    No shipments yet.
                                </p>
                            ) : (
                                <div className="mt-3 space-y-3">
                                    {order.shipments.map((shipment) => (
                                        <ShipmentEditForm
                                            key={shipment.id}
                                            order={order}
                                            shipment={shipment}
                                            canManage={can.manage}
                                        />
                                    ))}
                                </div>
                            )}

                            {can.manage &&
                                order.shipping_method_code === 'zr-express' &&
                                !hasZrExpressShipment &&
                                ['processing', 'packed', 'shipped'].includes(
                                    order.status,
                                ) && (
                                    <form
                                        className="mt-4 space-y-3 rounded-lg border border-border p-3"
                                        onSubmit={(event) => {
                                            event.preventDefault();
                                            bookingForm.post(
                                                `/admin/orders/${order.ulid}/zr-express-booking`,
                                                { preserveScroll: true },
                                            );
                                        }}
                                    >
                                        <h3 className="text-sm font-medium">
                                            Book with ZR Express
                                        </h3>
                                        <label className="block space-y-1 text-sm">
                                            <span>
                                                Amount to collect (DZD,
                                                including delivery fee)
                                            </span>
                                            <Input
                                                type="number"
                                                min="0.01"
                                                max="150000"
                                                step="0.01"
                                                value={bookingForm.data.amount}
                                                onChange={(event) =>
                                                    bookingForm.setData(
                                                        'amount',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </label>
                                        {bookingForm.errors.amount && (
                                            <p className="text-xs text-destructive">
                                                {bookingForm.errors.amount}
                                            </p>
                                        )}
                                        {bookingErrors.shipment && (
                                            <p className="text-xs text-destructive">
                                                {bookingErrors.shipment}
                                            </p>
                                        )}
                                        {bookingErrors.order && (
                                            <p className="text-xs text-destructive">
                                                {bookingErrors.order}
                                            </p>
                                        )}
                                        <Button
                                            type="submit"
                                            size="sm"
                                            disabled={bookingForm.processing}
                                        >
                                            {bookingForm.processing
                                                ? 'Booking…'
                                                : 'Book shipment'}
                                        </Button>
                                    </form>
                                )}

                            {can.manage && (
                                <form
                                    className="mt-4 space-y-3 border-t border-border pt-4"
                                    onSubmit={(event) => {
                                        event.preventDefault();
                                        shipmentForm.post(
                                            `/admin/orders/${order.ulid}/shipments`,
                                            { preserveScroll: true },
                                        );
                                    }}
                                >
                                    <h3 className="text-sm font-medium">
                                        Add shipment
                                    </h3>
                                    <div className="grid gap-2 sm:grid-cols-2">
                                        <Input
                                            placeholder="Carrier"
                                            value={shipmentForm.data.carrier}
                                            onChange={(event) =>
                                                shipmentForm.setData(
                                                    'carrier',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <Input
                                            placeholder="Service"
                                            value={shipmentForm.data.service}
                                            onChange={(event) =>
                                                shipmentForm.setData(
                                                    'service',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <Input
                                            placeholder="Tracking number"
                                            value={
                                                shipmentForm.data
                                                    .tracking_number
                                            }
                                            onChange={(event) =>
                                                shipmentForm.setData(
                                                    'tracking_number',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <Input
                                            placeholder="Tracking URL"
                                            value={
                                                shipmentForm.data.tracking_url
                                            }
                                            onChange={(event) =>
                                                shipmentForm.setData(
                                                    'tracking_url',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <select
                                            className="rounded-md border bg-background px-3 py-2 text-sm"
                                            value={shipmentForm.data.status}
                                            onChange={(event) =>
                                                shipmentForm.setData(
                                                    'status',
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            {shipmentStatuses.map((status) => (
                                                <option
                                                    key={status}
                                                    value={status}
                                                >
                                                    {statusLabel(status)}
                                                </option>
                                            ))}
                                        </select>
                                        <Input
                                            placeholder="Notes"
                                            value={shipmentForm.data.notes}
                                            onChange={(event) =>
                                                shipmentForm.setData(
                                                    'notes',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    {shipmentForm.errors.status && (
                                        <p className="text-xs text-destructive">
                                            {shipmentForm.errors.status}
                                        </p>
                                    )}
                                    {shipmentErrors.order && (
                                        <p className="text-xs text-destructive">
                                            {shipmentErrors.order}
                                        </p>
                                    )}
                                    <Button
                                        type="submit"
                                        size="sm"
                                        disabled={shipmentForm.processing}
                                    >
                                        Add shipment
                                    </Button>
                                </form>
                            )}
                        </section>
                    </div>

                    <aside className="space-y-4">
                        <section className="rounded-xl border border-border p-5">
                            <h2 className="font-semibold">Summary</h2>
                            <dl className="mt-3 space-y-2 text-sm">
                                <div className="flex justify-between">
                                    <dt>Subtotal</dt>
                                    <dd>{order.subtotal_formatted}</dd>
                                </div>
                                {order.discount_total_cents > 0 && (
                                    <div className="flex justify-between">
                                        <dt>
                                            Discount
                                            {order.coupon_code
                                                ? ` (${order.coupon_code})`
                                                : ''}
                                        </dt>
                                        <dd>
                                            −{order.discount_total_formatted}
                                        </dd>
                                    </div>
                                )}
                                <div className="flex justify-between">
                                    <dt>Shipping</dt>
                                    <dd>{order.shipping_total_formatted}</dd>
                                </div>
                                {order.tax_total_cents > 0 && (
                                    <div className="flex justify-between">
                                        <dt>Tax</dt>
                                        <dd>{order.tax_total_formatted}</dd>
                                    </div>
                                )}
                                <div className="flex justify-between border-t border-border pt-3 font-semibold">
                                    <dt>Total</dt>
                                    <dd>{order.grand_total_formatted}</dd>
                                </div>
                            </dl>
                            {order.customer_note && (
                                <p className="mt-3 text-sm">
                                    <span className="text-muted-foreground">
                                        Customer note:
                                    </span>{' '}
                                    {order.customer_note}
                                </p>
                            )}
                            {order.admin_note && (
                                <p className="mt-2 text-sm">
                                    <span className="text-muted-foreground">
                                        Admin note:
                                    </span>{' '}
                                    {order.admin_note}
                                </p>
                            )}
                        </section>

                        {can.manage && (
                            <>
                                {order.status === 'pending' && (
                                    <section className="rounded-xl border border-border p-5">
                                        <h2 className="font-semibold">
                                            Approval
                                        </h2>
                                        <Button
                                            type="button"
                                            className="mt-3 w-full"
                                            disabled={approveForm.processing}
                                            onClick={() =>
                                                approveForm.post(
                                                    `/admin/orders/${order.ulid}/approve`,
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            Approve order
                                        </Button>
                                    </section>
                                )}

                                {order.available_transitions.length > 0 && (
                                    <section className="rounded-xl border border-border p-5">
                                        <h2 className="font-semibold">
                                            Status transition
                                        </h2>
                                        <form
                                            className="mt-3 space-y-2"
                                            onSubmit={(event) => {
                                                event.preventDefault();
                                                transitionForm.transform(
                                                    () => ({
                                                        transition:
                                                            selectedTransition,
                                                    }),
                                                );
                                                transitionForm.patch(
                                                    `/admin/orders/${order.ulid}/status`,
                                                    { preserveScroll: true },
                                                );
                                            }}
                                        >
                                            <select
                                                className="w-full rounded-md border bg-background px-3 py-2 text-sm"
                                                value={selectedTransition}
                                                onChange={(event) =>
                                                    setSelectedTransition(
                                                        event.target.value,
                                                    )
                                                }
                                            >
                                                {order.available_transitions.map(
                                                    (status) => (
                                                        <option
                                                            key={status}
                                                            value={status}
                                                        >
                                                            {statusLabel(
                                                                status,
                                                            )}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                            <Button
                                                type="submit"
                                                variant="outline"
                                                className="w-full"
                                                disabled={
                                                    transitionForm.processing
                                                }
                                            >
                                                Update status
                                            </Button>
                                            {transitionErrors.status && (
                                                <p className="text-xs text-destructive">
                                                    {transitionErrors.status}
                                                </p>
                                            )}
                                            {transitionErrors.transition && (
                                                <p className="text-xs text-destructive">
                                                    {
                                                        transitionForm.errors
                                                            .transition
                                                    }
                                                </p>
                                            )}
                                        </form>
                                    </section>
                                )}

                                {order.status !== 'cancelled' &&
                                    order.status !== 'refunded' && (
                                        <section className="rounded-xl border border-border p-5">
                                            <h2 className="font-semibold">
                                                Cancel order
                                            </h2>
                                            <form
                                                className="mt-3 space-y-2"
                                                onSubmit={(event) => {
                                                    event.preventDefault();
                                                    cancelForm.post(
                                                        `/admin/orders/${order.ulid}/cancel`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    );
                                                }}
                                            >
                                                <Input
                                                    placeholder="Cancellation reason"
                                                    value={
                                                        cancelForm.data.reason
                                                    }
                                                    onChange={(event) =>
                                                        cancelForm.setData(
                                                            'reason',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <Button
                                                    type="submit"
                                                    variant="destructive"
                                                    className="w-full"
                                                    disabled={
                                                        cancelForm.processing
                                                    }
                                                >
                                                    Cancel order
                                                </Button>
                                                {cancelErrors.order && (
                                                    <p className="text-xs text-destructive">
                                                        {cancelErrors.order}
                                                    </p>
                                                )}
                                            </form>
                                        </section>
                                    )}
                            </>
                        )}

                        {can.manage &&
                            ['pending', 'authorized', 'failed'].includes(
                                order.payment_status,
                            ) && (
                                <section className="rounded-xl border border-border p-5">
                                    <h2 className="font-semibold">
                                        Record payment
                                    </h2>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="mt-3 w-full"
                                        disabled={paymentForm.processing}
                                        onClick={() =>
                                            paymentForm.patch(
                                                `/admin/orders/${order.ulid}/payment`,
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        Mark as paid
                                    </Button>
                                </section>
                            )}

                        {can.refund &&
                            paidTotal - refundedTotal > 0 &&
                            !['cancelled', 'refunded'].includes(
                                order.status,
                            ) && (
                                <section className="rounded-xl border border-border p-5">
                                    <h2 className="font-semibold">Refund</h2>
                                    <form
                                        className="mt-3 space-y-2"
                                        onSubmit={(event) => {
                                            event.preventDefault();
                                            refundForm.post(
                                                `/admin/orders/${order.ulid}/refund`,
                                                { preserveScroll: true },
                                            );
                                        }}
                                    >
                                        <label className="block text-xs text-muted-foreground">
                                            Amount (DA)
                                            <Input
                                                className="mt-1"
                                                type="number"
                                                step="0.01"
                                                min="0.01"
                                                value={refundForm.data.amount}
                                                onChange={(event) =>
                                                    refundForm.setData(
                                                        'amount',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </label>
                                        <Input
                                            placeholder="Refund reason"
                                            value={refundForm.data.reason}
                                            onChange={(event) =>
                                                refundForm.setData(
                                                    'reason',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                        <label className="flex items-center gap-2 text-sm">
                                            <input
                                                type="checkbox"
                                                checked={
                                                    refundForm.data.restock
                                                }
                                                onChange={(event) =>
                                                    refundForm.setData(
                                                        'restock',
                                                        event.target.checked,
                                                    )
                                                }
                                            />
                                            Restock returned inventory
                                        </label>
                                        <Button
                                            type="submit"
                                            variant="outline"
                                            className="w-full"
                                            disabled={refundForm.processing}
                                        >
                                            Process refund
                                        </Button>
                                        {refundForm.errors.amount && (
                                            <p className="text-xs text-destructive">
                                                {refundForm.errors.amount}
                                            </p>
                                        )}
                                        {refundErrors.order && (
                                            <p className="text-xs text-destructive">
                                                {refundErrors.order}
                                            </p>
                                        )}
                                    </form>
                                </section>
                            )}
                    </aside>
                </div>
            </main>
        </>
    );
}
