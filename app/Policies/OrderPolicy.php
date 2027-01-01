<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function create(User $user): bool
    {
        return $user->hasPermission('orders.create');
    }

    public function view(User $user, Order $order): bool
    {
        return $user->id === $order->user_id || $user->can('orders.view');
    }

    public function manage(User $user, Order $order): bool
    {
        return $user->can('orders.manage');
    }

    public function refund(User $user, Order $order): bool
    {
        return $user->can('orders.refund');
    }
}
