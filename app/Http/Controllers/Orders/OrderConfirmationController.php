<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Orders\OrderPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrderConfirmationController extends Controller
{
    public function __construct(private readonly OrderPresenter $orders) {}

    public function show(Request $request, Order $order): Response
    {
        Gate::authorize('view', $order);

        $detail = $this->orders->detail($order);

        return Inertia::render('orders/confirmation', [
            'order' => $detail,
            'payment_instructions' => $detail['payment_instructions'],
            'meta' => [
                'title' => 'Order '.$order->order_number,
                'description' => 'Your order confirmation.',
            ],
        ]);
    }
}
