import { Head, Link, router, useForm } from '@inertiajs/react';
import { Loader2, ShieldCheck, Tag, Truck } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { CartPayload } from '@/types/cart';

type Address = {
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
    postal_code: string;
    country: string;
    is_default_shipping: boolean;
    is_default_billing: boolean;
};

type ShippingMethod = {
    id: number;
    name: string;
    code: string;
    description: string | null;
    rate_cents: number;
    free_over_cents: number | null;
    rate_formatted: string;
    free_over_formatted: string | null;
};

type PaymentMethod = {
    key: string;
    name: string;
    instructions: string | null;
};

type CouponSummary = {
    id: number;
    code: string;
    description: string | null;
    type: string;
    value: number;
    discount_cents: number;
    discount_formatted: string;
} | null;

type Quote = {
    subtotal_cents: number;
    discount_total_cents: number;
    discounted_merchandise_cents: number;
    shipping_total_cents: number;
    shipping_is_free: boolean;
    tax_total_cents: number;
    tax_enabled: boolean;
    tax_inclusive: boolean;
    grand_total_cents: number;
    currency: string;
    subtotal_formatted: string;
    discount_total_formatted: string;
    shipping_total_formatted: string;
    tax_total_formatted: string;
    grand_total_formatted: string;
    coupon: { code: string; description: string | null } | null;
};

type AddressForm = {
    first_name: string;
    last_name: string;
    company: string;
    phone: string;
    line_1: string;
    line_2: string;
    city: string;
    state: string;
    postal_code: string;
    country: string;
    label: string;
    save_address: boolean;
};

type Props = {
    addresses: Address[];
    shippingMethods: ShippingMethod[];
    paymentMethods: PaymentMethod[];
    coupon: CouponSummary;
    quote: Quote;
    cart: CartPayload;
    user: { name: string; email: string };
    selectedShippingMethodId: number | null;
};

const emptyAddress = (): AddressForm => ({
    first_name: '',
    last_name: '',
    company: '',
    phone: '',
    line_1: '',
    line_2: '',
    city: '',
    state: '',
    postal_code: '',
    country: 'US',
    label: '',
    save_address: false,
});

function AddressFields({
    value,
    onChange,
    errors,
    prefix,
    showSave = false,
}: {
    value: AddressForm;
    onChange: (value: AddressForm) => void;
    errors: Record<string, string | undefined>;
    prefix: string;
    showSave?: boolean;
}) {
    const set = (key: keyof AddressForm, next: string | boolean) =>
        onChange({ ...value, [key]: next });
    const errorKey = (key: keyof AddressForm) => `${prefix}.${key}`;

    return (
        <div className="grid gap-3 sm:grid-cols-2">
            {(
                [
                    ['first_name', 'First name', true],
                    ['last_name', 'Last name', true],
                    ['company', 'Company', false],
                    ['phone', 'Phone', false],
                    ['line_1', 'Address line 1', true],
                    ['line_2', 'Address line 2', false],
                    ['city', 'City', true],
                    ['state', 'State / prefecture', false],
                    ['postal_code', 'Postal code', true],
                    ['country', 'Country code (2 letters)', true],
                ] as const
            ).map(([key, label, required]) => (
                <div
                    key={key}
                    className={key === 'line_1' ? 'sm:col-span-2' : ''}
                >
                    <Label htmlFor={`${prefix}-${key}`}>
                        {label}
                        {required && (
                            <span className="ml-0.5 text-destructive">*</span>
                        )}
                    </Label>
                    <Input
                        id={`${prefix}-${key}`}
                        value={String(value[key])}
                        maxLength={key === 'country' ? 2 : undefined}
                        aria-invalid={Boolean(errors[errorKey(key)])}
                        onChange={(event) =>
                            set(
                                key,
                                key === 'country'
                                    ? event.target.value.toUpperCase()
                                    : event.target.value,
                            )
                        }
                    />
                    {errors[errorKey(key)] && (
                        <p className="mt-1 text-xs text-destructive">
                            {errors[errorKey(key)]}
                        </p>
                    )}
                </div>
            ))}
            {showSave && (
                <div className="sm:col-span-2">
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={value.save_address}
                            onChange={(event) =>
                                set('save_address', event.target.checked)
                            }
                        />
                        Save this address to my address book
                    </label>
                    {errors[`${prefix}.save_address`] && (
                        <p className="mt-1 text-xs text-destructive">
                            {errors[`${prefix}.save_address`]}
                        </p>
                    )}
                </div>
            )}
        </div>
    );
}

function AddressCard({
    address,
    selected,
    onSelect,
}: {
    address: Address;
    selected: boolean;
    onSelect: () => void;
}) {
    return (
        <label
            className={`flex cursor-pointer gap-3 rounded-lg border p-3 text-sm transition ${selected ? 'border-primary bg-primary/5' : 'border-border'}`}
        >
            <input
                type="radio"
                name="saved-address"
                checked={selected}
                onChange={onSelect}
                className="mt-1"
            />
            <span>
                <span className="flex flex-wrap items-center gap-2 font-medium">
                    {address.first_name} {address.last_name}
                    {address.label && (
                        <Badge variant="outline">{address.label}</Badge>
                    )}
                </span>
                <span className="mt-1 block text-muted-foreground">
                    {address.line_1}
                    {address.line_2 ? `, ${address.line_2}` : ''},{' '}
                    {address.city}
                    {address.state ? `, ${address.state}` : ''}{' '}
                    {address.postal_code}, {address.country}
                </span>
            </span>
        </label>
    );
}

export default function CheckoutShow({
    addresses,
    shippingMethods,
    paymentMethods,
    coupon,
    quote,
    cart,
    user,
    selectedShippingMethodId,
}: Props) {
    const [shippingMode, setShippingMode] = useState<'saved' | 'new'>(
        addresses.length > 0 ? 'saved' : 'new',
    );
    const [billingMode, setBillingMode] = useState<'saved' | 'new'>(
        addresses.length > 0 ? 'saved' : 'new',
    );
    const defaultAddressId =
        addresses.find((address) => address.is_default_shipping)?.id ??
        addresses[0]?.id ??
        null;
    const defaultBillingId =
        addresses.find((address) => address.is_default_billing)?.id ??
        defaultAddressId;

    const form = useForm({
        shipping_method_id:
            selectedShippingMethodId ?? shippingMethods[0]?.id ?? '',
        payment_method: paymentMethods[0]?.key ?? 'manual',
        customer_note: '',
        shipping_address_id:
            shippingMode === 'saved' && defaultAddressId !== null
                ? defaultAddressId
                : null,
        shipping: emptyAddress(),
        billing_same_as_shipping: true,
        billing_address_id: null as number | null,
        billing: emptyAddress(),
    });

    const couponForm = useForm({ code: '' });
    const errors = form.errors as Record<string, string | undefined>;
    const selectedPayment = paymentMethods.find(
        (method) => method.key === form.data.payment_method,
    );

    const changeShippingMethod = (id: number) => {
        form.setData('shipping_method_id', id);
        router.get(
            '/checkout',
            { shipping_method_id: id },
            {
                only: [
                    'quote',
                    'coupon',
                    'shippingMethods',
                    'selectedShippingMethodId',
                    'cart',
                ],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const selectShippingAddress = (id: number) => {
        form.setData((data) => ({
            ...data,
            shipping_address_id: id,
            shipping: emptyAddress(),
        }));
    };

    const selectNewShipping = () => {
        setShippingMode('new');
        form.setData((data) => ({
            ...data,
            shipping_address_id: null,
            shipping: emptyAddress(),
        }));
    };

    const selectSavedShipping = () => {
        setShippingMode('saved');
        form.setData((data) => ({
            ...data,
            shipping_address_id: defaultAddressId,
        }));
    };

    const selectSavedBilling = (id: number) => {
        form.setData((data) => ({
            ...data,
            billing_address_id: id,
            billing: emptyAddress(),
        }));
    };

    const selectNewBilling = () => {
        setBillingMode('new');
        form.setData((data) => ({
            ...data,
            billing_address_id: null,
            billing: emptyAddress(),
        }));
    };

    const selectSavedBillingMode = () => {
        setBillingMode('saved');
        form.setData((data) => ({
            ...data,
            billing_address_id: defaultBillingId,
        }));
    };

    return (
        <>
            <Head title="Checkout" />
            <div className="mx-auto w-full max-w-7xl">
                <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p className="text-sm font-medium text-muted-foreground">
                            Secure checkout
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">
                            Complete your order
                        </h1>
                    </div>
                    <p className="flex items-center gap-2 text-sm text-muted-foreground">
                        <ShieldCheck className="size-4" />
                        Ordering as {user.email}
                    </p>
                </div>

                <form
                    className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post('/checkout', { preserveScroll: true });
                    }}
                >
                    <div className="space-y-6">
                        <section className="rounded-xl border border-border p-5">
                            <h2 className="text-lg font-semibold">
                                Shipping address
                            </h2>
                            {addresses.length > 0 && (
                                <div className="mt-3 flex gap-2 text-sm">
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant={
                                            shippingMode === 'saved'
                                                ? 'default'
                                                : 'outline'
                                        }
                                        onClick={selectSavedShipping}
                                    >
                                        Saved address
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant={
                                            shippingMode === 'new'
                                                ? 'default'
                                                : 'outline'
                                        }
                                        onClick={selectNewShipping}
                                    >
                                        New address
                                    </Button>
                                </div>
                            )}
                            {shippingMode === 'saved' &&
                            addresses.length > 0 ? (
                                <div className="mt-4 space-y-2">
                                    {addresses.map((address) => (
                                        <AddressCard
                                            key={address.id}
                                            address={address}
                                            selected={
                                                form.data
                                                    .shipping_address_id ===
                                                address.id
                                            }
                                            onSelect={() =>
                                                selectShippingAddress(
                                                    address.id,
                                                )
                                            }
                                        />
                                    ))}
                                    {errors.shipping_address_id && (
                                        <p className="text-xs text-destructive">
                                            {errors.shipping_address_id}
                                        </p>
                                    )}
                                </div>
                            ) : (
                                <div className="mt-4">
                                    <AddressFields
                                        prefix="shipping"
                                        value={form.data.shipping}
                                        onChange={(value) =>
                                            form.setData('shipping', value)
                                        }
                                        errors={errors}
                                        showSave
                                    />
                                </div>
                            )}
                        </section>

                        <section className="rounded-xl border border-border p-5">
                            <h2 className="text-lg font-semibold">
                                Billing address
                            </h2>
                            <label className="mt-3 flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={form.data.billing_same_as_shipping}
                                    onChange={(event) =>
                                        form.setData(
                                            'billing_same_as_shipping',
                                            event.target.checked,
                                        )
                                    }
                                />
                                Same as shipping address
                            </label>
                            {!form.data.billing_same_as_shipping && (
                                <div className="mt-4 space-y-4">
                                    {addresses.length > 0 && (
                                        <div className="flex gap-2 text-sm">
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant={
                                                    billingMode === 'saved'
                                                        ? 'default'
                                                        : 'outline'
                                                }
                                                onClick={selectSavedBillingMode}
                                            >
                                                Saved address
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant={
                                                    billingMode === 'new'
                                                        ? 'default'
                                                        : 'outline'
                                                }
                                                onClick={selectNewBilling}
                                            >
                                                New address
                                            </Button>
                                        </div>
                                    )}
                                    {billingMode === 'saved' &&
                                    addresses.length > 0 ? (
                                        <div className="space-y-2">
                                            {addresses.map((address) => (
                                                <AddressCard
                                                    key={address.id}
                                                    address={address}
                                                    selected={
                                                        form.data
                                                            .billing_address_id ===
                                                        address.id
                                                    }
                                                    onSelect={() =>
                                                        selectSavedBilling(
                                                            address.id,
                                                        )
                                                    }
                                                />
                                            ))}
                                            {errors.billing_address_id && (
                                                <p className="text-xs text-destructive">
                                                    {errors.billing_address_id}
                                                </p>
                                            )}
                                        </div>
                                    ) : (
                                        <AddressFields
                                            prefix="billing"
                                            value={form.data.billing}
                                            onChange={(value) =>
                                                form.setData('billing', value)
                                            }
                                            errors={errors}
                                        />
                                    )}
                                </div>
                            )}
                        </section>

                        <section className="rounded-xl border border-border p-5">
                            <h2 className="flex items-center gap-2 text-lg font-semibold">
                                <Truck className="size-5" /> Shipping method
                            </h2>
                            <div className="mt-4 space-y-2">
                                {shippingMethods.map((method) => (
                                    <label
                                        key={method.id}
                                        className={`flex cursor-pointer items-start gap-3 rounded-lg border p-3 text-sm transition ${form.data.shipping_method_id === method.id ? 'border-primary bg-primary/5' : 'border-border'}`}
                                    >
                                        <input
                                            type="radio"
                                            name="shipping_method"
                                            checked={
                                                form.data.shipping_method_id ===
                                                method.id
                                            }
                                            onChange={() =>
                                                changeShippingMethod(method.id)
                                            }
                                            className="mt-1"
                                        />
                                        <span className="flex flex-1 items-start justify-between gap-3">
                                            <span>
                                                <span className="block font-medium">
                                                    {method.name}
                                                </span>
                                                {method.description && (
                                                    <span className="mt-0.5 block text-muted-foreground">
                                                        {method.description}
                                                    </span>
                                                )}
                                                {method.free_over_formatted && (
                                                    <span className="mt-1 block text-xs text-muted-foreground">
                                                        Free over{' '}
                                                        {
                                                            method.free_over_formatted
                                                        }
                                                    </span>
                                                )}
                                            </span>
                                            <span className="font-semibold whitespace-nowrap">
                                                {method.rate_formatted}
                                            </span>
                                        </span>
                                    </label>
                                ))}
                                {errors.shipping_method_id && (
                                    <p className="text-xs text-destructive">
                                        {errors.shipping_method_id}
                                    </p>
                                )}
                            </div>
                        </section>

                        <section className="rounded-xl border border-border p-5">
                            <h2 className="text-lg font-semibold">Payment</h2>
                            <div className="mt-4 space-y-2">
                                {paymentMethods.map((method) => (
                                    <label
                                        key={method.key}
                                        className={`flex cursor-pointer items-start gap-3 rounded-lg border p-3 text-sm transition ${form.data.payment_method === method.key ? 'border-primary bg-primary/5' : 'border-border'}`}
                                    >
                                        <input
                                            type="radio"
                                            name="payment_method"
                                            checked={
                                                form.data.payment_method ===
                                                method.key
                                            }
                                            onChange={() =>
                                                form.setData(
                                                    'payment_method',
                                                    method.key,
                                                )
                                            }
                                            className="mt-1"
                                        />
                                        <span>
                                            <span className="block font-medium">
                                                {method.name}
                                            </span>
                                            {method.instructions && (
                                                <span className="mt-0.5 block text-muted-foreground">
                                                    {method.instructions}
                                                </span>
                                            )}
                                        </span>
                                    </label>
                                ))}
                                {errors.payment_method && (
                                    <p className="text-xs text-destructive">
                                        {errors.payment_method}
                                    </p>
                                )}
                            </div>
                            <div className="mt-4">
                                <Label htmlFor="customer_note">
                                    Order note (optional)
                                </Label>
                                <textarea
                                    id="customer_note"
                                    rows={3}
                                    maxLength={1000}
                                    value={form.data.customer_note}
                                    onChange={(event) =>
                                        form.setData(
                                            'customer_note',
                                            event.target.value,
                                        )
                                    }
                                    className="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                />
                                {errors.customer_note && (
                                    <p className="mt-1 text-xs text-destructive">
                                        {errors.customer_note}
                                    </p>
                                )}
                            </div>
                        </section>
                    </div>

                    <aside className="space-y-4 lg:sticky lg:top-24 lg:self-start">
                        <div className="rounded-xl border border-border p-5">
                            <h2 className="text-lg font-semibold">
                                Order summary
                            </h2>
                            <ul className="mt-3 space-y-2 text-sm">
                                {cart.items.map((item) => (
                                    <li
                                        key={item.id}
                                        className="flex justify-between gap-3"
                                    >
                                        <span className="text-muted-foreground">
                                            {item.name} × {item.quantity}
                                        </span>
                                        <span className="whitespace-nowrap">
                                            {item.line_total_formatted}
                                        </span>
                                    </li>
                                ))}
                            </ul>

                            <div className="mt-4 border-t border-border pt-4">
                                <div className="flex gap-2">
                                    <Input
                                        value={couponForm.data.code}
                                        onChange={(event) =>
                                            couponForm.setData(
                                                'code',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Coupon code"
                                        aria-label="Coupon code"
                                    />
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={couponForm.processing}
                                        onClick={() =>
                                            couponForm.post(
                                                '/checkout/coupon',
                                                {
                                                    preserveScroll: true,
                                                },
                                            )
                                        }
                                    >
                                        <Tag className="size-4" /> Apply
                                    </Button>
                                </div>
                                {couponForm.errors.code && (
                                    <p className="mt-1 text-xs text-destructive">
                                        {couponForm.errors.code}
                                    </p>
                                )}
                                {coupon && (
                                    <div className="mt-3 flex items-center justify-between gap-2 rounded-lg bg-muted/50 px-3 py-2 text-sm">
                                        <span>
                                            <span className="font-medium">
                                                {coupon.code}
                                            </span>{' '}
                                            applied
                                            {coupon.description
                                                ? ` — ${coupon.description}`
                                                : ''}
                                        </span>
                                        <button
                                            type="button"
                                            className="text-xs text-destructive underline"
                                            onClick={() =>
                                                router.delete(
                                                    '/checkout/coupon',
                                                    {
                                                        preserveScroll: true,
                                                    },
                                                )
                                            }
                                        >
                                            Remove
                                        </button>
                                    </div>
                                )}
                            </div>

                            <dl className="mt-4 space-y-2 border-t border-border pt-4 text-sm">
                                <div className="flex justify-between">
                                    <dt>Subtotal</dt>
                                    <dd>{quote.subtotal_formatted}</dd>
                                </div>
                                {quote.discount_total_cents > 0 && (
                                    <div className="flex justify-between text-success">
                                        <dt>Discount</dt>
                                        <dd>
                                            −{quote.discount_total_formatted}
                                        </dd>
                                    </div>
                                )}
                                <div className="flex justify-between">
                                    <dt>Shipping</dt>
                                    <dd>
                                        {shippingMethods.length === 0
                                            ? 'Select shipping'
                                            : quote.shipping_is_free
                                              ? 'Free'
                                              : quote.shipping_total_formatted}
                                    </dd>
                                </div>
                                {quote.tax_enabled && (
                                    <div className="flex justify-between">
                                        <dt>
                                            Tax
                                            {quote.tax_inclusive
                                                ? ' (included)'
                                                : ''}
                                        </dt>
                                        <dd>{quote.tax_total_formatted}</dd>
                                    </div>
                                )}
                                <div className="flex justify-between border-t border-border pt-3 text-base font-semibold">
                                    <dt>Total</dt>
                                    <dd>{quote.grand_total_formatted}</dd>
                                </div>
                            </dl>

                            <Button
                                type="submit"
                                className="mt-4 w-full"
                                size="lg"
                                disabled={
                                    form.processing ||
                                    shippingMethods.length === 0 ||
                                    paymentMethods.length === 0
                                }
                            >
                                {form.processing && (
                                    <Loader2 className="size-4 animate-spin" />
                                )}
                                Place order
                            </Button>
                            {selectedPayment?.instructions && (
                                <p className="mt-3 text-xs text-muted-foreground">
                                    {selectedPayment.instructions}
                                </p>
                            )}
                            <Button
                                type="button"
                                variant="link"
                                asChild
                                className="mt-2 w-full"
                            >
                                <Link href="/cart">Back to cart</Link>
                            </Button>
                        </div>
                    </aside>
                </form>
            </div>
        </>
    );
}
