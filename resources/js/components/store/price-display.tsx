import { formatMoney } from '@/lib/format';
import { cn } from '@/lib/utils';
import { useT } from '@/lib/i18n';

export type PriceDisplayProps = {
    priceCents: number;
    originalPriceCents?: number | null;
    currency: string;
    size?: 'sm' | 'md' | 'lg';
    locale?: string;
    className?: string;
};

const sizeClasses = {
    sm: { price: 'text-sm font-semibold', original: 'text-xs' },
    md: { price: 'text-base font-semibold', original: 'text-sm' },
    lg: { price: 'text-2xl font-bold', original: 'text-sm' },
} as const;

export function PriceDisplay({
    priceCents,
    originalPriceCents,
    currency,
    size = 'md',
    locale = 'en-US',
    className,
}: PriceDisplayProps) {
    const t = useT();
    const hasDiscount =
        originalPriceCents != null && originalPriceCents > priceCents;
    const classes = sizeClasses[size];

    return (
        <span
            className={cn(
                'inline-flex flex-wrap items-baseline gap-2',
                className,
            )}
        >
            <span className={cn('text-foreground', classes.price)}>
                {formatMoney(priceCents, currency, locale)}
            </span>
            {hasDiscount && (
                <>
                    <span className="sr-only">
                        {t('public.original_price')}
                    </span>
                    <span
                        className={cn(
                            'text-muted-foreground line-through',
                            classes.original,
                        )}
                    >
                        {formatMoney(
                            originalPriceCents ?? priceCents,
                            currency,
                            locale,
                        )}
                    </span>
                </>
            )}
        </span>
    );
}

export default PriceDisplay;
