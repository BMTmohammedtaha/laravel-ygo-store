<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Notifications\ProductOwnerOrderPlaced;
use App\Services\Reports\ReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ReportService $reports): Response
    {
        $user = $request->user();
        if (! $user->isAdmin() && $user->hasPermission('owner_notifications.view')) {
            $notifications = $user->notifications()
                ->where('type', ProductOwnerOrderPlaced::class)
                ->latest()
                ->limit(20)
                ->get()
                ->map(fn ($notification): array => [
                    'id' => $notification->id,
                    'data' => $notification->data,
                    'created_at' => $notification->created_at?->toIso8601String(),
                    'read_at' => $notification->read_at?->toIso8601String(),
                ])
                ->values();

            return Inertia::render('admin/dashboard', [
                'owner_dashboard' => true,
                'owner_stats' => [
                    'products_total' => Product::query()->where('owner_id', $user->id)->count(),
                    'products_active' => Product::query()->where('owner_id', $user->id)->where('status', 'active')->count(),
                    'products_low_stock' => Product::query()->where('owner_id', $user->id)->where('status', 'active')->where('stock_quantity', '>', 0)->whereRaw('stock_quantity <= COALESCE(low_stock_threshold, 3)')->count(),
                ],
                'owner_notifications' => $notifications,
            ]);
        }

        $notifications = $user->notifications()
            ->where('type', ProductOwnerOrderPlaced::class)
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn ($notification): array => [
                'id' => $notification->id,
                'data' => $notification->data,
                'created_at' => $notification->created_at?->toIso8601String(),
                'read_at' => $notification->read_at?->toIso8601String(),
            ])
            ->values();

        return Inertia::render('admin/dashboard', $reports->dashboardKpis() + [
            'owner_notifications' => $notifications,
        ]);
    }
}
