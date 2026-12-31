<?php

namespace App\Services\Payments\Gateways;

use App\Contracts\Payments\PaymentGateway;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;

class CashOnDeliveryGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'cash_on_delivery';
    }

    public function name(): string
    {
        return 'Cash on Delivery';
    }

    public function createPayment(Order $order): Payment
    {
        return Payment::query()->create([
            'order_id' => $order->id,
            'method' => PaymentMethod::CashOnDelivery,
            'gateway' => $this->key(),
            'status' => PaymentStatus::Pending,
            'amount_cents' => $order->grand_total_cents,
            'refunded_amount_cents' => 0,
            'currency' => $order->currency,
        ]);
    }

    public function instructions(Order $order): ?string
    {
        return 'Pay in cash when your order is delivered.';
    }
}
