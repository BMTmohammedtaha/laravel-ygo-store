import { Minus, Plus } from 'lucide-react';
import { useEffect, useId, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { useT } from '@/lib/i18n';

export type QuantitySelectorProps = {
    value: number;
    min?: number;
    max: number;
    onChange: (value: number) => void;
    disabled?: boolean;
    size?: 'sm' | 'md';
    label?: string;
    className?: string;
};

export function QuantitySelector({
    value,
    min = 1,
    max,
    onChange,
    disabled = false,
    size = 'md',
    label,
    className,
}: QuantitySelectorProps) {
    const t = useT();
    const accessibleLabel = label ?? t('common.quantity');
    const inputId = useId();
    const [inputValue, setInputValue] = useState(String(value));
    const isDisabled = disabled || max < min;

    useEffect(() => {
        setInputValue(String(value));
    }, [value]);

    const clamp = (next: number) =>
        Math.min(max, Math.max(min, Math.floor(next)));

    const commit = (raw: string) => {
        const parsed = Number(raw);

        if (!Number.isFinite(parsed) || raw.trim() === '') {
            setInputValue(String(value));
            return;
        }

        const next = clamp(parsed);
        setInputValue(String(next));

        if (next !== value) {
            onChange(next);
        }
    };

    const buttonSize = size === 'sm' ? 'size-8' : 'size-9';
    const inputWidth = size === 'sm' ? 'w-10' : 'w-12';

    return (
        <div
            className={cn('inline-flex items-center gap-1', className)}
            role="group"
            aria-label={accessibleLabel}
        >
            <Button
                type="button"
                variant="outline"
                size="icon"
                className={buttonSize}
                aria-label={t('common.decrease_quantity')}
                disabled={isDisabled || value <= min}
                onClick={() => onChange(clamp(value - 1))}
            >
                <Minus className="size-3.5" />
            </Button>
            <label htmlFor={inputId} className="sr-only">
                {accessibleLabel}
            </label>
            <Input
                id={inputId}
                type="number"
                inputMode="numeric"
                min={min}
                max={max}
                value={inputValue}
                disabled={isDisabled}
                aria-label={accessibleLabel}
                className={cn(
                    inputWidth,
                    'h-9 [appearance:textfield] px-1 text-center [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none',
                )}
                onChange={(event) => {
                    const raw = event.target.value;
                    setInputValue(raw);
                    const parsed = Number(raw);

                    if (
                        raw.trim() !== '' &&
                        Number.isFinite(parsed) &&
                        parsed >= min &&
                        parsed <= max
                    ) {
                        onChange(Math.floor(parsed));
                    }
                }}
                onBlur={(event) => commit(event.target.value)}
                onKeyDown={(event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        commit(inputValue);
                    }
                }}
            />
            <Button
                type="button"
                variant="outline"
                size="icon"
                className={buttonSize}
                aria-label={t('common.increase_quantity')}
                disabled={isDisabled || value >= max}
                onClick={() => onChange(clamp(value + 1))}
            >
                <Plus className="size-3.5" />
            </Button>
        </div>
    );
}

export default QuantitySelector;
