<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Shipping\ZRExpressClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShipmentTrackingController extends Controller
{
    public function __invoke(Request $request, Order $order, Shipment $shipment, ZRExpressClient $client): JsonResponse
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 404);
        abort_unless((int) $shipment->order_id === (int) $order->id, 404);
        abort_unless(strcasecmp((string) $shipment->carrier, 'ZR Express') === 0, 404);
        abort_unless(filled($shipment->tracking_number), 404);

        $parcel = $client->track((string) $shipment->tracking_number);

        return response()->json([
            'tracking_number' => $parcel['trackingNumber'] ?? $shipment->tracking_number,
            'state' => $parcel['state']['name'] ?? null,
            'situation' => $parcel['situation']['name'] ?? null,
            'updated_at' => $parcel['lastStateUpdateAt'] ?? null,
        ]);
    }
}
