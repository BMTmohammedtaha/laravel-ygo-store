<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Notifications\CustomerAccountStatusChanged;
use App\Services\ActivityLogger;
use App\Services\Content\StoreSettingService;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $this->queryString($request, 'search');
        $status = $this->queryString($request, 'status');

        $query = User::query()
            ->customers()
            ->withCount('orders')
            ->latest('id');

        if ($search !== null) {
            $like = '%'.$search.'%';
            $query->where(function (Builder $builder) use ($like): void {
                $builder->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $customers = $query->paginate(20)->withQueryString()->through(fn (User $customer): array => [
            'id' => $customer->id,
            'name' => $customer->name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'is_active' => $customer->is_active,
            'orders_count' => $customer->orders_count,
            'last_login_at' => $customer->last_login_at?->toIso8601String(),
            'created_at' => $customer->created_at?->toIso8601String(),
        ]);

        return Inertia::render('admin/customers/index', [
            'customers' => $customers,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'can' => [
                'manage' => Gate::allows('customers.manage'),
            ],
        ]);
    }

    public function show(User $user, StoreSettingService $settings): Response
    {
        abort_if($user->isStaff(), 404);

        $user->load(['roles:id,name,label', 'addresses']);
        $currency = (string) $settings->get('currency.code', 'DZD');

        $ordersCount = $user->orders()->count();
        $ordersValueCents = (int) $user->orders()
            ->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value])
            ->sum('grand_total_cents');
        $lastOrderAt = $user->orders()->max('placed_at');

        $recentOrders = $user->orders()
            ->latest('placed_at')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (Order $order): array => [
                'ulid' => $order->ulid,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'grand_total_cents' => $order->grand_total_cents,
                'grand_total_formatted' => Money::format($order->grand_total_cents, $order->currency),
                'currency' => $order->currency,
                'placed_at' => $order->placed_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('admin/customers/show', [
            'customer' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_active' => $user->is_active,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'last_login_at' => $user->last_login_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
                'roles' => $user->roles->map(fn ($role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'label' => $role->label,
                ])->all(),
                'orders_count' => $ordersCount,
                'orders_value_cents' => $ordersValueCents,
                'orders_value_formatted' => Money::format($ordersValueCents, $currency),
                'last_order_at' => $lastOrderAt !== null ? (string) $lastOrderAt : null,
                'addresses' => $user->addresses->map(fn ($address): array => [
                    'id' => $address->id,
                    'label' => $address->label,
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
                    'is_default_shipping' => $address->is_default_shipping,
                    'is_default_billing' => $address->is_default_billing,
                ])->all(),
                'recent_orders' => $recentOrders,
            ],
            'can' => [
                'manage' => Gate::allows('customers.manage'),
            ],
        ]);
    }

    public function status(Request $request, User $user, ActivityLogger $activity): RedirectResponse
    {
        abort_if($user->isStaff(), 404);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $previous = (bool) $user->is_active;
        $next = (bool) $validated['is_active'];

        if ($previous !== $next) {
            $user->forceFill(['is_active' => $next])->save();

            $activity->log(
                'customer.status_changed',
                $next ? 'Customer reactivated' : 'Customer deactivated',
                $user,
                ['is_active' => $next, 'previous' => $previous],
            );

            $user->notify(new CustomerAccountStatusChanged($user, $next));
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $next ? 'Customer account reactivated.' : 'Customer account deactivated.',
        ]);

        return back();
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
