<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Orders\ApproveOrder;
use App\Actions\Orders\CancelOrder;
use App\Actions\Orders\CreateOrder;
use App\Actions\Orders\CreateZrExpressShipment;
use App\Actions\Orders\RecordPayment;
use App\Actions\Orders\RefundOrder;
use App\Actions\Orders\SyncZrExpressShipment;
use App\Actions\Orders\TransitionOrderStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Exceptions\InvalidOrderTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOrderRequest;
use App\Models\Baladiya;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\Wilaya;
use App\Services\Content\StoreSettingService;
use App\Services\Orders\ShipmentService;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Shipping\ZRExpressShippingQuotes;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        private readonly ApproveOrder $approveOrder,
        private readonly CancelOrder $cancelOrder,
        private readonly CreateOrder $createOrder,
        private readonly TransitionOrderStatus $transitionOrderStatus,
        private readonly RecordPayment $recordPayment,
        private readonly RefundOrder $refundOrder,
        private readonly ShipmentService $shipments,
    ) {}

    public function index(Request $request): Response
    {
        $filters = [
            'status' => $this->queryString($request, 'status'),
            'payment_status' => $this->queryString($request, 'payment_status'),
            'date_from' => $this->queryString($request, 'date_from') ?? $this->queryString($request, 'from'),
            'date_to' => $this->queryString($request, 'date_to') ?? $this->queryString($request, 'to'),
            'search' => $this->queryString($request, 'search'),
        ];

        $query = Order::query()->with('user')->withCount('items')->latest('id');

        if ($filters['status'] !== null && in_array($filters['status'], OrderStatus::values(), true)) {
            $query->where('status', $filters['status']);
        }

        if ($filters['payment_status'] !== null && in_array($filters['payment_status'], PaymentStatus::values(), true)) {
            $query->where('payment_status', $filters['payment_status']);
        }

        if ($filters['date_from'] !== null) {
            $query->whereDate('placed_at', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== null) {
            $query->whereDate('placed_at', '<=', $filters['date_to']);
        }

        if ($filters['search'] !== null) {
            $search = $filters['search'];
            $tokens = array_values(array_filter(preg_split('/\s+/', $search) ?: [], fn (string $token): bool => $token !== ''));

            foreach ($tokens as $token) {
                $query->where(function ($orderQuery) use ($token): void {
                    $orderQuery->where('order_number', 'like', '%'.$token.'%')
                        ->orWhere('email', 'like', '%'.$token.'%')
                        ->orWhereHas('addresses', function ($addressQuery) use ($token): void {
                            $addressQuery->where('type', 'shipping')
                                ->where(function ($nameQuery) use ($token): void {
                                    $nameQuery->where('first_name', 'like', '%'.$token.'%')
                                        ->orWhere('last_name', 'like', '%'.$token.'%');
                                });
                        });
                });
            }
        }

        $orders = $query->paginate(25)->withQueryString()->through(fn (Order $order): array => [
            'id' => $order->id,
            'ulid' => $order->ulid,
            'order_number' => $order->order_number,
            'customer_email' => $order->email,
            'customer_name' => $order->user?->name,
            'status' => $order->status->value,
            'payment_status' => $order->payment_status->value,
            'subtotal_cents' => $order->subtotal_cents,
            'grand_total_cents' => $order->grand_total_cents,
            'grand_total_formatted' => Money::format($order->grand_total_cents, $order->currency),
            'currency' => $order->currency,
            'items_count' => $order->items_count,
            'placed_at' => $order->placed_at?->toIso8601String(),
            'created_at' => $order->created_at?->toIso8601String(),
        ]);

        return Inertia::render('admin/orders/index', [
            'orders' => $orders,
            'filters' => $filters,
            'statuses' => OrderStatus::values(),
            'payment_statuses' => PaymentStatus::values(),
            'can' => [
                'create' => Gate::allows('orders.create'),
            ],
            'meta' => ['title' => 'Orders', 'description' => 'Manage customer orders.'],
        ]);
    }

    public function create(Request $request): Response
    {
        $customers = User::query()
            ->where('id', '!=', $request->user()->id)
            ->orderBy('name')
            ->limit(50)
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ])->all();

        $products = Product::query()
            ->whereIn('status', [ProductStatus::Active->value, ProductStatus::PreRelease->value])
            ->where('stock_quantity', '>', 0)
            ->orderBy('name')
            ->limit(50)
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'price_cents' => $product->price_cents,
                'stock_quantity' => $product->stock_quantity,
            ])->all();

        $shippingMethods = ShippingMethod::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (ShippingMethod $method): array => [
                'id' => $method->id,
                'name' => $method->name,
                'code' => $method->code,
                'rate_cents' => $method->rate_cents,
            ])->all();

        $paymentMethods = app(PaymentGatewayManager::class)->enabled();

        return Inertia::render('admin/orders/create', [
            'customers' => $customers,
            'products' => $products,
            'shipping_methods' => $shippingMethods,
            'wilayas' => Wilaya::query()->orderBy('code')->get(['id', 'code', 'name_fr', 'name_ar']),
            'csrf_token' => csrf_token(),
            'payment_methods' => array_map(fn ($gateway) => [
                'key' => $gateway->key(),
                'name' => $gateway->name(),
            ], $paymentMethods),
            'can' => [
                'create' => Gate::allows('orders.create'),
            ],
            'meta' => ['title' => 'Create Order', 'description' => 'Create an order on behalf of a customer.'],
        ]);
    }

    public function shippingRate(Request $request, ZRExpressShippingQuotes $quotes): JsonResponse
    {
        $data = $request->validate([
            'shipping_method_id' => ['required', 'integer', Rule::exists('shipping_methods', 'id')->where('is_active', true)->where('code', 'zr-express')],
            'baladiya_id' => ['required', 'integer', 'exists:baladiyas,id'],
            'delivery_type' => ['required', Rule::in(['home', 'pickup-point'])],
        ]);
        $baladiya = Baladiya::query()->findOrFail((int) $data['baladiya_id']);
        $rate = $quotes->calculate($baladiya, (string) $data['delivery_type']);

        return response()->json($rate);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (strtoupper((string) ($validated['shipping']['country'] ?? '')) === 'DZ') {
            $baladiya = Baladiya::query()->with('wilaya')->findOrFail((int) $validated['shipping']['baladiya_id']);
            $validated['shipping']['city'] = $baladiya->name_fr;
            $validated['shipping']['state'] = $baladiya->wilaya?->name_fr;
            $validated['shipping_baladiya_id'] = $baladiya->id;
        }

        if (! empty($validated['billing_same_as_shipping'])) {
            $validated['billing'] = null;
        }

        $customer = User::query()->findOrFail((int) $validated['customer_id']);

        try {
            $order = $this->createOrder->handle([
                'customer' => $customer,
                'items' => array_values(array_map(fn (array $item): array => [
                    'product_id' => (int) $item['product_id'],
                    'quantity' => (int) $item['quantity'],
                    'price_override_cents' => isset($item['price_override_cents']) ? (int) $item['price_override_cents'] : null,
                ], $validated['items'])),
                'shipping_method_id' => (int) $validated['shipping_method_id'],
                'payment_method' => $validated['payment_method'],
                'delivery_type' => $validated['delivery_type'],
                'shipping_baladiya_id' => $validated['shipping_baladiya_id'] ?? null,
                'shipping' => $validated['shipping'],
                'billing' => $validated['billing'] ?? null,
                'customer_note' => $validated['customer_note'] ?? null,
                'admin_note' => $validated['admin_note'] ?? null,
            ]);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Order created.']);

        return redirect()->route('admin.orders.show', $order);
    }

    public function show(Order $order): Response
    {
        $order->load(['user', 'items.product.primaryImage', 'items.card', 'addresses', 'payments', 'shipments', 'coupon', 'shippingMethod']);
        $currency = $order->currency;
        $platformOwnerEmail = (string) app(StoreSettingService::class)->get('notifications.admin_email', config('mail.from.address'));
        $availableTransitions = array_values(array_map(
            fn (OrderStatus $status): string => $status->value,
            array_filter(
                $order->status->allowedTransitions(),
                fn (OrderStatus $status): bool => ! in_array($status, [OrderStatus::Cancelled, OrderStatus::Refunded], true),
            ),
        ));

        return Inertia::render('admin/orders/show', [
            'order' => [
                'id' => $order->id,
                'ulid' => $order->ulid,
                'order_number' => $order->order_number,
                'customer_email' => $order->email,
                'customer_phone' => $order->phone,
                'customer_name' => $order->user?->name,
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'currency' => $currency,
                'subtotal_cents' => $order->subtotal_cents,
                'discount_total_cents' => $order->discount_total_cents,
                'shipping_total_cents' => $order->shipping_total_cents,
                'tax_total_cents' => $order->tax_total_cents,
                'grand_total_cents' => $order->grand_total_cents,
                'subtotal_formatted' => Money::format($order->subtotal_cents, $currency),
                'discount_total_formatted' => Money::format($order->discount_total_cents, $currency),
                'shipping_total_formatted' => Money::format($order->shipping_total_cents, $currency),
                'tax_total_formatted' => Money::format($order->tax_total_cents, $currency),
                'grand_total_formatted' => Money::format($order->grand_total_cents, $currency),
                'coupon_id' => $order->coupon_id,
                'coupon_code' => $order->coupon_code,
                'coupon' => $order->coupon === null ? null : [
                    'id' => $order->coupon->id,
                    'code' => $order->coupon->code,
                    'description' => $order->coupon->description,
                    'type' => $order->coupon->type->value,
                ],
                'shipping_method_id' => $order->shipping_method_id,
                'shipping_method_name' => $order->shipping_method_name,
                'shipping_method_code' => $order->shippingMethod?->code,
                'customer_note' => $order->customer_note,
                'admin_note' => $order->admin_note,
                'placed_at' => $order->placed_at?->toIso8601String(),
                'confirmed_at' => $order->confirmed_at?->toIso8601String(),
                'processing_at' => $order->processing_at?->toIso8601String(),
                'packed_at' => $order->packed_at?->toIso8601String(),
                'shipped_at' => $order->shipped_at?->toIso8601String(),
                'delivered_at' => $order->delivered_at?->toIso8601String(),
                'cancelled_at' => $order->cancelled_at?->toIso8601String(),
                'refunded_at' => $order->refunded_at?->toIso8601String(),
                'restocked_at' => $order->restocked_at?->toIso8601String(),
                'created_at' => $order->created_at?->toIso8601String(),
                'available_transitions' => $availableTransitions,
                'items' => $order->items->map(fn ($item): array => [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'card_id' => $item->card_id,
                    'name' => $item->product_name,
                    'product_name' => $item->product_name,
                    'product_slug' => $item->product_slug,
                    'sku' => $item->sku,
                    'image_path' => $item->product?->primaryImage?->thumb_path
                        ?? $item->product?->primaryImage?->path,
                    'product_type' => $item->product_type->value,
                    'quantity' => $item->quantity,
                    'unit_price_cents' => $item->unit_price_cents,
                    'line_total_cents' => $item->line_total_cents,
                    'unit_price_formatted' => Money::format($item->unit_price_cents, $currency),
                    'line_total_formatted' => Money::format($item->line_total_cents, $currency),
                    'product_snapshot' => $item->product_snapshot,
                    'owner_name' => $item->owner_name_snapshot ?? 'Platform Admin',
                    'owner_email' => $item->owner_email_snapshot ?? $platformOwnerEmail,
                    'product_status' => $item->product?->status->value,
                    'card_status' => $item->card?->status,
                ])->all(),
                'addresses' => $order->addresses->map(fn ($address): array => [
                    'id' => $address->id,
                    'type' => $address->type->value,
                    'first_name' => $address->first_name,
                    'last_name' => $address->last_name,
                    'company' => $address->company,
                    'phone' => $address->phone,
                    'line_1' => $address->line_1,
                    'line_2' => $address->line_2,
                    'city' => $address->city,
                    'state' => $address->state,
                    'postal_code' => $address->postal_code,
                    'country' => $address->country,
                ])->all(),
                'payments' => $order->payments->map(fn (Payment $payment): array => [
                    'id' => $payment->id,
                    'ulid' => $payment->ulid,
                    'method' => $payment->method->value,
                    'gateway' => $payment->gateway,
                    'status' => $payment->status->value,
                    'amount_cents' => $payment->amount_cents,
                    'refunded_amount_cents' => $payment->refunded_amount_cents,
                    'currency' => $payment->currency,
                    'amount_formatted' => Money::format($payment->amount_cents, $payment->currency),
                    'refunded_amount_formatted' => Money::format($payment->refunded_amount_cents, $payment->currency),
                    'paid_at' => $payment->paid_at?->toIso8601String(),
                    'refunded_at' => $payment->refunded_at?->toIso8601String(),
                    'notes' => $payment->notes,
                ])->all(),
                'shipments' => $order->shipments->map(fn (Shipment $shipment): array => [
                    'id' => $shipment->id,
                    'carrier' => $shipment->carrier,
                    'service' => $shipment->service,
                    'tracking_number' => $shipment->tracking_number,
                    'tracking_url' => $shipment->tracking_url,
                    'status' => $shipment->status->value,
                    'shipped_at' => $shipment->shipped_at?->toIso8601String(),
                    'delivered_at' => $shipment->delivered_at?->toIso8601String(),
                    'notes' => $shipment->notes,
                ])->all(),
            ],
            'can' => [
                'manage' => Gate::allows('orders.manage'),
                'refund' => Gate::allows('orders.refund'),
            ],
            'meta' => [
                'title' => 'Order '.$order->order_number,
                'description' => 'Order details and fulfilment.',
            ],
        ]);
    }

    public function approve(Request $request, Order $order): RedirectResponse
    {
        try {
            $this->approveOrder->handle($order, $request->user());
        } catch (InvalidOrderTransitionException $exception) {
            throw ValidationException::withMessages(['order' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Order approved.']);

        return back();
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->cancelOrder->handle($order, $validated['reason'] ?? null, $request->user());
        } catch (InvalidOrderTransitionException $exception) {
            throw ValidationException::withMessages(['order' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Order cancelled.']);

        return back();
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(OrderStatus::values())],
            'transition' => ['nullable', Rule::in(OrderStatus::values())],
        ]);

        $targetValue = $validated['transition'] ?? $validated['status'] ?? null;

        if ($targetValue === null) {
            throw ValidationException::withMessages(['status' => 'Select a status.']);
        }

        $target = OrderStatus::from($targetValue);

        if (in_array($target, [OrderStatus::Cancelled, OrderStatus::Refunded], true)) {
            throw ValidationException::withMessages(['status' => 'Use the cancel or refund action for this status.']);
        }

        try {
            $this->transitionOrderStatus->handle($order, $target, $request->user());
        } catch (InvalidOrderTransitionException $exception) {
            throw ValidationException::withMessages(['status' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Order status updated.']);

        return back();
    }

    public function recordPayment(Request $request, Order $order): RedirectResponse
    {
        $this->recordPayment->handle($order, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Payment recorded.']);

        return back();
    }

    public function refund(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'amount_cents' => ['nullable', 'integer', 'min:1'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'restock' => ['sometimes', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if (isset($validated['amount_cents'])) {
            $amountCents = (int) $validated['amount_cents'];
        } elseif (isset($validated['amount'])) {
            try {
                $amountCents = Money::parseToCents($validated['amount']);
            } catch (\InvalidArgumentException) {
                throw ValidationException::withMessages(['amount' => 'Enter a valid refund amount.']);
            }
        } else {
            throw ValidationException::withMessages(['amount' => 'A refund amount is required.']);
        }

        $this->refundOrder->handle(
            $order,
            $amountCents,
            (bool) ($validated['restock'] ?? false),
            $validated['reason'] ?? null,
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Refund processed.']);

        return back();
    }

    public function storeShipment(Request $request, Order $order): RedirectResponse
    {
        $this->shipments->create($order, $request->only([
            'carrier', 'service', 'tracking_number', 'tracking_url', 'notes', 'status',
        ]), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Shipment created.']);

        return back();
    }

    public function updateShipment(Request $request, Order $order, Shipment $shipment): RedirectResponse
    {
        abort_unless($shipment->order_id === $order->id, 404);

        $this->shipments->update($shipment, $request->only([
            'carrier', 'service', 'tracking_number', 'tracking_url', 'notes', 'status',
        ]), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Shipment updated.']);

        return back();
    }

    public function bookZrExpressShipment(Request $request, Order $order, CreateZrExpressShipment $booking): RedirectResponse
    {
        $shipment = $booking->handle($order, $request->only(['amount']), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ZR Express shipment is recorded with tracking reference '.$shipment->tracking_number.'.']);

        return back();
    }

    public function syncZrExpressShipment(Request $request, Order $order, Shipment $shipment, SyncZrExpressShipment $sync): RedirectResponse
    {
        abort_unless($shipment->order_id === $order->id, 404);

        $sync->handle($order, $shipment, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'ZR Express shipment status synchronized.']);

        return back();
    }

    public function invoice(Order $order): \Illuminate\Http\Response
    {
        $order->load(['items', 'addresses', 'payments', 'shipments', 'coupon', 'shippingMethod']);

        return response()->view('admin.orders.invoice', [
            'order' => $order,
            'store' => app(StoreSettingService::class)->all(),
        ]);
    }

    public function packingSlip(Order $order): \Illuminate\Http\Response
    {
        $order->load(['items', 'addresses', 'shipments']);

        return response()->view('admin.orders.packing-slip', [
            'order' => $order,
            'store' => app(StoreSettingService::class)->all(),
        ]);
    }

    private function queryString(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
