<?php

namespace App\Services\Shipping;

use App\Enums\ShipmentStatus;
use Illuminate\Support\Str;

class ZRExpressShipmentStatusMapper
{
    public function map(string $providerState): ?ShipmentStatus
    {
        $state = preg_replace('/[^a-z0-9]/', '', Str::ascii(Str::lower(trim($providerState)))) ?? '';

        return match ($state) {
            'commanderecue', 'ordereceived', 'entraitement', 'appelconfirmation', 'commandeconfirmee',
            'enpreparation', 'pretaexpedier', 'readytodispatch' => ShipmentStatus::Pending,
            'confirmeaubureau', 'dispatch', 'verswilaya', 'enlivraison', 'sortieenlivraison', 'outfordelivery' => ShipmentStatus::Shipped,
            'livre', 'encaisse', 'recouvert' => ShipmentStatus::Delivered,
            default => null,
        };
    }
}
