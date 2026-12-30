<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/dashboard', [
            'stats' => [
                'orders_total' => Order::query()->count(),
                'orders_pending' => Order::query()->where('status', 'pending')->count(),
                'orders_approved' => Order::query()->where('status', 'confirmed')->count(),
                'orders_cancelled' => Order::query()->where('status', 'cancelled')->count(),
                'products_total' => Product::query()->count(),
                'products_pending_purchase' => Product::query()->where('status', 'pending_purchase')->count(),
            ],
        ]);
    }
}
