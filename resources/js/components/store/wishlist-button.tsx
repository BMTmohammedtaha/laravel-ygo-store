import { router } from '@inertiajs/react';
import { Heart, Loader2 } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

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
                    ? `Remove ${product.name ?? 'product'} from wishlist`
                    : `Add ${product.name ?? 'product'} to wishlist`
            }
            disabled={processing}
            onClick={toggle}
        >
            {processing ? (
                <Loader2 className="size-4 animate-spin" />
            ) : (
                <Heart className={cn('size-4', wishlisted && 'fill-current')} />
            )}
            {wishlisted ? 'In wishlist' : 'Add to wishlist'}
        </Button>
    );
}

export default WishlistButton;
