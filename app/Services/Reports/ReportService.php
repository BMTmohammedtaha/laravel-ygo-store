<?php

namespace App\Services\Reports;

use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\ActivityLog;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\Content\StoreSettingService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /** @var list<string> */
    public const REVENUE_PAYMENT_STATUSES = [
        PaymentStatus::Paid->value,
        PaymentStatus::PartiallyRefunded->value,
        PaymentStatus::Refunded->value,
    ];

    public function __construct(private readonly StoreSettingService $settings) {}

    /**
     * @return array<string, mixed>
     */
    public function dashboardKpis(): array
    {
        $threshold = (int) $this->settings->get('inventory.low_stock_threshold', 3);
        $currency = (string) $this->settings->get('currency.code', 'DZD');

        $netRevenueAllTime = $this->netRevenueBetween();
        $netRevenueThisMonth = $this->netRevenueBetween(
            now()->startOfMonth(),
            now()->endOfDay(),
        );

        $paidOrdersCount = Order::query()
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->whereHas('payments', fn (Builder $q) => $q->whereIn('status', self::REVENUE_PAYMENT_STATUSES))
            ->count();

        $aovCents = $paidOrdersCount > 0
            ? Money::roundDiv($netRevenueAllTime, $paidOrdersCount)
            : 0;

        $activeProducts = Product::query()->where('status', ProductStatus::Active->value);

        $recentOrders = Order::query()
            ->with('user:id,name,email')
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (Order $order): array => [
                'ulid' => $order->ulid,
                'order_number' => $order->order_number,
                'customer_name' => $order->user->name ?? $order->email,
                'email' => $order->email,
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'grand_total_cents' => $order->grand_total_cents,
                'grand_total_formatted' => Money::format($order->grand_total_cents, $order->currency),
                'currency' => $order->currency,
                'placed_at' => $order->placed_at?->toIso8601String(),
            ])
            ->all();

        $recentProducts = Product::query()
            ->latest('id')
            ->limit(8)
            ->get(['ulid', 'name', 'sku', 'type', 'status', 'stock_quantity', 'created_at']);

        $recentActivity = ActivityLog::query()
            ->with('user:id,name,email')
            ->latest('id')
            ->limit(10)
            ->get(['id', 'user_id', 'event', 'description', 'subject_type', 'subject_id', 'created_at']);

        return [
            'stats' => [
                'orders_total' => Order::query()->where('status', '!=', OrderStatus::Cancelled->value)->count(),
                'orders_pending' => Order::query()->where('status', OrderStatus::Pending->value)->count(),
                'orders_in_progress' => Order::query()->whereIn('status', [
                    OrderStatus::Confirmed->value,
                    OrderStatus::Processing->value,
                    OrderStatus::Packed->value,
                ])->count(),
                'orders_approved' => Order::query()->where('status', OrderStatus::Confirmed->value)->count(),
                'orders_cancelled' => Order::query()->where('status', OrderStatus::Cancelled->value)->count(),
                'paid_orders_count' => $paidOrdersCount,
                'net_revenue_all_time_cents' => $netRevenueAllTime,
                'net_revenue_all_time_formatted' => Money::format($netRevenueAllTime, $currency),
                'net_revenue_this_month_cents' => $netRevenueThisMonth,
                'net_revenue_this_month_formatted' => Money::format($netRevenueThisMonth, $currency),
                'average_order_value_cents' => $aovCents,
                'average_order_value_formatted' => Money::format($aovCents, $currency),
                'currency' => $currency,
                'products_total' => Product::query()->count(),
                'products_pending_purchase' => Product::query()->where('status', ProductStatus::PendingPurchase->value)->count(),
                'products_active' => (clone $activeProducts)->count(),
                'products_draft' => Product::query()->where('status', ProductStatus::Draft->value)->count(),
                'products_low_stock' => (clone $activeProducts)
                    ->where('stock_quantity', '>', 0)
                    ->whereRaw('stock_quantity <= COALESCE(low_stock_threshold, ?)', [$threshold])
                    ->count(),
                'products_out_of_stock' => (clone $activeProducts)->where('stock_quantity', 0)->count(),
                'customers_total' => User::query()->customers()->count(),
                'low_stock_threshold' => $threshold,
            ],
            'products_by_type' => Product::query()->selectRaw('type, COUNT(*) as total')->groupBy('type')->pluck('total', 'type'),
            'recent_orders' => $recentOrders,
            'recent_products' => $recentProducts,
            'recent_activity' => $recentActivity,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function salesReport(int $days): array
    {
        $days = in_array($days, [7, 30, 90], true) ? $days : 30;
        $currency = (string) $this->settings->get('currency.code', 'DZD');
        $start = CarbonImmutable::now()->subDays($days - 1)->startOfDay();
        $end = CarbonImmutable::now()->endOfDay();

        $ordersByDay = Order::query()
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->whereNotNull('placed_at')
            ->whereBetween('placed_at', [$start, $end])
            ->selectRaw('DATE(placed_at) as report_date, COUNT(*) as orders_count')
            ->groupBy(DB::raw('DATE(placed_at)'))
            ->pluck('orders_count', 'report_date');

        $revenueByDay = Payment::query()
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->whereIn('payments.status', self::REVENUE_PAYMENT_STATUSES)
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->whereNotNull('orders.placed_at')
            ->whereBetween('orders.placed_at', [$start, $end])
            ->selectRaw('DATE(orders.placed_at) as report_date, COALESCE(SUM(payments.amount_cents - payments.refunded_amount_cents), 0) as net_revenue_cents')
            ->groupBy(DB::raw('DATE(orders.placed_at)'))
            ->pluck('net_revenue_cents', 'report_date');

        $series = [];
        $totalOrders = 0;
        $totalRevenue = 0;

        for ($offset = 0; $offset < $days; $offset++) {
            $date = $start->addDays($offset)->toDateString();
            $ordersCount = (int) ($ordersByDay[$date] ?? 0);
            $netRevenue = (int) ($revenueByDay[$date] ?? 0);

            $totalOrders += $ordersCount;
            $totalRevenue += $netRevenue;

            $series[] = [
                'date' => $date,
                'orders_count' => $ordersCount,
                'net_revenue_cents' => $netRevenue,
                'net_revenue_formatted' => Money::format($netRevenue, $currency),
            ];
        }

        $paidOrdersCount = Order::query()
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->whereNotNull('placed_at')
            ->whereBetween('placed_at', [$start, $end])
            ->whereHas('payments', fn (Builder $q) => $q->whereIn('status', self::REVENUE_PAYMENT_STATUSES))
            ->count();

        $aov = $paidOrdersCount > 0 ? Money::roundDiv($totalRevenue, $paidOrdersCount) : 0;

        return [
            'days' => $days,
            'currency' => $currency,
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'series' => $series,
            'totals' => [
                'orders_count' => $totalOrders,
                'paid_orders_count' => $paidOrdersCount,
                'net_revenue_cents' => $totalRevenue,
                'net_revenue_formatted' => Money::format($totalRevenue, $currency),
                'average_order_value_cents' => $aov,
                'average_order_value_formatted' => Money::format($aov, $currency),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function productsReport(): array
    {
        $currency = (string) $this->settings->get('currency.code', 'DZD');
        $excludedStatuses = [OrderStatus::Cancelled->value, OrderStatus::Refunded->value];

        $bestSellerRows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('orders.status', $excludedStatuses)
            ->selectRaw('order_items.product_id, order_items.product_name, SUM(order_items.quantity) as quantity_sold, SUM(order_items.line_total_cents) as revenue_cents')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('quantity_sold')
            ->orderByDesc('revenue_cents')
            ->limit(20)
            ->get();

        $productIds = $bestSellerRows
            ->pluck('product_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $productsById = $productIds === []
            ? collect()
            : Product::withTrashed()
                ->whereIn('id', $productIds)
                ->get(['id', 'ulid', 'sku', 'deleted_at'])
                ->keyBy('id');

        $bestSellers = $bestSellerRows->map(function ($row) use ($productsById, $currency): array {
            $productId = $row->product_id !== null ? (int) $row->product_id : null;
            $product = $productId !== null ? $productsById->get($productId) : null;
            $revenueCents = (int) $row->getAttribute('revenue_cents');

            return [
                'product_id' => $productId,
                'product_ulid' => $product?->ulid,
                'product_deleted' => $product?->trashed() ?? false,
                'sku' => $product?->sku,
                'product_name' => (string) $row->product_name,
                'quantity_sold' => (int) $row->getAttribute('quantity_sold'),
                'revenue_cents' => $revenueCents,
                'revenue_formatted' => Money::format($revenueCents, $currency),
            ];
        })->all();

        $salesByType = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('orders.status', $excludedStatuses)
            ->selectRaw('order_items.product_type, SUM(order_items.quantity) as quantity_sold, SUM(order_items.line_total_cents) as revenue_cents')
            ->groupBy('order_items.product_type')
            ->orderByDesc('revenue_cents')
            ->get()
            ->map(function ($row) use ($currency): array {
                $revenueCents = (int) $row->getAttribute('revenue_cents');
                $type = $row->product_type->value;

                return [
                    'product_type' => $type,
                    'quantity_sold' => (int) $row->getAttribute('quantity_sold'),
                    'revenue_cents' => $revenueCents,
                    'revenue_formatted' => Money::format($revenueCents, $currency),
                ];
            })
            ->all();

        $salesByCategory = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('product_categories', 'product_categories.id', '=', 'products.category_id')
            ->whereNotIn('orders.status', $excludedStatuses)
            ->selectRaw('product_categories.id as category_id, product_categories.name as category_name, SUM(order_items.quantity) as quantity_sold, SUM(order_items.line_total_cents) as revenue_cents')
            ->groupBy('product_categories.id', 'product_categories.name')
            ->orderByDesc('revenue_cents')
            ->get()
            ->map(function ($row) use ($currency): array {
                $revenueCents = (int) $row->getAttribute('revenue_cents');

                return [
                    'category_id' => $row->getAttribute('category_id') !== null ? (int) $row->getAttribute('category_id') : null,
                    'category_name' => $row->getAttribute('category_name') !== null ? (string) $row->getAttribute('category_name') : 'Uncategorized',
                    'quantity_sold' => (int) $row->getAttribute('quantity_sold'),
                    'revenue_cents' => $revenueCents,
                    'revenue_formatted' => Money::format($revenueCents, $currency),
                ];
            })
            ->all();

        return [
            'currency' => $currency,
            'best_sellers' => $bestSellers,
            'sales_by_type' => $salesByType,
            'sales_by_category' => $salesByCategory,
        ];
    }

    /**
     * @param  array{type?: string|null, product?: string|int|null, from?: string|null, to?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function inventoryReport(array $filters): array
    {
        $threshold = (int) $this->settings->get('inventory.low_stock_threshold', 3);

        $lowStockProducts = Product::query()
            ->with('category:id,name')
            ->where('status', ProductStatus::Active->value)
            ->whereRaw('stock_quantity <= COALESCE(low_stock_threshold, ?)', [$threshold])
            ->orderBy('stock_quantity')
            ->orderBy('name')
            ->get(['id', 'ulid', 'name', 'sku', 'type', 'category_id', 'stock_quantity', 'low_stock_threshold'])
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'ulid' => $product->ulid,
                'name' => $product->name,
                'sku' => $product->sku,
                'type' => $product->type->value,
                'category' => $product->category?->name,
                'stock_quantity' => $product->stock_quantity,
                'low_stock_threshold' => $product->low_stock_threshold,
                'effective_threshold' => $product->low_stock_threshold ?? $threshold,
                'is_out_of_stock' => $product->stock_quantity <= 0,
            ])
            ->all();

        $movementsQuery = InventoryMovement::query()
            ->with([
                'product' => fn ($query) => $query->withTrashed()->select(['id', 'ulid', 'name', 'sku', 'deleted_at']),
                'user:id,name,email',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $type = $filters['type'] ?? null;
        if (is_string($type) && in_array($type, InventoryMovementType::values(), true)) {
            $movementsQuery->where('type', $type);
        }

        $productFilter = $filters['product'] ?? null;
        if ($productFilter !== null && $productFilter !== '' && ctype_digit((string) $productFilter)) {
            $movementsQuery->where('product_id', (int) $productFilter);
        }

        $from = $filters['from'] ?? null;
        if (is_string($from) && $from !== '') {
            $movementsQuery->whereDate('created_at', '>=', $from);
        }

        $to = $filters['to'] ?? null;
        if (is_string($to) && $to !== '') {
            $movementsQuery->whereDate('created_at', '<=', $to);
        }

        /** @var LengthAwarePaginator<int, InventoryMovement> $paginator */
        $paginator = $movementsQuery->paginate(30)->withQueryString();

        $paginator->setCollection($paginator->getCollection()->map(fn (InventoryMovement $movement): array => [
            'id' => $movement->id,
            'product_id' => $movement->product_id,
            'product_ulid' => $movement->product?->ulid,
            'product_name' => $movement->product->name ?? 'Deleted product',
            'product_sku' => $movement->product?->sku,
            'product_deleted' => $movement->product?->trashed() ?? true,
            'quantity_delta' => $movement->quantity_delta,
            'quantity_before' => $movement->quantity_before,
            'quantity_after' => $movement->quantity_after,
            'type' => $movement->type->value,
            'reason' => $movement->reason,
            'reference_type' => $movement->reference_type !== null ? class_basename($movement->reference_type) : null,
            'reference_id' => $movement->reference_id,
            'user_name' => $movement->user->name ?? 'System',
            'created_at' => $movement->created_at?->toIso8601String(),
        ]));

        return [
            'global_threshold' => $threshold,
            'low_stock_products' => $lowStockProducts,
            'movements' => $paginator,
            'movement_types' => InventoryMovementType::options(),
        ];
    }

    private function netRevenueBetween(?CarbonInterface $start = null, ?CarbonInterface $end = null): int
    {
        $query = Payment::query()
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->whereIn('payments.status', self::REVENUE_PAYMENT_STATUSES)
            ->where('orders.status', '!=', OrderStatus::Cancelled->value);

        if ($start !== null && $end !== null) {
            $query->whereNotNull('orders.placed_at')->whereBetween('orders.placed_at', [$start, $end]);
        }

        return (int) $query
            ->selectRaw('COALESCE(SUM(payments.amount_cents - payments.refunded_amount_cents), 0) as net_revenue_cents')
            ->value('net_revenue_cents');
    }
}
