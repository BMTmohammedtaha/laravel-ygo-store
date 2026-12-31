interface OrderItemSummary {
    id: number;
    name: string;
    quantity: number;
    unit_price_formatted: string;
    line_total_formatted: string;
    product_type?: string;
    sku?: string;
    product_snapshot?: Record<string, unknown>;
}

export function OrderItemsSummary({ items }: { items: OrderItemSummary[] }) {
    return (
        <div className="space-y-4">
            {items.map((item) => (
                <div key={item.id} className="flex items-start gap-3">
                    <div className="flex-1">
                        <p className="font-medium">{item.name}</p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {item.quantity} × {item.unit_price_formatted}
                        </p>
                        {item.product_snapshot && (
                            <div className="mt-1 flex flex-wrap gap-1">
                                {item.product_type && (
                                    <span className="inline-flex items-center rounded-full border px-2 py-0.5 text-xs">
                                        {item.product_type}
                                    </span>
                                )}
                                {item.sku && (
                                    <span className="text-xs text-muted-foreground">
                                        SKU: {item.sku}
                                    </span>
                                )}
                            </div>
                        )}
                    </div>
                    <div className="text-right font-medium">
                        {item.line_total_formatted}
                    </div>
                </div>
            ))}
        </div>
    );
}
