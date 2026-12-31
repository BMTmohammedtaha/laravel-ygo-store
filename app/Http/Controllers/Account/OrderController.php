<?php

namespace App\Http\Controllers\Account;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Orders\OrderPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(private readonly OrderPresenter $orders) {}

    public function index(Request $request): Response
    {
        $status = $request->query('status');
        $status = is_string($status) ? trim($status) : null;
        $appliedStatus = $status !== null && in_array($status, OrderStatus::values(), true) ? $status : null;

        $orders = $request->user()
            ->orders()
            ->withCount('items')
            ->when($appliedStatus !== null, fn ($query) => $query->where('status', $appliedStatus))
            ->latest('placed_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Order $order): array => $this->orders->summary($order));

        return Inertia::render('account/orders/index', [
            'orders' => $orders,
            'filters' => ['status' => $appliedStatus],
            'statuses' => OrderStatus::values(),
            'meta' => [
                'title' => 'Order History',
                'description' => 'View your past orders and their current status.',
                'noindex' => true,
            ],
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 404);

        return Inertia::render('account/orders/show', [
            'order' => $this->orders->detail($order),
            'meta' => [
                'title' => 'Order '.$order->order_number,
                'description' => 'Order details for '.$order->order_number.'.',
                'noindex' => true,
            ],
        ]);
    }
}
