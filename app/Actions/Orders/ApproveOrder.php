<?php

namespace App\Actions\Orders;

use App\Models\Order;
use App\Models\User;
use App\Services\Orders\OrderStatusService;

class ApproveOrder
{
    public function __construct(private readonly OrderStatusService $orders) {}

    public function handle(Order $order, ?User $actor = null): Order
    {
        return $this->orders->approve($order, $actor);
    }
}
