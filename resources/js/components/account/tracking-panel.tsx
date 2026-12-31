import { Truck } from 'lucide-react';

export interface ShipmentTracking {
    id: number;
    carrier: string | null;
    service: string | null;
    tracking_number: string | null;
    tracking_url: string | null;
    status: string;
    shipped_at: string | null;
    delivered_at: string | null;
}

export function TrackingPanel({
    shipments,
}: {
    shipments: ShipmentTracking[];
}) {
    return (
        <div className="space-y-4">
            {shipments.map((shipment) => (
                <div
                    key={shipment.id}
                    className="flex items-start gap-3 rounded-lg border p-4"
                >
                    <Truck
                        className="mt-0.5 size-5 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <div className="flex-1">
                        <p className="font-medium">
                            {shipment.carrier ?? 'Carrier'}
                            {shipment.service ? ` (${shipment.service})` : ''}
                        </p>
                        {shipment.tracking_number && (
                            <p className="mt-1 text-sm text-muted-foreground">
                                Tracking #: {shipment.tracking_number}
                            </p>
                        )}
                        {shipment.shipped_at && (
                            <p className="mt-1 text-sm text-muted-foreground">
                                Shipped: {shipment.shipped_at}
                            </p>
                        )}
                        {shipment.delivered_at && (
                            <p className="mt-1 text-sm text-muted-foreground">
                                Delivered: {shipment.delivered_at}
                            </p>
                        )}
                        {shipment.tracking_url && (
                            <a
                                href={shipment.tracking_url}
                                target="_blank"
                                rel="noopener noreferrer nofollow"
                                className="mt-2 inline-flex items-center gap-1 text-sm font-medium text-primary hover:underline"
                            >
                                Track shipment
                            </a>
                        )}
                    </div>
                </div>
            ))}
        </div>
    );
}
