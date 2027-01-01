import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Loader2, ShoppingCart, Trash2 } from 'lucide-react';
import { useState } from 'react';
import EmptyState from '@/components/store/empty-state';
import QuantitySelector from '@/components/store/quantity-selector';
import { formatAmount } from '@/lib/format';
import { useT } from '@/lib/i18n';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { CartItem, CartPayload } from '@/types/cart';

type Props = {
    cart: CartPayload;
};

export default function CartShow({ cart }: Props) {
    const { auth } = usePage().props;
    const t = useT();
    const [clearing, setClearing] = useState(false);
    const hasItems = cart.items.length > 0;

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
            <div className="mx-auto w-full max-w-5xl">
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
                            disabled={clearing}
                            onClick={clearCart}
                        >
                            {clearing && (
                                <Loader2 className="size-4 animate-spin" />
                            )}
                            {t('cart.clear')}
                        </Button>
                    )}
                </header>

                {!auth.user && hasItems && (
                    <div className="mb-5 rounded-lg border border-border bg-muted/40 px-4 py-3 text-sm text-muted-foreground">
                        {t('cart.saved_on_device')}{' '}
                        <Link
                            href="/login"
                            className="font-medium text-foreground underline underline-offset-4"
                        >
                            {t('nav.sign_in')}
                        </Link>{' '}
                        {t('cart.keep_across_devices')}
                    </div>
                )}

                {hasItems && cart.has_blocking_issues && (
                    <div
                        className="mb-5 rounded-lg border border-warning/40 bg-warning/10 px-4 py-3 text-sm text-warning-foreground"
                        role="status"
                    >
                        {t('cart.blocking_issues')}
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
                    <>
                        <div className="overflow-x-auto rounded-xl border border-border">
                            <table className="w-full min-w-[680px] text-left text-sm">
                                <caption className="sr-only">
                                    {t('cart.title')}
                                </caption>
                                <thead className="border-b border-border bg-muted/40 text-xs tracking-wide text-muted-foreground uppercase">
                                    <tr>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            {t('public.products')}
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 text-right font-medium"
                                        >
                                            {t('cart.unit_price')}
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 text-center font-medium"
                                        >
                                            {t('common.quantity')}
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 text-right font-medium"
                                        >
                                            {t('cart.line_total')}
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-3 text-right font-medium"
                                        >
                                            <span className="sr-only">
                                                {t('common.actions')}
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {cart.items.map((item) => (
                                        <CartLine key={item.id} item={item} />
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="mt-6 flex flex-col items-end gap-1 border-t border-border pt-5">
                            <div className="flex w-full max-w-xs items-center justify-between gap-6 text-base">
                                <span className="font-medium">
                                    {t('cart.subtotal')}
                                </span>
                                <span className="font-semibold">
                                    {cart.subtotal_formatted}
                                </span>
                            </div>
                            <p className="w-full max-w-xs text-right text-xs text-muted-foreground">
                                {t('public.items_count', {
                                    count: cart.item_count,
                                })}{' '}
                                · {t('cart.tax_shipping_later')}
                            </p>
                        </div>
                    </>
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
    const updateDisabled =
        processing ||
        item.availability === 'unavailable' ||
        item.max_quantity < 1;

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
        <>
            <span className="line-clamp-2 font-medium">{item.name}</span>
            {item.badges.length > 0 && (
                <span className="mt-1 flex flex-wrap gap-1">
                    {item.badges.map((badge) => (
                        <Badge key={badge} variant="outline">
                            {badge.replaceAll('_', ' ')}
                        </Badge>
                    ))}
                </span>
            )}
        </>
    );

    return (
        <tr
            className={
                item.availability === 'unavailable'
                    ? 'bg-muted/20 align-top'
                    : 'align-top'
            }
        >
            <td className="px-4 py-4">
                <div className="flex gap-3">
                    <div className="size-16 shrink-0 overflow-hidden rounded-lg border bg-muted">
                        {item.image_path ? (
                            <img
                                src={`/storage/${item.image_path}`}
                                alt={item.image_alt ?? item.name}
                                className="size-full object-cover"
                            />
                        ) : (
                            <div className="flex size-full items-center justify-center text-[10px] text-muted-foreground">
                                {t('public.no_image')}
                            </div>
                        )}
                    </div>
                    <div className="min-w-0">
                        {item.url ? (
                            <Link href={item.url} className="hover:underline">
                                {productLabel}
                            </Link>
                        ) : (
                            productLabel
                        )}
                        {item.availability_message && (
                            <p
                                className="mt-1 text-xs text-destructive"
                                role="status"
                            >
                                {item.availability_message}
                            </p>
                        )}
                        {item.price_changed && (
                            <p
                                className="mt-1 text-xs text-warning-foreground"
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
                                className="mt-1 text-xs text-destructive"
                                role="alert"
                            >
                                {errors.quantity}
                            </p>
                        )}
                    </div>
                </div>
            </td>
            <td className="px-4 py-4 text-right whitespace-nowrap">
                {item.unit_price_formatted}
            </td>
            <td className="px-4 py-4">
                <div className="flex flex-col items-center gap-1">
                    <QuantitySelector
                        value={data.quantity}
                        max={item.max_quantity}
                        onChange={updateQuantity}
                        disabled={updateDisabled}
                        size="sm"
                        label={t('cart.quantity_for', { name: item.name })}
                    />
                </div>
            </td>
            <td className="px-4 py-4 text-right font-medium whitespace-nowrap">
                {item.line_total_formatted}
            </td>
            <td className="px-4 py-4 text-right">
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    className="text-destructive hover:text-destructive"
                    aria-label={t('cart.remove_item', { name: item.name })}
                    disabled={removing}
                    onClick={remove}
                >
                    {removing ? (
                        <Loader2 className="size-4 animate-spin" />
                    ) : (
                        <Trash2 className="size-4" />
                    )}
                    {t('common.remove')}
                </Button>
            </td>
        </tr>
    );
}
