import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

export type StockStatus = 'in_stock' | 'low_stock' | 'out_of_stock';

export type StockBadgeProps = {
    stock: number;
    threshold?: number | null;
    showQuantity?: boolean;
    className?: string;
};

const statusConfig: Record<
    StockStatus,
    { label: string; tone: string; dot: string }
> = {
    in_stock: {
        label: 'In stock',
        tone: 'border-success/30 bg-success/10 text-success',
        dot: 'bg-success',
    },
    low_stock: {
        label: 'Low stock',
        tone: 'border-warning/30 bg-warning/10 text-warning',
        dot: 'bg-warning',
    },
    out_of_stock: {
        label: 'Out of stock',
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
    const status = getStockStatus(stock, threshold);
    const config = statusConfig[status];

    let label: string = config.label;

    if (showQuantity) {
        if (status === 'low_stock') {
            label = `${config.label} (${stock} left)`;
        } else if (status === 'in_stock') {
            label = `${stock} in stock`;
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
