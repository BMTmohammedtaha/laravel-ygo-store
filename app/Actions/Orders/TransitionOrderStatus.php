<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\Orders\OrderStatusService;

class TransitionOrderStatus
{
    public function __construct(private readonly OrderStatusService $orders) {}

    public function handle(Order $order, OrderStatus $target, ?User $actor = null): Order
    {
        return $this->orders->transition($order, $target, $actor);
    }
}
