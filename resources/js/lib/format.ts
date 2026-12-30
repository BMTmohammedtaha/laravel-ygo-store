export function formatMoney(
    cents: number,
    currency: string,
    locale = 'en-US',
): string {
    return new Intl.NumberFormat(locale.replaceAll('_', '-'), {
        style: 'currency',
        currency,
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(cents / 100);
}

export function formatPercentFromBps(bps: number): string {
    return formatPercent(bps / 100);
}

export function formatPercent(value: number): string {
    return `${value.toLocaleString('en-US', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    })}%`;
}
