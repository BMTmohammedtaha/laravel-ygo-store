import { router } from '@inertiajs/react';
import { Heart, Loader2 } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { useT } from '@/lib/i18n';

export type WishlistButtonProps = {
    product: {
        ulid: string;
        name?: string;
    };
    wishlisted: boolean;
    className?: string;
};

export function WishlistButton({
    product,
    wishlisted,
    className,
}: WishlistButtonProps) {
    const t = useT();
    const [processing, setProcessing] = useState(false);
    const url = `/account/wishlist/${product.ulid}`;

    const toggle = () => {
        if (processing) {
            return;
        }

        setProcessing(true);

        const options = {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => setProcessing(false),
        };

        if (wishlisted) {
            router.delete(url, options);
        } else {
            router.post(url, {}, options);
        }
    };

    return (
        <Button
            type="button"
            variant={wishlisted ? 'secondary' : 'outline'}
            className={cn('w-full sm:w-auto', className)}
            aria-pressed={wishlisted}
            aria-label={
                wishlisted
                    ? t('store.remove_from_wishlist', {
                          name: product.name ?? t('public.products'),
                      })
                    : t('store.add_to_wishlist', {
                          name: product.name ?? t('public.products'),
                      })
            }
            disabled={processing}
            onClick={toggle}
        >
            {processing ? (
                <Loader2 className="size-4 animate-spin" />
            ) : (
                <Heart className={cn('size-4', wishlisted && 'fill-current')} />
            )}
            {wishlisted
                ? t('store.in_wishlist')
                : t('store.add_to_wishlist_short')}
        </Button>
    );
}

export default WishlistButton;
