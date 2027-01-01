export function formatMoney(
    cents: number,
    currency: string,
    locale = activeLocale(),
): string {
    return new Intl.NumberFormat(locale.replaceAll('_', '-'), {
        style: 'currency',
        currency,
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(cents / 100);
}

export function formatAmount(amount: number, locale = activeLocale()): string {
    return new Intl.NumberFormat(locale.replaceAll('_', '-'), {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(amount);
}

export function formatPercentFromBps(bps: number): string {
    return formatPercent(bps / 100);
}

export function formatPercent(value: number): string {
    return `${value.toLocaleString(activeLocale(), {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    })}%`;
}

function activeLocale(): string {
    if (typeof document === 'undefined') return 'en-US';
    return document.documentElement.lang || 'en-US';
}
