import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, CreditCard, MapPin, Package, Truck } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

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
    name: string;
    product_name?: string;
    product_slug: string | null;
    sku: string;
    product_type: string;
    quantity: number;
    unit_price_cents: number;
    line_total_cents: number;
    unit_price_formatted?: string;
    line_total_formatted?: string;
    product_snapshot: Record<string, unknown> | null;
};

type Payment = {
    id: number;
    method: string;
    gateway: string | null;
    status: string;
    amount_cents: number;
    refunded_amount_cents: number;
    currency: string;
    amount_formatted?: string;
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
};

type Order = {
    id: number;
    ulid: string;
    order_number: string;
    email: string;
    phone: string | null;
    status: string;
    payment_status: string;
    currency: string;
    subtotal_cents: number;
    discount_total_cents: number;
    shipping_total_cents: number;
    tax_total_cents: number;
    grand_total_cents: number;
    subtotal_formatted?: string;
    discount_total_formatted?: string;
    shipping_total_formatted?: string;
    tax_total_formatted?: string;
    grand_total_formatted?: string;
    coupon_code: string | null;
    shipping_method_name: string | null;
    customer_note: string | null;
    placed_at: string | null;
    payment_instructions?: string | null;
    items: OrderItem[];
    addresses: OrderAddress[];
    payments: Payment[];
    shipments: Shipment[];
};

type Props = {
    order: Order;
    payment_instructions?: string | null;
};

const statusLabel = (value: string) =>
    value.replaceAll('_', ' ').replace(/^\w/, (char) => char.toUpperCase());

function snapshotSummary(snapshot: Record<string, unknown> | null): string[] {
    if (!snapshot) {
        return [];
    }

    return Object.entries(snapshot)
        .filter(
            ([key, value]) =>
                !['image_path', 'product_type', 'zones'].includes(key) &&
                value !== null &&
                value !== '' &&
                typeof value !== 'object',
        )
        .slice(0, 6)
        .map(([key, value]) => `${statusLabel(key)}: ${String(value)}`);
}

export default function OrderConfirmation({
    order,
    payment_instructions,
}: Props) {
    const instructions = payment_instructions ?? order.payment_instructions;
    const shipping = order.addresses.find(
        (address) => address.type === 'shipping',
    );
    const billing = order.addresses.find(
        (address) => address.type === 'billing',
    );

    return (
        <>
            <Head title={`Order ${order.order_number}`} />
            <div className="mx-auto w-full max-w-5xl">
                <div className="rounded-2xl border border-border bg-card p-6 sm:p-8">
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div className="flex items-start gap-3">
                            <CheckCircle2 className="mt-1 size-7 text-success" />
                            <div>
                                <p className="text-sm font-medium text-muted-foreground">
                                    Thank you for your order
                                </p>
                                <h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                                    {order.order_number}
                                </h1>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Placed{' '}
                                    {order.placed_at
                                        ? new Date(
                                              order.placed_at,
                                          ).toLocaleString()
                                        : 'just now'}
                                </p>
                            </div>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Badge variant="outline">
                                {statusLabel(order.status)}
                            </Badge>
                            <Badge variant="outline">
                                Payment: {statusLabel(order.payment_status)}
                            </Badge>
                        </div>
                    </div>

                    <p className="mt-5 max-w-2xl text-sm text-muted-foreground">
                        We have received your order. A confirmation email has
                        been sent to {order.email}.
                    </p>

                    {instructions && (
                        <div className="mt-5 rounded-xl border border-border bg-muted/40 p-4 text-sm">
                            <p className="flex items-center gap-2 font-medium">
                                <CreditCard className="size-4" /> Payment
                                instructions
                            </p>
                            <p className="mt-2 whitespace-pre-line text-muted-foreground">
                                {instructions}
                            </p>
                        </div>
                    )}
                </div>

                <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                    <div className="space-y-6">
                        <section className="rounded-xl border border-border p-5">
                            <h2 className="flex items-center gap-2 text-lg font-semibold">
                                <Package className="size-5" /> Items
                            </h2>
                            <ul className="mt-4 divide-y divide-border">
                                {order.items.map((item) => (
                                    <li
                                        key={item.id}
                                        className="flex justify-between gap-4 py-3 text-sm"
                                    >
                                        <div>
                                            <p className="font-medium">
                                                {item.name}
                                            </p>
                                            <p className="text-muted-foreground">
                                                SKU {item.sku} · Qty{' '}
                                                {item.quantity}
                                            </p>
                                            {snapshotSummary(
                                                item.product_snapshot,
                                            ).length > 0 && (
                                                <p className="mt-1 text-xs text-muted-foreground">
                                                    {snapshotSummary(
                                                        item.product_snapshot,
                                                    ).join(' · ')}
                                                </p>
                                            )}
                                        </div>
                                        <span className="font-medium whitespace-nowrap">
                                            {item.line_total_formatted ??
                                                `${(item.line_total_cents / 100).toFixed(2)} ${order.currency}`}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </section>

                        <div className="grid gap-4 sm:grid-cols-2">
                            {shipping && (
                                <section className="rounded-xl border border-border p-5 text-sm">
                                    <h2 className="flex items-center gap-2 font-semibold">
                                        <MapPin className="size-4" /> Shipping
                                        address
                                    </h2>
                                    <p className="mt-3">
                                        {shipping.first_name}{' '}
                                        {shipping.last_name}
                                    </p>
                                    {shipping.company && (
                                        <p>{shipping.company}</p>
                                    )}
                                    <p>{shipping.line_1}</p>
                                    {shipping.line_2 && (
                                        <p>{shipping.line_2}</p>
                                    )}
                                    <p>
                                        {shipping.city}
                                        {shipping.state
                                            ? `, ${shipping.state}`
                                            : ''}{' '}
                                        {shipping.postal_code}
                                    </p>
                                    <p>{shipping.country}</p>
                                </section>
                            )}
                            {billing && (
                                <section className="rounded-xl border border-border p-5 text-sm">
                                    <h2 className="font-semibold">
                                        Billing address
                                    </h2>
                                    <p className="mt-3">
                                        {billing.first_name} {billing.last_name}
                                    </p>
                                    {billing.company && (
                                        <p>{billing.company}</p>
                                    )}
                                    <p>{billing.line_1}</p>
                                    {billing.line_2 && <p>{billing.line_2}</p>}
                                    <p>
                                        {billing.city}
                                        {billing.state
                                            ? `, ${billing.state}`
                                            : ''}{' '}
                                        {billing.postal_code}
                                    </p>
                                    <p>{billing.country}</p>
                                </section>
                            )}
                        </div>

                        {order.shipments.length > 0 && (
                            <section className="rounded-xl border border-border p-5">
                                <h2 className="flex items-center gap-2 text-lg font-semibold">
                                    <Truck className="size-5" /> Shipments
                                </h2>
                                <ul className="mt-3 space-y-2 text-sm">
                                    {order.shipments.map((shipment) => (
                                        <li
                                            key={shipment.id}
                                            className="rounded-lg border border-border p-3"
                                        >
                                            <div className="flex justify-between gap-3">
                                                <span className="font-medium">
                                                    {shipment.carrier ||
                                                        'Shipment'}{' '}
                                                    {shipment.service
                                                        ? `· ${shipment.service}`
                                                        : ''}
                                                </span>
                                                <Badge variant="outline">
                                                    {statusLabel(
                                                        shipment.status,
                                                    )}
                                                </Badge>
                                            </div>
                                            {shipment.tracking_number && (
                                                <p className="mt-1 text-muted-foreground">
                                                    Tracking:{' '}
                                                    {shipment.tracking_url ? (
                                                        <a
                                                            href={
                                                                shipment.tracking_url
                                                            }
                                                            target="_blank"
                                                            rel="noreferrer"
                                                            className="underline"
                                                        >
                                                            {
                                                                shipment.tracking_number
                                                            }
                                                        </a>
                                                    ) : (
                                                        shipment.tracking_number
                                                    )}
                                                </p>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}
                    </div>

                    <aside className="space-y-4">
                        <div className="rounded-xl border border-border p-5">
                            <h2 className="text-lg font-semibold">Summary</h2>
                            <dl className="mt-3 space-y-2 text-sm">
                                <div className="flex justify-between">
                                    <dt>Subtotal</dt>
                                    <dd>
                                        {order.subtotal_formatted ??
                                            `${(order.subtotal_cents / 100).toFixed(2)} ${order.currency}`}
                                    </dd>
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
                                            −
                                            {order.discount_total_formatted ??
                                                `${(order.discount_total_cents / 100).toFixed(2)} ${order.currency}`}
                                        </dd>
                                    </div>
                                )}
                                <div className="flex justify-between">
                                    <dt>Shipping</dt>
                                    <dd>
                                        {order.shipping_total_formatted ??
                                            `${(order.shipping_total_cents / 100).toFixed(2)} ${order.currency}`}
                                    </dd>
                                </div>
                                {order.tax_total_cents > 0 && (
                                    <div className="flex justify-between">
                                        <dt>Tax</dt>
                                        <dd>
                                            {order.tax_total_formatted ??
                                                `${(order.tax_total_cents / 100).toFixed(2)} ${order.currency}`}
                                        </dd>
                                    </div>
                                )}
                                <div className="flex justify-between border-t border-border pt-3 text-base font-semibold">
                                    <dt>Total</dt>
                                    <dd>
                                        {order.grand_total_formatted ??
                                            `${(order.grand_total_cents / 100).toFixed(2)} ${order.currency}`}
                                    </dd>
                                </div>
                            </dl>
                            {order.shipping_method_name && (
                                <p className="mt-4 text-sm text-muted-foreground">
                                    Shipping method:{' '}
                                    {order.shipping_method_name}
                                </p>
                            )}
                            {order.customer_note && (
                                <p className="mt-3 text-sm text-muted-foreground">
                                    Note: {order.customer_note}
                                </p>
                            )}
                        </div>

                        <Button asChild className="w-full">
                            <Link href="/products">Continue shopping</Link>
                        </Button>
                    </aside>
                </div>
            </div>
        </>
    );
}
