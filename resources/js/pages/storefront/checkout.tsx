import { Head, Link, router, useForm } from '@inertiajs/react';
import { Loader2, ShieldCheck, Tag, Truck } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/lib/i18n';
import type { CartPayload } from '@/types/cart';
import {
    AddressFields,
    type AddressForm as SharedAddressForm,
    emptyAddressForm,
} from '@/components/address/fields';

type AddressForm = SharedAddressForm;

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
    baladiya_id: number | null;
    wilaya_code: string | null;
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

type ActiveZrQuote = {
    id: string;
    baladiya_id: number;
    delivery_type: string;
};

type ZrDestination = {
    shipping_address_id: number | null;
    baladiya_id: number | null;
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
    zrExpressQuote: ActiveZrQuote | null;
    freeShippingEligible: boolean;
    deliveryDesks: { id: number; name: string; hub_id: string }[];
    selectedDeskId: number | null;
};

const emptyAddress = (): AddressForm => emptyAddressForm();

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
    zrExpressQuote,
    freeShippingEligible,
    deliveryDesks,
    selectedDeskId,
}: Props) {
    const t = useT();
    const [quoteReady, setQuoteReady] = useState(false);
    const [quoteProcessing, setQuoteProcessing] = useState(false);
    const [quoteError, setQuoteError] = useState<string | null>(null);
    const [failedQuoteKey, setFailedQuoteKey] = useState<string | null>(null);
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
        delivery_type: 'home_delivery',
        zr_desk_id: selectedDeskId,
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
    const selectedShippingMethod = shippingMethods.find(
        (method) => method.id === form.data.shipping_method_id,
    );
    useEffect(() => {
        if (
            !shippingMethods.some(
                (method) => method.id === form.data.shipping_method_id,
            )
        ) {
            form.setData(
                'shipping_method_id',
                selectedShippingMethodId ?? shippingMethods[0]?.id ?? '',
            );
        }
    }, [selectedShippingMethodId, shippingMethods]);
    const selectedSavedAddress = addresses.find(
        (address) => address.id === form.data.shipping_address_id,
    );
    const savedDestinationId =
        shippingMode === 'saved' &&
        selectedSavedAddress !== undefined &&
        selectedSavedAddress.baladiya_id !== null
            ? selectedSavedAddress.id
            : null;
    const newDestinationBaladiyaId =
        shippingMode === 'new' && form.data.shipping.baladiya_id
            ? Number(form.data.shipping.baladiya_id)
            : null;
    const zrDestination: ZrDestination | null =
        savedDestinationId !== null
            ? {
                  shipping_address_id: savedDestinationId,
                  baladiya_id: selectedSavedAddress?.baladiya_id ?? null,
              }
            : newDestinationBaladiyaId !== null
              ? {
                    shipping_address_id: null,
                    baladiya_id: newDestinationBaladiyaId,
                }
              : null;
    const destinationKey = zrDestination
        ? zrDestination.shipping_address_id !== null
            ? `address:${zrDestination.shipping_address_id}`
            : `baladiya:${zrDestination.baladiya_id}`
        : null;
    const zrMethodId =
        selectedShippingMethod?.code === 'zr-express'
            ? selectedShippingMethod.id
            : null;
    const quoteKey =
        zrMethodId !== null && destinationKey !== null
            ? `${zrMethodId}:${destinationKey}:${form.data.delivery_type}`
            : null;
    const activeQuoteId = zrExpressQuote?.id ?? null;
    const currentDestinationBaladiyaId = zrDestination?.baladiya_id ?? null;
    const activeQuoteMatchesDestination =
        activeQuoteId !== null &&
        zrMethodId !== null &&
        currentDestinationBaladiyaId !== null &&
        zrExpressQuote?.baladiya_id === currentDestinationBaladiyaId;
    const quoteMatchesDelivery =
        zrExpressQuote?.delivery_type ===
        (form.data.delivery_type === 'stopdesk' ? 'pickup-point' : 'home');

    const resetQuoteState = () => {
        setQuoteReady(false);
        setQuoteError(null);
        setFailedQuoteKey(null);
    };

    const requestZrQuote = useCallback(
        (destination: ZrDestination, key: string) => {
            if (zrMethodId === null) {
                return;
            }

            setQuoteError(null);
            setFailedQuoteKey(null);
            setQuoteProcessing(true);
            let succeeded = false;
            let failed = false;

            router.post(
                '/checkout/zr-express-quote',
                {
                    shipping_method_id: zrMethodId,
                    shipping_address_id: destination.shipping_address_id,
                    baladiya_id: destination.baladiya_id,
                    delivery_type:
                        form.data.delivery_type === 'stopdesk'
                            ? 'pickup-point'
                            : 'home',
                },
                {
                    preserveScroll: true,
                    preserveState: true,
                    onSuccess: () => {
                        succeeded = true;
                        setFailedQuoteKey(null);
                    },
                    onError: (validationErrors) => {
                        failed = true;
                        setFailedQuoteKey(key);
                        setQuoteError(
                            validationErrors.shipping_method_id ??
                                validationErrors['shipping.baladiya_id'] ??
                                t('checkout.could_not_quote'),
                        );
                    },
                    onFinish: () => {
                        setQuoteProcessing(false);
                        if (!succeeded && !failed) {
                            setFailedQuoteKey(key);
                            setQuoteError(t('checkout.could_not_quote'));
                        }
                    },
                },
            );
        },
        [t, zrMethodId, form.data.delivery_type],
    );

    useEffect(() => {
        if (activeQuoteMatchesDestination && quoteMatchesDelivery) {
            setQuoteReady(true);
            setQuoteError(null);
            setFailedQuoteKey(null);
        } else {
            setQuoteReady(false);
        }
    }, [activeQuoteId, activeQuoteMatchesDestination, quoteMatchesDelivery]);

    useEffect(() => {
        if (
            form.data.zr_desk_id !== null &&
            !deliveryDesks.some((desk) => desk.id === form.data.zr_desk_id)
        ) {
            form.setData(
                'zr_desk_id',
                selectedDeskId ?? deliveryDesks[0]?.id ?? null,
            );
        }
    }, [deliveryDesks, selectedDeskId, form.data.zr_desk_id]);

    useEffect(() => {
        if (
            zrMethodId === null ||
            quoteKey === null ||
            selectedShippingMethodId !== zrMethodId ||
            quoteReady ||
            quoteProcessing ||
            failedQuoteKey === quoteKey
        ) {
            return;
        }

        const destination: ZrDestination = {
            shipping_address_id: savedDestinationId,
            baladiya_id:
                savedDestinationId === null ? newDestinationBaladiyaId : null,
        };
        const timeout = window.setTimeout(() => {
            requestZrQuote(destination, quoteKey);
        }, 350);

        return () => window.clearTimeout(timeout);
    }, [
        failedQuoteKey,
        newDestinationBaladiyaId,
        quoteKey,
        quoteProcessing,
        quoteReady,
        requestZrQuote,
        savedDestinationId,
        selectedShippingMethodId,
        zrMethodId,
    ]);

    const changeShippingMethod = (id: number) => {
        resetQuoteState();
        form.setData('shipping_method_id', id);
        router.get(
            '/checkout',
            {
                shipping_method_id: id,
                ...(savedDestinationId !== null
                    ? { shipping_address_id: savedDestinationId }
                    : newDestinationBaladiyaId !== null
                      ? { baladiya_id: newDestinationBaladiyaId }
                      : {}),
            },
            {
                only: [
                    'quote',
                    'coupon',
                    'shippingMethods',
                    'selectedShippingMethodId',
                    'cart',
                    'zrExpressQuote',
                ],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const selectShippingAddress = (id: number) => {
        resetQuoteState();
        form.setData((data) => ({
            ...data,
            shipping_address_id: id,
            shipping: emptyAddress(),
        }));
        router.get(
            '/checkout',
            {
                shipping_address_id: id,
                shipping_method_id: form.data.shipping_method_id,
            },
            {
                only: [
                    'shippingMethods',
                    'selectedShippingMethodId',
                    'quote',
                    'freeShippingEligible',
                    'deliveryDesks',
                    'selectedDeskId',
                ],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const selectNewShipping = () => {
        resetQuoteState();
        setShippingMode('new');
        form.setData((data) => ({
            ...data,
            shipping_address_id: null,
            shipping: emptyAddress(),
        }));
    };

    const selectSavedShipping = () => {
        resetQuoteState();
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
            <Head title={t('checkout.title')} />
            <div className="mx-auto w-full max-w-7xl">
                <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p className="text-sm font-medium text-muted-foreground">
                            {t('checkout.secure')}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">
                            {t('checkout.complete_order')}
                        </h1>
                    </div>
                    <p className="flex items-center gap-2 text-sm text-muted-foreground">
                        <ShieldCheck className="size-4" />
                        {t('checkout.ordering_as', { email: user.email })}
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
                                {t('checkout.shipping_address')}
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
                                        {t('checkout.saved_address')}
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
                                        {t('checkout.new_address')}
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
                                        onChange={(value) => {
                                            resetQuoteState();
                                            const baladiyaChanged =
                                                value.baladiya_id !==
                                                form.data.shipping.baladiya_id;
                                            form.setData('shipping', value);
                                            if (baladiyaChanged)
                                                router.get(
                                                    '/checkout',
                                                    {
                                                        baladiya_id:
                                                            value.baladiya_id,
                                                        shipping_method_id:
                                                            form.data
                                                                .shipping_method_id,
                                                    },
                                                    {
                                                        only: [
                                                            'shippingMethods',
                                                            'selectedShippingMethodId',
                                                            'quote',
                                                            'freeShippingEligible',
                                                            'deliveryDesks',
                                                            'selectedDeskId',
                                                        ],
                                                        preserveState: true,
                                                        preserveScroll: true,
                                                        replace: true,
                                                    },
                                                );
                                        }}
                                        errors={errors}
                                        showSave
                                    />
                                </div>
                            )}
                        </section>

                        <section className="rounded-xl border border-border p-5">
                            <h2 className="text-lg font-semibold">
                                Delivery type
                            </h2>
                            <div className="mt-3 flex gap-2">
                                <Button
                                    type="button"
                                    variant={
                                        form.data.delivery_type ===
                                        'home_delivery'
                                            ? 'default'
                                            : 'outline'
                                    }
                                    onClick={() =>
                                        form.setData((data) => ({
                                            ...data,
                                            delivery_type: 'home_delivery',
                                            zr_desk_id: null,
                                        }))
                                    }
                                >
                                    Home delivery
                                </Button>
                                <Button
                                    type="button"
                                    variant={
                                        form.data.delivery_type === 'stopdesk'
                                            ? 'default'
                                            : 'outline'
                                    }
                                    disabled={
                                        deliveryDesks.length === 0 ||
                                        selectedShippingMethod?.code !==
                                            'zr-express'
                                    }
                                    onClick={() =>
                                        form.setData((data) => ({
                                            ...data,
                                            delivery_type: 'stopdesk',
                                            zr_desk_id:
                                                selectedDeskId ??
                                                deliveryDesks[0]?.id ??
                                                null,
                                        }))
                                    }
                                >
                                    ZR stop desk
                                </Button>
                            </div>
                            {form.data.delivery_type === 'stopdesk' && (
                                <div className="mt-3">
                                    <Label htmlFor="zr_desk_id">
                                        Pickup point
                                    </Label>
                                    <select
                                        id="zr_desk_id"
                                        className="mt-1 h-10 w-full rounded-md border bg-background px-3 text-sm"
                                        value={form.data.zr_desk_id ?? ''}
                                        onChange={(event) =>
                                            form.setData(
                                                'zr_desk_id',
                                                event.target.value
                                                    ? Number(event.target.value)
                                                    : null,
                                            )
                                        }
                                    >
                                        {deliveryDesks.map((desk) => (
                                            <option
                                                key={desk.id}
                                                value={desk.id}
                                            >
                                                {desk.name}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.zr_desk_id && (
                                        <p className="mt-1 text-xs text-destructive">
                                            {errors.zr_desk_id}
                                        </p>
                                    )}
                                </div>
                            )}
                            {deliveryDesks.length === 0 && (
                                <p className="mt-2 text-xs text-muted-foreground">
                                    Stop desk delivery is not available for this
                                    destination.
                                </p>
                            )}
                            {freeShippingEligible && (
                                <p className="mt-2 text-xs text-muted-foreground">
                                    Free shipping is available for this wilaya.
                                </p>
                            )}
                        </section>

                        <section className="rounded-xl border border-border p-5">
                            <h2 className="text-lg font-semibold">
                                {t('checkout.billing_address')}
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
                                {t('checkout.same_shipping')}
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
                                                {t('checkout.saved_address')}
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
                                                {t('checkout.new_address')}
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
                                <Truck className="size-5" />{' '}
                                {t('checkout.shipping_method')}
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
                                                        {t(
                                                            'checkout.free_over',
                                                        )}{' '}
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
                                {selectedShippingMethod?.code ===
                                    'zr-express' && (
                                    <div className="rounded-lg border border-border p-3 text-sm">
                                        <p className="text-muted-foreground">
                                            {t('checkout.zr_quote_description')}
                                        </p>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="mt-3"
                                            disabled={
                                                quoteProcessing ||
                                                zrDestination === null
                                            }
                                            onClick={() => {
                                                if (
                                                    zrDestination !== null &&
                                                    quoteKey !== null
                                                ) {
                                                    requestZrQuote(
                                                        zrDestination,
                                                        quoteKey,
                                                    );
                                                }
                                            }}
                                        >
                                            {quoteProcessing && (
                                                <Loader2 className="size-4 animate-spin" />
                                            )}
                                            {quoteProcessing
                                                ? t('checkout.calculating_zr')
                                                : quoteReady
                                                  ? t('checkout.recalculate_zr')
                                                  : t('checkout.calculate_zr')}
                                        </Button>
                                        {!quoteReady && !quoteProcessing && (
                                            <p className="mt-2 text-xs text-muted-foreground">
                                                {zrDestination === null
                                                    ? t(
                                                          'checkout.choose_algeria_address',
                                                      )
                                                    : t(
                                                          'checkout.zr_auto_retry',
                                                      )}
                                            </p>
                                        )}
                                        {errors['shipping.baladiya_id'] && (
                                            <p className="mt-2 text-xs text-destructive">
                                                {errors['shipping.baladiya_id']}
                                            </p>
                                        )}
                                        {quoteError && (
                                            <p className="mt-2 text-xs text-destructive">
                                                {quoteError}
                                            </p>
                                        )}
                                    </div>
                                )}
                            </div>
                        </section>

                        <section className="rounded-xl border border-border p-5">
                            <h2 className="text-lg font-semibold">
                                {t('checkout.payment')}
                            </h2>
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
                                    {t('checkout.order_note')}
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
                                {t('checkout.order_summary')}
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
                                        placeholder={t('checkout.coupon_code')}
                                        aria-label={t('checkout.coupon_code')}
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
                                        <Tag className="size-4" />{' '}
                                        {t('checkout.apply')}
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
                                            {t('checkout.coupon_applied')}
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
                                            {t('common.remove')}
                                        </button>
                                    </div>
                                )}
                            </div>

                            <dl className="mt-4 space-y-2 border-t border-border pt-4 text-sm">
                                <div className="flex justify-between">
                                    <dt>{t('checkout.subtotal')}</dt>
                                    <dd>{quote.subtotal_formatted}</dd>
                                </div>
                                {quote.discount_total_cents > 0 && (
                                    <div className="flex justify-between text-success">
                                        <dt>{t('checkout.discount')}</dt>
                                        <dd>
                                            −{quote.discount_total_formatted}
                                        </dd>
                                    </div>
                                )}
                                <div className="flex justify-between">
                                    <dt>{t('checkout.shipping')}</dt>
                                    <dd>
                                        {shippingMethods.length === 0
                                            ? t('checkout.choose_shipping')
                                            : selectedShippingMethod?.code ===
                                                    'zr-express' && !quoteReady
                                              ? t('checkout.calculate_shipping')
                                              : quote.shipping_is_free
                                                ? t('checkout.free')
                                                : quote.shipping_total_formatted}
                                    </dd>
                                </div>
                                {quote.tax_enabled && (
                                    <div className="flex justify-between">
                                        <dt>
                                            {t('checkout.tax')}
                                            {quote.tax_inclusive
                                                ? ` ${t('checkout.included')}`
                                                : ''}
                                        </dt>
                                        <dd>{quote.tax_total_formatted}</dd>
                                    </div>
                                )}
                                <div className="flex justify-between border-t border-border pt-3 text-base font-semibold">
                                    <dt>{t('checkout.total')}</dt>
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
                                    paymentMethods.length === 0 ||
                                    (selectedShippingMethod?.code ===
                                        'zr-express' &&
                                        !quoteReady)
                                }
                            >
                                {form.processing && (
                                    <Loader2 className="size-4 animate-spin" />
                                )}
                                {t('checkout.place_order')}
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
                                <Link href="/cart">
                                    {t('checkout.back_to_cart')}
                                </Link>
                            </Button>
                        </div>
                    </aside>
                </form>
            </div>
        </>
    );
}
