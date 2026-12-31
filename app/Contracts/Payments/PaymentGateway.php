<?php

namespace App\Contracts\Payments;

use App\Models\Order;
use App\Models\Payment;

interface PaymentGateway
{
    public function key(): string;

    public function name(): string;

    public function createPayment(Order $order): Payment;

    public function instructions(Order $order): ?string;
}
