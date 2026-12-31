<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Content\StoreSettingService;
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
                'products_active' => Product::query()->where('status', 'active')->count(),
                'products_draft' => Product::query()->where('status', 'draft')->count(),
                'products_low_stock' => Product::query()->where('stock_quantity', '>', 0)->whereRaw('stock_quantity <= COALESCE(low_stock_threshold, ?)', [(int) app(StoreSettingService::class)->get('inventory.low_stock_threshold', 3)])->count(),
                'products_out_of_stock' => Product::query()->where('stock_quantity', 0)->count(),
                'customers_total' => User::query()->whereDoesntHave('roles', fn ($query) => $query->where('name', 'admin'))->count(),
            ],
            'products_by_type' => Product::query()->selectRaw('type, COUNT(*) as total')->groupBy('type')->pluck('total', 'type'),
            'recent_products' => Product::query()->latest()->limit(8)->get(['ulid', 'name', 'sku', 'type', 'status', 'stock_quantity', 'created_at']),
            'recent_activity' => ActivityLog::query()->with('user')->latest('id')->limit(10)->get(['id', 'user_id', 'event', 'description', 'created_at']),
        ]);
    }
}
