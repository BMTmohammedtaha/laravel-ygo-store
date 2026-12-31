<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\Orders\OrderWorkflow;

class TransitionOrderStatus
{
    public function __construct(private readonly OrderWorkflow $workflow) {}

    public function handle(Order $order, OrderStatus $target, ?User $actor = null): Order
    {
        return $this->workflow->transition($order, $target, null, $actor);
    }
}
