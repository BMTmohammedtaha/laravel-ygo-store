import { useState } from 'react';
import { Truck } from 'lucide-react';
import { Button } from '@/components/ui/button';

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

type LiveTracking = {
    state: string | null;
    situation: string | null;
    updated_at: string | null;
};

export function TrackingPanel({
    orderUlid,
    shipments,
}: {
    orderUlid: string;
    shipments: ShipmentTracking[];
}) {
    const [live, setLive] = useState<Record<number, LiveTracking>>({});
    const [loading, setLoading] = useState<number | null>(null);
    const [errors, setErrors] = useState<Record<number, string>>({});

    const refresh = async (shipment: ShipmentTracking) => {
        setLoading(shipment.id);
        setErrors((current) => ({ ...current, [shipment.id]: '' }));
        try {
            const response = await fetch(
                `/account/orders/${orderUlid}/shipments/${shipment.id}/tracking`,
                { headers: { Accept: 'application/json' } },
            );
            if (!response.ok) throw new Error();
            const data = (await response.json()) as LiveTracking;
            setLive((current) => ({ ...current, [shipment.id]: data }));
        } catch {
            setErrors((current) => ({
                ...current,
                [shipment.id]: 'Live tracking is temporarily unavailable.',
            }));
        } finally {
            setLoading(null);
        }
    };

    return (
        <div className="space-y-4">
            {shipments.map((shipment) => {
                const liveTracking = live[shipment.id];
                const isZRExpress =
                    shipment.carrier?.toLowerCase() === 'zr express';

                return (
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
                                {shipment.service
                                    ? ` (${shipment.service})`
                                    : ''}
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
                            {liveTracking && (
                                <p className="mt-2 text-sm font-medium">
                                    ZR Express status:{' '}
                                    {liveTracking.state ?? 'Unknown'}
                                    {liveTracking.situation
                                        ? ` — ${liveTracking.situation}`
                                        : ''}
                                    {liveTracking.updated_at
                                        ? ` · Updated ${new Date(liveTracking.updated_at).toLocaleString()}`
                                        : ''}
                                </p>
                            )}
                            {errors[shipment.id] && (
                                <p className="mt-2 text-sm text-destructive">
                                    {errors[shipment.id]}
                                </p>
                            )}
                            <div className="mt-2 flex flex-wrap gap-3">
                                {shipment.tracking_url && (
                                    <a
                                        href={shipment.tracking_url}
                                        target="_blank"
                                        rel="noopener noreferrer nofollow"
                                        className="inline-flex items-center gap-1 text-sm font-medium text-primary hover:underline"
                                    >
                                        Track shipment
                                    </a>
                                )}
                                {isZRExpress && shipment.tracking_number && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        disabled={loading === shipment.id}
                                        onClick={() => void refresh(shipment)}
                                    >
                                        {loading === shipment.id
                                            ? 'Checking…'
                                            : 'Refresh live tracking'}
                                    </Button>
                                )}
                            </div>
                        </div>
                    </div>
                );
            })}
        </div>
    );
}
