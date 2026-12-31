<?php

namespace App\Services\Payments\Gateways;

use App\Contracts\Payments\PaymentGateway;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Content\StoreSettingService;

class ManualGateway implements PaymentGateway
{
    public function __construct(private readonly StoreSettingService $settings) {}

    public function key(): string
    {
        return 'manual';
    }

    public function name(): string
    {
        return 'Manual Payment';
    }

    public function createPayment(Order $order): Payment
    {
        return Payment::query()->create([
            'order_id' => $order->id,
            'method' => PaymentMethod::Manual,
            'gateway' => $this->key(),
            'status' => PaymentStatus::Pending,
            'amount_cents' => $order->grand_total_cents,
            'refunded_amount_cents' => 0,
            'currency' => $order->currency,
        ]);
    }

    public function instructions(Order $order): ?string
    {
        $instructions = $this->settings->get(
            'payments.manual.instructions',
            'Please contact us to arrange payment. Your order will be processed once payment is received.',
        );

        return is_string($instructions) && trim($instructions) !== ''
            ? $instructions
            : null;
    }
}
