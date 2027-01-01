import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import { useT } from '@/lib/i18n';

export type StockStatus = 'in_stock' | 'low_stock' | 'out_of_stock';

export type StockBadgeProps = {
    stock: number;
    threshold?: number | null;
    showQuantity?: boolean;
    className?: string;
};

const statusConfig: Record<StockStatus, { tone: string; dot: string }> = {
    in_stock: {
        tone: 'border-success/30 bg-success/10 text-success',
        dot: 'bg-success',
    },
    low_stock: {
        tone: 'border-warning/30 bg-warning/10 text-warning',
        dot: 'bg-warning',
    },
    out_of_stock: {
        tone: 'border-danger/30 bg-danger/10 text-danger',
        dot: 'bg-danger',
    },
};

export function getStockStatus(
    stock: number,
    threshold: number | null = 3,
): StockStatus {
    if (stock <= 0) {
        return 'out_of_stock';
    }

    if (threshold !== null && stock <= threshold) {
        return 'low_stock';
    }

    return 'in_stock';
}

export function StockBadge({
    stock,
    threshold = 3,
    showQuantity = false,
    className,
}: StockBadgeProps) {
    const t = useT();
    const status = getStockStatus(stock, threshold);
    const config = statusConfig[status];
    let label =
        status === 'in_stock'
            ? t('catalog.in_stock')
            : status === 'low_stock'
              ? t('store.low_stock_short')
              : t('catalog.out_of_stock');

    if (showQuantity) {
        if (status === 'low_stock') {
            label = t('store.low_stock', { count: stock });
        } else if (status === 'in_stock') {
            label = t('catalog.quantity_in_stock', { count: stock });
        }
    }

    return (
        <Badge
            variant="outline"
            data-status={status}
            className={cn('gap-1.5', config.tone, className)}
        >
            <span
                aria-hidden="true"
                className={cn('size-1.5 rounded-full', config.dot)}
            />
            {label}
        </Badge>
    );
}

export default StockBadge;
