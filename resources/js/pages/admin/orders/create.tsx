import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { formatAmount } from '@/lib/format';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import InputError from '@/components/input-error';

type Customer = {
    id: number;
    name: string;
    email: string;
};

type ProductOption = {
    id: number;
    name: string;
    sku: string;
    price_cents: number;
    stock_quantity: number;
};

type ShippingMethod = {
    id: number;
    name: string;
    code: string;
    rate_cents: number;
};

type PaymentMethod = {
    key: string;
    name: string;
};

type Wilaya = {
    id: number;
    code: string;
    name_fr: string;
    name_ar: string | null;
};
type Baladiya = { id: number; name_fr: string; name_ar: string | null };

type OrderItemLine = {
    id: number;
    product_id: number;
    product_name: string;
    price_cents: number;
    quantity: number;
    line_total_cents: number;
};

type Props = {
    customers: Customer[];
    products: ProductOption[];
    shipping_methods: ShippingMethod[];
    payment_methods: PaymentMethod[];
    wilayas: Wilaya[];
    csrf_token: string;
    can: {
        create: boolean;
    };
};

export default function AdminOrderCreate({
    customers,
    products,
    shipping_methods,
    payment_methods,
    wilayas,
    csrf_token,
    can,
}: Props) {
    const [nextLineId, setNextLineId] = useState(1);
    const [lines, setLines] = useState<OrderItemLine[]>([]);
    const [billingSameAsShipping, setBillingSameAsShipping] = useState(true);
    const [baladiyas, setBaladiyas] = useState<Baladiya[]>([]);
    const [loadingBaladiyas, setLoadingBaladiyas] = useState(false);
    const [quotingShipping, setQuotingShipping] = useState(false);
    const [shippingRateCents, setShippingRateCents] = useState<number | null>(
        null,
    );
    const [shippingRateError, setShippingRateError] = useState<string | null>(
        null,
    );

    const form = useForm({
        customer_id: '',
        customer_note: '',
        admin_note: '',
        shipping_method_id: '',
        payment_method: '',
        delivery_type: 'home_delivery',
        billing_same_as_shipping: true,
        shipping: {
            first_name: '',
            last_name: '',
            company: '',
            phone: '',
            line_1: '',
            line_2: '',
            city: '',
            state: '',
            postal_code: '',
            country: 'DZ',
            wilaya_id: '',
            baladiya_id: '',
        },
        billing: {
            first_name: '',
            last_name: '',
            company: '',
            phone: '',
            line_1: '',
            line_2: '',
            city: '',
            state: '',
            postal_code: '',
            country: 'DZ',
        },
        items: [] as Array<{
            product_id: number;
            quantity: number;
            price_override_cents: number | null;
        }>,
    });

    type AddressFormData = {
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
        wilaya_id: string;
        baladiya_id: string;
    };

    const shippingData = form.data.shipping as AddressFormData;
    const billingData = form.data.billing as AddressFormData;

    const shippingErrors = form.errors.shipping as
        | Record<string, string>
        | undefined;
    const billingErrors = form.errors.billing as
        | Record<string, string>
        | undefined;

    const subtotal = lines.reduce(
        (sum, line) => sum + line.line_total_cents,
        0,
    );
    const itemCount = lines.reduce((sum, line) => sum + line.quantity, 0);
    const selectedShippingMethod = shipping_methods.find(
        (method) => String(method.id) === String(form.data.shipping_method_id),
    );
    const isZrExpress = selectedShippingMethod?.code === 'zr-express';
    const effectiveShippingRate = isZrExpress
        ? shippingRateCents
        : (selectedShippingMethod?.rate_cents ?? null);

    useEffect(() => {
        if (shippingData.country !== 'DZ' || !shippingData.wilaya_id) {
            setBaladiyas([]);
            return;
        }

        const controller = new AbortController();
        setLoadingBaladiyas(true);
        fetch(`/locations/wilayas/${shippingData.wilaya_id}/baladiyas`, {
            signal: controller.signal,
            headers: { Accept: 'application/json' },
        })
            .then((response) => {
                if (!response.ok) throw new Error('Could not load baladiyas.');
                return response.json();
            })
            .then((result: { data?: Baladiya[] }) =>
                setBaladiyas(result.data ?? []),
            )
            .catch(() => {
                if (!controller.signal.aborted) setBaladiyas([]);
            })
            .finally(() => {
                if (!controller.signal.aborted) setLoadingBaladiyas(false);
            });

        return () => controller.abort();
    }, [shippingData.country, shippingData.wilaya_id]);

    const calculateShippingRate = async () => {
        if (!selectedShippingMethod || !shippingData.baladiya_id) return;
        setQuotingShipping(true);
        setShippingRateError(null);
        setShippingRateCents(null);
        try {
            const response = await fetch('/admin/orders/shipping-rate', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf_token,
                },
                body: JSON.stringify({
                    shipping_method_id: selectedShippingMethod.id,
                    baladiya_id: Number(shippingData.baladiya_id),
                    delivery_type:
                        form.data.delivery_type === 'stopdesk'
                            ? 'pickup-point'
                            : 'home',
                }),
            });
            const result = (await response.json()) as {
                amount_cents?: number;
                message?: string;
                errors?: Record<string, string | string[]>;
            };
            if (!response.ok) {
                const firstError = Object.values(result.errors ?? {})[0];
                throw new Error(
                    result.message ??
                        (Array.isArray(firstError)
                            ? firstError[0]
                            : firstError) ??
                        'Could not calculate shipping.',
                );
            }
            setShippingRateCents(Number(result.amount_cents ?? 0));
        } catch (error) {
            setShippingRateError(
                error instanceof Error
                    ? error.message
                    : 'Could not calculate shipping.',
            );
        } finally {
            setQuotingShipping(false);
        }
    };

    const addLine = (product: ProductOption) => {
        if (lines.some((line) => line.product_id === product.id)) {
            return;
        }

        const line: OrderItemLine = {
            id: nextLineId,
            product_id: product.id,
            product_name: product.name,
            price_cents: product.price_cents,
            quantity: 1,
            line_total_cents: product.price_cents,
        };

        setLines((prev) => [...prev, line]);
        setNextLineId((prev) => prev + 1);

        form.setData('items', [
            ...form.data.items,
            {
                product_id: product.id,
                quantity: 1,
                price_override_cents: null,
            },
        ]);
    };

    const removeLine = (lineId: number) => {
        setLines((prev) => prev.filter((line) => line.id !== lineId));
        form.setData(
            'items',
            form.data.items.filter((_, index) => lines[index]?.id !== lineId),
        );
    };

    const updateLineQuantity = (lineId: number, quantity: number) => {
        const line = lines.find((l) => l.id === lineId);
        if (!line) {
            return;
        }

        setLines((prev) =>
            prev.map((l) => {
                if (l.id !== lineId) {
                    return l;
                }

                return {
                    ...l,
                    quantity,
                    line_total_cents: l.price_cents * quantity,
                };
            }),
        );

        form.setData(
            'items',
            form.data.items.map((item, index) => {
                const line = lines.find((l) => l.id === lineId);
                if (
                    index ===
                    form.data.items.findIndex(
                        (i) => i.product_id === line?.product_id,
                    )
                ) {
                    return { ...item, quantity };
                }
                return item;
            }),
        );
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/admin/orders');
    };

    if (!can.create) {
        return (
            <>
                <Head title="Create Order" />
                <main className="mx-auto w-full max-w-4xl space-y-6 py-12">
                    <div className="text-center">
                        <h1 className="text-2xl font-semibold">Create Order</h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            You do not have permission to create orders.
                        </p>
                        <Link
                            href="/admin/orders"
                            className="mt-4 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                        >
                            <ArrowLeft className="size-4" />
                            Back to orders
                        </Link>
                    </div>
                </main>
            </>
        );
    }

    return (
        <>
            <Head title="Create Order" />
            <main className="mx-auto w-full max-w-5xl space-y-6">
                <div>
                    <Link
                        href="/admin/orders"
                        className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to orders
                    </Link>
                    <h1 className="mt-2 text-2xl font-semibold">
                        Create Order
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Create an order on behalf of a customer.
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="space-y-6 rounded-lg border p-6"
                >
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div className="space-y-1.5">
                            <Label>Customer</Label>
                            <Select
                                value={form.data.customer_id}
                                onValueChange={(value) =>
                                    form.setData('customer_id', value as string)
                                }
                                disabled={form.processing}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Select a customer" />
                                </SelectTrigger>
                                <SelectContent>
                                    {customers.map((customer) => (
                                        <SelectItem
                                            key={customer.id}
                                            value={String(customer.id)}
                                        >
                                            {customer.name} ({customer.email})
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={form.errors.customer_id} />
                        </div>

                        <div className="space-y-1.5">
                            <Label>Shipping method</Label>
                            <Select
                                value={String(
                                    form.data.shipping_method_id ?? '',
                                )}
                                onValueChange={(value) => {
                                    form.setData(
                                        'shipping_method_id',
                                        value as string,
                                    );
                                    setShippingRateCents(null);
                                    setShippingRateError(null);
                                }}
                                disabled={form.processing}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Select shipping method" />
                                </SelectTrigger>
                                <SelectContent>
                                    {shipping_methods.map((method) => (
                                        <SelectItem
                                            key={method.id}
                                            value={String(method.id)}
                                        >
                                            {method.name} (
                                            {formatAmount(
                                                method.rate_cents / 100,
                                            )}{' '}
                                            DA)
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError
                                message={form.errors.shipping_method_id}
                            />
                        </div>

                        <div className="space-y-1.5">
                            <Label>Payment method</Label>
                            <Select
                                value={form.data.payment_method}
                                onValueChange={(value) =>
                                    form.setData(
                                        'payment_method',
                                        value as string,
                                    )
                                }
                                disabled={form.processing}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Select payment method" />
                                </SelectTrigger>
                                <SelectContent>
                                    {payment_methods.map((method) => (
                                        <SelectItem
                                            key={method.key}
                                            value={method.key}
                                        >
                                            {method.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={form.errors.payment_method} />
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label>Delivery type</Label>
                            <Select
                                value={form.data.delivery_type}
                                onValueChange={(value) => {
                                    form.setData(
                                        'delivery_type',
                                        value as string,
                                    );
                                    setShippingRateCents(null);
                                    setShippingRateError(null);
                                }}
                                disabled={form.processing}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Select delivery type" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="home_delivery">
                                        Home delivery
                                    </SelectItem>
                                    <SelectItem value="stopdesk">
                                        Stop desk (pickup point)
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError message={form.errors.delivery_type} />
                        </div>

                        <div className="flex items-end">
                            <Checkbox
                                checked={billingSameAsShipping}
                                onCheckedChange={(checked) => {
                                    const isChecked = checked === true;
                                    setBillingSameAsShipping(isChecked);
                                    form.setData(
                                        'billing_same_as_shipping',
                                        isChecked,
                                    );
                                }}
                            />
                            <Label>Billing address same as shipping</Label>
                        </div>
                    </div>

                    {selectedShippingMethod && (
                        <section
                            className="rounded-lg border bg-muted/20 p-4"
                            aria-live="polite"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 className="font-medium">
                                        Shipping rate
                                    </h2>
                                    <p className="text-sm text-muted-foreground">
                                        {isZrExpress
                                            ? 'Calculate the live ZR Express rate for the selected destination and delivery type.'
                                            : 'Rate for the selected shipping method.'}
                                    </p>
                                </div>
                                {isZrExpress ? (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={calculateShippingRate}
                                        disabled={
                                            quotingShipping ||
                                            !shippingData.baladiya_id ||
                                            form.processing
                                        }
                                    >
                                        {quotingShipping
                                            ? 'Calculating…'
                                            : shippingRateCents === null
                                              ? 'Calculate rate'
                                              : 'Recalculate rate'}
                                    </Button>
                                ) : (
                                    <span className="text-lg font-semibold">
                                        {formatAmount(
                                            selectedShippingMethod.rate_cents /
                                                100,
                                        )}{' '}
                                        DA
                                    </span>
                                )}
                            </div>
                            {shippingRateCents !== null && isZrExpress && (
                                <p className="mt-3 text-lg font-semibold">
                                    {formatAmount(shippingRateCents / 100)} DA
                                    <span className="ml-2 text-sm font-normal text-muted-foreground">
                                        {form.data.delivery_type === 'stopdesk'
                                            ? 'Stop desk'
                                            : 'Home delivery'}
                                    </span>
                                </p>
                            )}
                            {isZrExpress && !shippingData.baladiya_id && (
                                <p className="mt-2 text-sm text-muted-foreground">
                                    Choose a wilaya and baladiya to calculate
                                    shipping.
                                </p>
                            )}
                            {shippingRateError && (
                                <p
                                    role="alert"
                                    className="mt-2 text-sm text-destructive"
                                >
                                    {shippingRateError}
                                </p>
                            )}
                            <InputError
                                message={form.errors.shipping_method_id}
                            />
                        </section>
                    )}

                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="space-y-1.5">
                            <Label>First name</Label>
                            <Input
                                value={shippingData.first_name}
                                onChange={(e) =>
                                    form.setData(
                                        'shipping.first_name',
                                        e.target.value,
                                    )
                                }
                                disabled={form.processing}
                            />
                            <InputError message={shippingErrors?.first_name} />
                        </div>

                        <div className="space-y-1.5">
                            <Label>Last name</Label>
                            <Input
                                value={shippingData.last_name}
                                onChange={(e) =>
                                    form.setData(
                                        'shipping.last_name',
                                        e.target.value,
                                    )
                                }
                                disabled={form.processing}
                            />
                            <InputError message={shippingErrors?.last_name} />
                        </div>

                        <div className="space-y-1.5">
                            <Label>Company (optional)</Label>
                            <Input
                                value={shippingData.company ?? ''}
                                onChange={(e) =>
                                    form.setData(
                                        'shipping.company',
                                        e.target.value,
                                    )
                                }
                                disabled={form.processing}
                            />
                        </div>

                        <div className="space-y-1.5">
                            <Label>Phone</Label>
                            <Input
                                value={shippingData.phone ?? ''}
                                onChange={(e) =>
                                    form.setData(
                                        'shipping.phone',
                                        e.target.value,
                                    )
                                }
                                disabled={form.processing}
                            />
                        </div>

                        <div className="space-y-1.5">
                            <Label>Address line 1</Label>
                            <Input
                                value={shippingData.line_1}
                                onChange={(e) =>
                                    form.setData(
                                        'shipping.line_1',
                                        e.target.value,
                                    )
                                }
                                disabled={form.processing}
                            />
                            <InputError message={shippingErrors?.line_1} />
                        </div>

                        <div className="space-y-1.5">
                            <Label>Address line 2 (optional)</Label>
                            <Input
                                value={shippingData.line_2 ?? ''}
                                onChange={(e) =>
                                    form.setData(
                                        'shipping.line_2',
                                        e.target.value,
                                    )
                                }
                                disabled={form.processing}
                            />
                        </div>

                        {shippingData.country === 'DZ' ? (
                            <>
                                <div className="space-y-1.5">
                                    <Label htmlFor="shipping-wilaya">
                                        Wilaya
                                    </Label>
                                    <select
                                        id="shipping-wilaya"
                                        value={shippingData.wilaya_id}
                                        onChange={(event) => {
                                            form.setData((current) => ({
                                                ...current,
                                                shipping: {
                                                    ...current.shipping,
                                                    wilaya_id:
                                                        event.target.value,
                                                    baladiya_id: '',
                                                    city: '',
                                                    state: '',
                                                },
                                            }));
                                            setShippingRateCents(null);
                                            setShippingRateError(null);
                                        }}
                                        disabled={form.processing}
                                        className="h-10 w-full rounded-md border bg-background px-3 text-sm"
                                    >
                                        <option value="">Select wilaya</option>
                                        {wilayas.map((wilaya) => (
                                            <option
                                                key={wilaya.id}
                                                value={wilaya.id}
                                            >
                                                {wilaya.code} — {wilaya.name_fr}
                                                {wilaya.name_ar
                                                    ? ` / ${wilaya.name_ar}`
                                                    : ''}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={shippingErrors?.wilaya_id}
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="shipping-baladiya">
                                        Baladiya
                                    </Label>
                                    <select
                                        id="shipping-baladiya"
                                        value={shippingData.baladiya_id}
                                        onChange={(event) => {
                                            const selected = baladiyas.find(
                                                (baladiya) =>
                                                    String(baladiya.id) ===
                                                    event.target.value,
                                            );
                                            const wilaya = wilayas.find(
                                                (item) =>
                                                    String(item.id) ===
                                                    shippingData.wilaya_id,
                                            );
                                            form.setData((current) => ({
                                                ...current,
                                                shipping: {
                                                    ...current.shipping,
                                                    baladiya_id:
                                                        event.target.value,
                                                    city:
                                                        selected?.name_fr ?? '',
                                                    state:
                                                        wilaya?.name_fr ?? '',
                                                },
                                            }));
                                            setShippingRateCents(null);
                                            setShippingRateError(null);
                                        }}
                                        disabled={
                                            form.processing ||
                                            !shippingData.wilaya_id ||
                                            loadingBaladiyas
                                        }
                                        className="h-10 w-full rounded-md border bg-background px-3 text-sm disabled:opacity-60"
                                    >
                                        <option value="">
                                            {loadingBaladiyas
                                                ? 'Loading baladiyas…'
                                                : 'Select baladiya'}
                                        </option>
                                        {baladiyas.map((baladiya) => (
                                            <option
                                                key={baladiya.id}
                                                value={baladiya.id}
                                            >
                                                {baladiya.name_fr}
                                                {baladiya.name_ar
                                                    ? ` / ${baladiya.name_ar}`
                                                    : ''}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={shippingErrors?.baladiya_id}
                                    />
                                </div>
                            </>
                        ) : (
                            <>
                                <div className="space-y-1.5">
                                    <Label>City</Label>
                                    <Input
                                        value={shippingData.city}
                                        onChange={(e) =>
                                            form.setData(
                                                'shipping.city',
                                                e.target.value,
                                            )
                                        }
                                        disabled={form.processing}
                                    />
                                    <InputError
                                        message={shippingErrors?.city}
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <Label>State / Province</Label>
                                    <Input
                                        value={shippingData.state ?? ''}
                                        onChange={(e) =>
                                            form.setData(
                                                'shipping.state',
                                                e.target.value,
                                            )
                                        }
                                        disabled={form.processing}
                                    />
                                </div>
                            </>
                        )}

                        <div className="space-y-1.5">
                            <Label>Postal code</Label>
                            <Input
                                value={shippingData.postal_code}
                                onChange={(e) =>
                                    form.setData(
                                        'shipping.postal_code',
                                        e.target.value,
                                    )
                                }
                                disabled={form.processing}
                            />
                            <InputError message={shippingErrors?.postal_code} />
                        </div>

                        <div className="space-y-1.5">
                            <Label>Country</Label>
                            <Input
                                value={shippingData.country}
                                onChange={(e) => {
                                    const country =
                                        e.target.value.toUpperCase();
                                    form.setData((current) => ({
                                        ...current,
                                        shipping: {
                                            ...current.shipping,
                                            country,
                                            wilaya_id:
                                                country === 'DZ'
                                                    ? current.shipping.wilaya_id
                                                    : '',
                                            baladiya_id:
                                                country === 'DZ'
                                                    ? current.shipping
                                                          .baladiya_id
                                                    : '',
                                        },
                                    }));
                                    setShippingRateCents(null);
                                    setShippingRateError(null);
                                }}
                                disabled={form.processing}
                            />
                            <InputError message={shippingErrors?.country} />
                        </div>
                    </div>

                    {!billingSameAsShipping && (
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div className="space-y-1.5">
                                <Label>Billing first name</Label>
                                <Input
                                    value={billingData.first_name}
                                    onChange={(e) =>
                                        form.setData(
                                            'billing.first_name',
                                            e.target.value,
                                        )
                                    }
                                    disabled={form.processing}
                                />
                                <InputError
                                    message={billingErrors?.first_name}
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label>Billing last name</Label>
                                <Input
                                    value={billingData.last_name}
                                    onChange={(e) =>
                                        form.setData(
                                            'billing.last_name',
                                            e.target.value,
                                        )
                                    }
                                    disabled={form.processing}
                                />
                                <InputError
                                    message={billingErrors?.last_name}
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label>Billing company (optional)</Label>
                                <Input
                                    value={billingData.company ?? ''}
                                    onChange={(e) =>
                                        form.setData(
                                            'billing.company',
                                            e.target.value,
                                        )
                                    }
                                    disabled={form.processing}
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label>Billing phone</Label>
                                <Input
                                    value={billingData.phone ?? ''}
                                    onChange={(e) =>
                                        form.setData(
                                            'billing.phone',
                                            e.target.value,
                                        )
                                    }
                                    disabled={form.processing}
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label>Billing address line 1</Label>
                                <Input
                                    value={billingData.line_1}
                                    onChange={(e) =>
                                        form.setData(
                                            'billing.line_1',
                                            e.target.value,
                                        )
                                    }
                                    disabled={form.processing}
                                />
                                <InputError message={billingErrors?.line_1} />
                            </div>

                            <div className="space-y-1.5">
                                <Label>Billing address line 2 (optional)</Label>
                                <Input
                                    value={billingData.line_2 ?? ''}
                                    onChange={(e) =>
                                        form.setData(
                                            'billing.line_2',
                                            e.target.value,
                                        )
                                    }
                                    disabled={form.processing}
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label>Billing city</Label>
                                <Input
                                    value={billingData.city}
                                    onChange={(e) =>
                                        form.setData(
                                            'billing.city',
                                            e.target.value,
                                        )
                                    }
                                    disabled={form.processing}
                                />
                                <InputError message={billingErrors?.city} />
                            </div>

                            <div className="space-y-1.5">
                                <Label>Billing state (optional)</Label>
                                <Input
                                    value={billingData.state ?? ''}
                                    onChange={(e) =>
                                        form.setData(
                                            'billing.state',
                                            e.target.value,
                                        )
                                    }
                                    disabled={form.processing}
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label>Billing postal code</Label>
                                <Input
                                    value={billingData.postal_code}
                                    onChange={(e) =>
                                        form.setData(
                                            'billing.postal_code',
                                            e.target.value,
                                        )
                                    }
                                    disabled={form.processing}
                                />
                                <InputError
                                    message={billingErrors?.postal_code}
                                />
                            </div>

                            <div className="space-y-1.5">
                                <Label>Billing country</Label>
                                <Input
                                    value={billingData.country}
                                    onChange={(e) =>
                                        form.setData(
                                            'billing.country',
                                            e.target.value.toUpperCase(),
                                        )
                                    }
                                    disabled={form.processing}
                                />
                                <InputError message={billingErrors?.country} />
                            </div>
                        </div>
                    )}

                    <div className="rounded-lg border p-4">
                        <div className="mb-4 flex items-center justify-between">
                            <h2 className="text-lg font-semibold">Products</h2>
                            <div className="flex gap-2">
                                <input
                                    id="product-search"
                                    className="w-48 rounded-md border bg-background px-3 py-2 text-sm"
                                    placeholder="Search products..."
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() => {
                                        const searchInput =
                                            document.getElementById(
                                                'product-search',
                                            ) as HTMLInputElement | null;
                                        const term = searchInput?.value
                                            .trim()
                                            .toLowerCase();
                                        if (!term) {
                                            return;
                                        }

                                        const match = products.find(
                                            (p) =>
                                                p.name
                                                    .toLowerCase()
                                                    .includes(term) ||
                                                p.sku
                                                    .toLowerCase()
                                                    .includes(term),
                                        );

                                        if (match) {
                                            addLine(match);
                                        }
                                    }}
                                >
                                    <Plus className="size-4" /> Add
                                </Button>
                            </div>
                        </div>

                        <div className="overflow-x-auto rounded-xl border border-border">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-border bg-muted/40 text-xs tracking-wide text-muted-foreground uppercase">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            Product
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Price
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Qty
                                        </th>
                                        <th className="px-4 py-3 text-right font-medium">
                                            Total
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            Action
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {lines.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={5}
                                                className="px-4 py-8 text-center text-muted-foreground"
                                            >
                                                No products added yet.
                                            </td>
                                        </tr>
                                    ) : (
                                        lines.map((line) => (
                                            <tr
                                                key={line.id}
                                                className="hover:bg-muted/20"
                                            >
                                                <td className="px-4 py-3">
                                                    <p className="font-medium">
                                                        {line.product_name}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        Product #
                                                        {line.product_id}
                                                    </p>
                                                </td>
                                                <td className="px-4 py-3 text-right font-medium">
                                                    {formatAmount(
                                                        line.price_cents / 100,
                                                    )}{' '}
                                                    DA
                                                </td>
                                                <td className="px-4 py-3 text-right">
                                                    <Input
                                                        type="number"
                                                        min="1"
                                                        value={line.quantity}
                                                        onChange={(e) => {
                                                            const qty =
                                                                Math.max(
                                                                    1,
                                                                    parseInt(
                                                                        e.target
                                                                            .value,
                                                                    ) || 1,
                                                                );
                                                            updateLineQuantity(
                                                                line.id,
                                                                qty,
                                                            );
                                                        }}
                                                        className="w-20 text-right"
                                                    />
                                                </td>
                                                <td className="px-4 py-3 text-right font-medium">
                                                    {formatAmount(
                                                        line.line_total_cents /
                                                            100,
                                                    )}{' '}
                                                    DA
                                                </td>
                                                <td className="px-4 py-3 text-right">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            removeLine(line.id)
                                                        }
                                                        disabled={
                                                            form.processing
                                                        }
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>

                        {lines.length > 0 && (
                            <div className="mt-4 flex justify-end text-right">
                                <div>
                                    <p className="text-sm text-muted-foreground">
                                        {itemCount}{' '}
                                        {itemCount === 1 ? 'item' : 'items'}
                                    </p>
                                    <p className="text-lg font-medium">
                                        Subtotal: {formatAmount(subtotal / 100)}{' '}
                                        DA
                                    </p>
                                    {selectedShippingMethod && (
                                        <p className="text-sm text-muted-foreground">
                                            Shipping:{' '}
                                            {effectiveShippingRate === null
                                                ? 'Not calculated'
                                                : `${formatAmount(effectiveShippingRate / 100)} DA`}
                                        </p>
                                    )}
                                    <p className="text-lg font-semibold">
                                        Estimated total:{' '}
                                        {isZrExpress &&
                                        effectiveShippingRate === null
                                            ? 'Calculate shipping first'
                                            : `${formatAmount((subtotal + (effectiveShippingRate ?? 0)) / 100)} DA`}
                                    </p>
                                </div>
                            </div>
                        )}
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label>Customer note (optional)</Label>
                            <Input
                                value={form.data.customer_note}
                                onChange={(e) =>
                                    form.setData(
                                        'customer_note',
                                        e.target.value,
                                    )
                                }
                                disabled={form.processing}
                            />
                            <InputError message={form.errors.customer_note} />
                        </div>

                        <div className="space-y-1.5">
                            <Label>Admin note (optional)</Label>
                            <Input
                                value={form.data.admin_note}
                                onChange={(e) =>
                                    form.setData('admin_note', e.target.value)
                                }
                                disabled={form.processing}
                            />
                            <InputError message={form.errors.admin_note} />
                        </div>
                    </div>

                    {form.errors.items && (
                        <div className="rounded-md border border-destructive/50 bg-destructive/10 p-3 text-sm text-destructive">
                            {form.errors.items}
                        </div>
                    )}

                    <div className="flex items-center justify-between">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => router.get('/admin/orders')}
                            disabled={form.processing}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            disabled={
                                form.processing ||
                                !form.data.customer_id ||
                                lines.length === 0 ||
                                (isZrExpress && shippingRateCents === null)
                            }
                        >
                            {form.processing ? 'Creating...' : 'Create order'}
                        </Button>
                    </div>
                </form>
            </main>
        </>
    );
}
