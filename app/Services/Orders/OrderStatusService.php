<?php

namespace App\Services\Orders;

use App\Actions\Orders\CancelOrder;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

class OrderStatusService
{
    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly CancelOrder $cancelOrder,
    ) {}

    public function approve(Order $order, ?User $actor = null): Order
    {
        return $this->workflow->confirm($order, $actor, 'Order approved');
    }

    public function cancel(Order $order, ?User $actor = null): Order
    {
        return $this->cancelOrder->handle($order, null, $actor);
    }

    public function transition(Order $order, OrderStatus $target, ?User $actor = null): Order
    {
        if ($target === OrderStatus::Cancelled) {
            return $this->cancel($order, $actor);
        }

        return $this->workflow->transition($order, $target, null, $actor);
    }
}
