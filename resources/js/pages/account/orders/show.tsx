import { OrderItemsSummary } from '@/components/account/order-items-summary';
import AddressCard from '@/components/address/card';
import { TrackingPanel } from '@/components/account/tracking-panel';
import { SeoHead } from '@/components/seo-head';

interface AddressSnapshot {
    id: number;
    type: string;
    label?: string | null;
    first_name: string;
    last_name: string;
    full_name: string;
    company?: string | null;
    phone?: string | null;
    line_1: string;
    line_2?: string | null;
    city: string;
    state?: string | null;
    postal_code: string;
    country: string;
    formatted_lines?: string[];
}

interface OrderItem {
    id: number;
    product_name: string;
    product_type: string;
    quantity: number;
    unit_price_formatted: string;
    line_total_formatted: string;
    sku?: string;
    product_snapshot?: Record<string, unknown>;
}

interface Shipment {
    id: number;
    carrier: string | null;
    service: string | null;
    tracking_number: string | null;
    tracking_url: string | null;
    status: string;
    shipped_at: string | null;
    delivered_at: string | null;
}

interface OrderDetail {
    id: number;
    ulid: string;
    order_number: string;
    status: string;
    status_label: string;
    payment_status: string;
    payment_status_label: string;
    items_count: number;
    grand_total_cents: number;
    grand_total_formatted: string;
    subtotal_formatted: string;
    discount_total_formatted: string;
    shipping_total_formatted: string;
    tax_total_formatted: string;
    coupon_code: string | null;
    shipping_method_name: string | null;
    customer_note: string | null;
    placed_at: string | null;
    confirmed_at?: string | null;
    items: OrderItem[];
    addresses: AddressSnapshot[];
    shipping_address: AddressSnapshot | null;
    billing_address: AddressSnapshot | null;
    shipments: Shipment[];
    timeline: {
        key: string;
        label: string;
        at: string;
        at_formatted: string;
    }[];
    payment?: {
        method: string;
        method_label: string;
        status: string;
        status_label: string;
        instructions?: string | null;
    } | null;
    payment_instructions?: string | null;
}

interface OrderShowProps {
    order: OrderDetail;
    meta: { title: string; description: string; noindex: boolean };
}

export default function OrderShow({ order, meta }: OrderShowProps) {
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

                <div className="mb-6 rounded-lg border p-5">
                    <div className="flex flex-wrap items-start gap-4">
                        <div>
                            <p className="text-xs tracking-wider text-muted-foreground uppercase">
                                Order
                            </p>
                            <h1 className="text-3xl font-semibold">
                                {order.order_number}
                            </h1>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Placed{' '}
                                {order.placed_at
                                    ? new Date(order.placed_at).toLocaleString()
                                    : '—'}
                            </p>
                        </div>
                        <div className="flex gap-2">
                            <span className="rounded-md border px-2 py-1 text-sm font-medium">
                                {order.status_label}
                            </span>
                            <span className="rounded-md border px-2 py-1 text-sm font-medium">
                                Payment: {order.payment_status_label}
                            </span>
                        </div>
                    </div>

                    <div className="mt-6 grid gap-6 md:grid-cols-2">
                        <div>
                            <p className="text-xs tracking-wider text-muted-foreground uppercase">
                                Shipping address
                            </p>
                            {order.shipping_address && (
                                <AddressCard address={order.shipping_address} />
                            )}
                        </div>
                        <div>
                            <p className="text-xs tracking-wider text-muted-foreground uppercase">
                                Billing address
                            </p>
                            {order.billing_address && (
                                <AddressCard address={order.billing_address} />
                            )}
                        </div>
                    </div>

                    <div className="mt-6 grid gap-4 md:grid-cols-2">
                        <div>
                            <p className="text-xs tracking-wider text-muted-foreground uppercase">
                                Items
                            </p>
                            <OrderItemsSummary
                                items={order.items.map((item) => ({
                                    ...item,
                                    name: item.product_name,
                                }))}
                            />
                        </div>
                        <div>
                            <p className="text-xs tracking-wider text-muted-foreground uppercase">
                                Totals
                            </p>
                            <p className="mt-1 text-lg font-medium">
                                {order.grand_total_formatted}
                            </p>
                            <div className="mt-2 grid gap-2 text-sm">
                                <div>
                                    <span className="font-medium">
                                        Subtotal
                                    </span>
                                    <span>{order.subtotal_formatted}</span>
                                </div>
                                <div>
                                    <span className="font-medium">
                                        Discount
                                    </span>
                                    <span>
                                        {order.discount_total_formatted}
                                    </span>
                                </div>
                                <div>
                                    <span className="font-medium">
                                        Shipping
                                    </span>
                                    <span>
                                        {order.shipping_total_formatted}
                                    </span>
                                </div>
                                <div>
                                    <span className="font-medium">Tax</span>
                                    <span>{order.tax_total_formatted}</span>
                                </div>
                            </div>
                        </div>
                        {order.shipping_method_name && (
                            <div>
                                <p className="text-xs tracking-wider text-muted-foreground uppercase">
                                    Shipping method
                                </p>
                                <p className="mt-1 font-medium">
                                    {order.shipping_method_name}
                                </p>
                            </div>
                        )}
                    </div>

                    {order.customer_note && (
                        <div className="mt-6 rounded-lg border p-5">
                            <p className="text-xs tracking-wider text-muted-foreground uppercase">
                                Customer note
                            </p>
                            <p>{order.customer_note}</p>
                        </div>
                    )}

                    {order.payment_instructions && (
                        <div className="mt-6 rounded-lg border p-5">
                            <p className="text-xs tracking-wider text-muted-foreground uppercase">
                                Payment instructions
                            </p>
                            <p className="mt-1">{order.payment_instructions}</p>
                        </div>
                    )}

                    <div className="mt-6">
                        <TrackingPanel
                            orderUlid={order.ulid}
                            shipments={order.shipments}
                        />
                    </div>
                </div>
            </div>
        </>
    );
}
