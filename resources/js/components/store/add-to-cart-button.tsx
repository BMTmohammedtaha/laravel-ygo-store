import { useForm } from '@inertiajs/react';
import { Loader2, ShoppingCart } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import QuantitySelector from '@/components/store/quantity-selector';
import { useT } from '@/lib/i18n';

export type AddToCartProduct = {
    id: number;
    name?: string;
    stock_quantity: number;
    is_purchasable?: boolean;
};

export type AddToCartButtonProps = {
    product: AddToCartProduct;
    compact?: boolean;
    className?: string;
};

export function AddToCartButton({
    product,
    compact = false,
    className,
}: AddToCartButtonProps) {
    const t = useT();
    const max = Math.max(0, product.stock_quantity);
    const canPurchase = product.is_purchasable ?? product.stock_quantity > 0;
    const [quantity, setQuantity] = useState(1);
    const { setData, post, processing, errors } = useForm({
        product_id: product.id,
        quantity: 1,
    });

    useEffect(() => {
        setData('product_id', product.id);
    }, [product.id, setData]);

    useEffect(() => {
        if (canPurchase && quantity > max) {
            const next = Math.max(1, max);
            setQuantity(next);
            setData('quantity', next);
        }
    }, [canPurchase, max, quantity, setData]);

    const setQuantityValue = (next: number) => {
        setQuantity(next);
        setData('quantity', next);
    };

    const submit = () => {
        if (!canPurchase || processing) {
            return;
        }

        post('/cart/items', {
            preserveScroll: true,
            preserveState: true,
        });
    };

    const errorMessage = errors.product_id || errors.quantity;
    const disabled = processing || !canPurchase || max < 1;
    const statusText = canPurchase
        ? max <= 3
            ? t('store.low_stock', { count: max })
            : t('catalog.quantity_in_stock', { count: max })
        : product.stock_quantity <= 0
          ? t('catalog.out_of_stock')
          : t('store.unavailable');

    return (
        <div className={className}>
            {!compact && canPurchase && (
                <div className="mb-3 flex flex-wrap items-center gap-3">
                    <QuantitySelector
                        value={quantity}
                        max={max}
                        onChange={setQuantityValue}
                        disabled={processing}
                        label={t('common.quantity')}
                    />
                    <span className="text-sm text-muted-foreground">
                        {statusText}
                    </span>
                </div>
            )}
            {!compact && !canPurchase && (
                <p className="mb-3 text-sm text-muted-foreground">
                    {statusText}
                </p>
            )}
            <Button
                type="button"
                className="w-full"
                disabled={disabled}
                onClick={submit}
            >
                {processing ? (
                    <Loader2 className="size-4 animate-spin" />
                ) : (
                    <ShoppingCart className="size-4" />
                )}
                {processing
                    ? t('store.adding')
                    : canPurchase
                      ? t('store.add_to_cart')
                      : statusText}
            </Button>
            {errorMessage && (
                <p className="mt-2 text-sm text-destructive" role="alert">
                    {errorMessage}
                </p>
            )}
        </div>
    );
}

export default AddToCartButton;
