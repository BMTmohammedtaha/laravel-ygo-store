import { Link } from '@inertiajs/react';
import { ShoppingCart } from 'lucide-react';
import { useCart } from '@/hooks/use-cart';
import { cn } from '@/lib/utils';
import { useT } from '@/lib/i18n';

export function CartHeaderLink({ className }: { className?: string }) {
    const { count } = useCart();
    const t = useT();
    const label = t('cart.header_label', { count });

    return (
        <Link
            href="/cart"
            aria-label={label}
            className={cn(
                'relative inline-flex size-9 items-center justify-center rounded-md transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                className,
            )}
        >
            <ShoppingCart className="size-5" aria-hidden="true" />
            <span
                aria-live="polite"
                aria-atomic="true"
                className={cn(
                    'absolute -top-1 -right-1 flex min-w-5 items-center justify-center rounded-full bg-primary px-1 text-[10px] leading-5 font-semibold text-primary-foreground',
                    count === 0 && 'sr-only',
                )}
            >
                {count > 99 ? '99+' : count}
            </span>
        </Link>
    );
}

export default CartHeaderLink;
