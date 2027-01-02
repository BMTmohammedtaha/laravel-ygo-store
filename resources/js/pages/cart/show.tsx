import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Info,
    Loader2,
    ShieldCheck,
    ShoppingCart,
    Trash2,
    TriangleAlert,
} from 'lucide-react';
import { useState } from 'react';
import EmptyState from '@/components/store/empty-state';
import QuantitySelector from '@/components/store/quantity-selector';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatAmount } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { CartItem, CartPayload } from '@/types/cart';

type Props = {
    cart: CartPayload;
};

export default function CartShow({ cart }: Props) {
    const { auth } = usePage().props;
    const t = useT();
    const [clearing, setClearing] = useState(false);
    const hasItems = cart.items.length > 0;
    const checkoutBlocked = cart.has_blocking_issues;

    const clearCart = () => {
        if (clearing) {
            return;
        }

        setClearing(true);
        router.delete('/cart', {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => setClearing(false),
        });
    };

    return (
        <>
            <Head title={t('cart.title')} />
            <div className="mx-auto w-full max-w-6xl">
                <header className="mb-6 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                            {t('cart.title')}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {t('public.items_count', {
                                count: cart.item_count,
                            })}
                        </p>
                    </div>
                    {hasItems && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            className="text-muted-foreground hover:text-destructive"
                            disabled={clearing}
                            onClick={clearCart}
                        >
                            {clearing ? (
                                <Loader2 className="size-4 animate-spin" />
                            ) : (
                                <Trash2 className="size-4" aria-hidden="true" />
                            )}
                            {t('cart.clear')}
                        </Button>
                    )}
                </header>

                {!auth.user && hasItems && (
                    <div className="mb-5 flex items-start gap-3 rounded-xl border border-border bg-muted/40 px-4 py-3 text-sm text-muted-foreground">
                        <Info
                            className="mt-0.5 size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <p>
                            {t('cart.saved_on_device')}{' '}
                            <Link
                                href="/login"
                                className="font-medium text-foreground underline underline-offset-4 hover:text-primary"
                            >
                                {t('nav.sign_in')}
                            </Link>{' '}
                            {t('cart.keep_across_devices')}
                        </p>
                    </div>
                )}

                {hasItems && checkoutBlocked && (
                    <div
                        className="mb-5 flex items-start gap-3 rounded-xl border border-warning/40 bg-warning/10 px-4 py-3 text-sm text-warning-foreground"
                        role="status"
                    >
                        <TriangleAlert
                            className="mt-0.5 size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <p>{t('cart.blocking_issues')}</p>
                    </div>
                )}

                {!hasItems ? (
                    <EmptyState
                        icon={ShoppingCart}
                        title={t('cart.empty_title')}
                        description={t('cart.empty_description')}
                        action={
                            <div className="flex flex-wrap justify-center gap-2">
                                <Button asChild>
                                    <Link href="/products">
                                        {t('store.all_products')}
                                    </Link>
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href="/singles">
                                        {t('cart.browse_singles')}
                                    </Link>
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href="/sealed">
                                        {t('cart.shop_sealed')}
                                    </Link>
                                </Button>
                            </div>
                        }
                    />
                ) : (
                    <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px] lg:items-start lg:gap-8">
                        <section
                            aria-label={t('cart.title')}
                            className="min-w-0"
                        >
                            <div className="overflow-hidden rounded-xl border border-border bg-card">
                                <ul className="divide-y divide-border">
                                    {cart.items.map((item) => (
                                        <CartLine key={item.id} item={item} />
                                    ))}
                                </ul>
                            </div>
                        </section>

                        <aside
                            aria-labelledby="cart-summary-heading"
                            className="lg:sticky lg:top-24"
                        >
                            <div className="rounded-xl border border-border bg-card p-5 shadow-sm">
                                <h2
                                    id="cart-summary-heading"
                                    className="text-base font-semibold"
                                >
                                    {t('checkout.order_summary')}
                                </h2>

                                <dl className="mt-4 flex items-center justify-between gap-4 text-base">
                                    <dt className="font-medium">
                                        {t('cart.subtotal')}
                                    </dt>
                                    <dd className="font-semibold">
                                        {cart.subtotal_formatted}
                                    </dd>
                                </dl>
                                <p className="mt-2 text-xs text-muted-foreground">
                                    {t('cart.tax_shipping_later')}
                                </p>

                                {checkoutBlocked ? (
                                    <>
                                        <Button
                                            type="button"
                                            size="lg"
                                            className="mt-4 w-full"
                                            disabled
                                            aria-describedby="cart-checkout-blocked"
                                        >
                                            {t('cart.checkout')}
                                            <ArrowRight
                                                className="size-4"
                                                aria-hidden="true"
                                            />
                                        </Button>
                                        <p
                                            id="cart-checkout-blocked"
                                            className="mt-2 text-xs text-destructive"
                                        >
                                            {t('cart.checkout_blocked')}
                                        </p>
                                    </>
                                ) : (
                                    <Button
                                        asChild
                                        size="lg"
                                        className="mt-4 w-full"
                                    >
                                        <Link href="/checkout">
                                            {t('cart.checkout')}
                                            <ArrowRight
                                                className="size-4"
                                                aria-hidden="true"
                                            />
                                        </Link>
                                    </Button>
                                )}

                                {!auth.user && (
                                    <p className="mt-2 text-center text-xs text-muted-foreground">
                                        {t('cart.checkout_sign_in_hint')}
                                    </p>
                                )}

                                <p className="mt-3 flex items-center justify-center gap-1.5 text-xs text-muted-foreground">
                                    <ShieldCheck
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />
                                    {t('checkout.secure')}
                                </p>
                            </div>

                            <p className="mt-4 text-center">
                                <Link
                                    href="/products"
                                    className="text-sm font-medium text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                                >
                                    {t('nav.continue_shopping')}
                                </Link>
                            </p>
                        </aside>
                    </div>
                )}
            </div>
        </>
    );
}

function CartLine({ item }: { item: CartItem }) {
    const t = useT();
    const { data, setData, patch, processing, errors } = useForm({
        quantity: item.quantity,
    });
    const [removing, setRemoving] = useState(false);
    const unavailable = item.availability === 'unavailable';
    const updateDisabled = processing || unavailable || item.max_quantity < 1;

    const updateQuantity = (quantity: number) => {
        if (quantity === item.quantity || updateDisabled) {
            return;
        }

        setData('quantity', quantity);
        patch(`/cart/items/${item.id}`, {
            preserveScroll: true,
            preserveState: true,
            onError: () => setData('quantity', item.quantity),
        });
    };

    const remove = () => {
        if (removing) {
            return;
        }

        setRemoving(true);
        router.delete(`/cart/items/${item.id}`, {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => setRemoving(false),
        });
    };

    const productLabel = (
        <div className="min-w-0">
            <span className="line-clamp-2 font-medium">{item.name}</span>
            {item.badges.length > 0 && (
                <div className="mt-1.5 flex flex-wrap gap-1">
                    {item.badges.map((badge) => (
                        <Badge key={badge} variant="outline">
                            {badge.replaceAll('_', ' ')}
                        </Badge>
                    ))}
                </div>
            )}
        </div>
    );

    return (
        <li className={cn('p-4 sm:p-5', unavailable && 'bg-muted/20')}>
            <div className="flex items-start gap-4">
                <div className="size-20 shrink-0 overflow-hidden rounded-lg border border-border bg-muted sm:size-24">
                    {item.image_path ? (
                        <img
                            src={`/storage/${item.image_path}`}
                            alt={item.image_alt ?? item.name}
                            className="size-full object-cover"
                        />
                    ) : (
                        <div className="flex size-full items-center justify-center px-1 text-center text-[10px] text-muted-foreground">
                            {t('public.no_image')}
                        </div>
                    )}
                </div>

                <div className="min-w-0 flex-1">
                    <div className="flex items-start justify-between gap-3">
                        <div className="min-w-0 flex-1">
                            {item.url ? (
                                <Link
                                    href={item.url}
                                    className="hover:underline"
                                >
                                    {productLabel}
                                </Link>
                            ) : (
                                productLabel
                            )}
                        </div>

                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="size-8 shrink-0 text-muted-foreground hover:text-destructive"
                            aria-label={t('cart.remove_item', {
                                name: item.name,
                            })}
                            title={t('cart.remove_item', { name: item.name })}
                            disabled={removing}
                            onClick={remove}
                        >
                            {removing ? (
                                <Loader2 className="size-4 animate-spin" />
                            ) : (
                                <Trash2 className="size-4" aria-hidden="true" />
                            )}
                        </Button>
                    </div>

                    {item.availability_message && (
                        <p
                            className="mt-1.5 text-xs text-destructive"
                            role="status"
                        >
                            {item.availability_message}
                        </p>
                    )}
                    {item.price_changed && (
                        <p
                            className="mt-1.5 text-xs text-warning-foreground"
                            role="status"
                        >
                            {t('cart.price_changed_from')}{' '}
                            {item.previous_price_formatted ??
                                `DA ${formatAmount((item.previous_price_cents ?? 0) / 100)}`}{' '}
                            {t('cart.price_changed_to', {
                                total: item.unit_price_formatted,
                            })}
                        </p>
                    )}
                    {errors.quantity && (
                        <p
                            className="mt-1.5 text-xs text-destructive"
                            role="alert"
                        >
                            {errors.quantity}
                        </p>
                    )}

                    <div className="mt-4 flex flex-wrap items-end justify-between gap-x-4 gap-y-3">
                        <div className="flex flex-col gap-1.5">
                            <span className="text-xs text-muted-foreground">
                                {t('cart.unit_price')}:{' '}
                                {item.unit_price_formatted}
                            </span>
                            <QuantitySelector
                                value={data.quantity}
                                max={item.max_quantity}
                                onChange={updateQuantity}
                                disabled={updateDisabled}
                                size="sm"
                                label={t('cart.quantity_for', {
                                    name: item.name,
                                })}
                            />
                        </div>

                        <div className="text-right">
                            <span className="block text-xs text-muted-foreground">
                                {t('cart.line_total')}
                            </span>
                            <span className="text-base font-semibold whitespace-nowrap">
                                {item.line_total_formatted}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </li>
    );
}
