export type SalesPoint = {
    date: string;
    orders_count: number;
    net_revenue_cents: number;
    net_revenue_formatted: string;
};

export function ReportBarChart({
    series,
    label = 'Daily net revenue',
}: {
    series: SalesPoint[];
    label?: string;
}) {
    const maxRevenue = Math.max(
        1,
        ...series.map((point) => Math.max(0, point.net_revenue_cents)),
    );

    if (series.length === 0) {
        return (
            <p className="py-8 text-center text-sm text-muted-foreground">
                No data for the selected period.
            </p>
        );
    }

    return (
        <figure aria-label={label} className="space-y-3">
            <figcaption className="flex items-center justify-between text-xs text-muted-foreground">
                <span>{label}</span>
                <span>
                    {series[0]?.date} – {series[series.length - 1]?.date}
                </span>
            </figcaption>
            <div className="overflow-x-auto pb-2">
                <div
                    className="flex h-44 min-w-[320px] items-end gap-1 rounded-md border bg-muted/20 px-2 pt-4 pb-2"
                    role="img"
                    aria-label={`${label} bar chart across ${series.length} days`}
                >
                    {series.map((point) => {
                        const heightPct =
                            point.net_revenue_cents > 0
                                ? Math.max(
                                      4,
                                      Math.round(
                                          (point.net_revenue_cents /
                                              maxRevenue) *
                                              100,
                                      ),
                                  )
                                : 0;

                        return (
                            <div
                                key={point.date}
                                className="group flex h-full flex-1 flex-col items-center justify-end"
                                title={`${point.date}: ${point.net_revenue_formatted} (${point.orders_count} orders)`}
                            >
                                <div
                                    className={`w-full rounded-t transition-colors ${
                                        heightPct > 0
                                            ? 'bg-primary group-hover:bg-primary/80'
                                            : 'bg-border/60'
                                    }`}
                                    style={{
                                        height:
                                            heightPct > 0
                                                ? `${heightPct}%`
                                                : '2px',
                                    }}
                                />
                            </div>
                        );
                    })}
                </div>
            </div>
        </figure>
    );
}
