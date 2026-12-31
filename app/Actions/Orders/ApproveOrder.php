<?php

namespace App\Actions\Orders;

use App\Models\Order;
use App\Models\User;
use App\Services\Orders\OrderWorkflow;

class ApproveOrder
{
    public function __construct(private readonly OrderWorkflow $workflow) {}

    public function handle(Order $order, ?User $actor = null): Order
    {
        return $this->workflow->confirm($order, $actor, 'Order approved');
    }
}
