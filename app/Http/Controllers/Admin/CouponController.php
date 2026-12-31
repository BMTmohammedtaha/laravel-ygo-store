<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponScope;
use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\ProductCategory;
use App\Services\ActivityLogger;
use App\Services\Content\StoreSettingService;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    public function index(Request $request, StoreSettingService $settings): Response
    {
        $status = $this->queryString($request, 'status');
        $search = $this->queryString($request, 'search');
        $currency = (string) $settings->get('currency.code', 'DZD');
        $now = now();

        $query = Coupon::query()
            ->withCount(['usages as valid_usages_count' => fn (Builder $q) => $q
                ->whereHas('order', fn (Builder $oq) => $oq->where('status', '!=', OrderStatus::Cancelled->value))])
            ->latest('id');

        if ($search !== null) {
            $query->where('code', 'like', '%'.strtoupper($search).'%');
        }

        match ($status) {
            'inactive' => $query->where('is_active', false),
            'scheduled' => $query->where('is_active', true)->whereNotNull('starts_at')->where('starts_at', '>', $now),
            'expired' => $query->whereNotNull('expires_at')->where('expires_at', '<', $now),
            'active' => $query->where('is_active', true)
                ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
                ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now)),
            default => null,
        };

        $coupons = $query->paginate(20)->withQueryString()->through(function (Coupon $coupon) use ($currency, $now): array {
            $computedStatus = $this->computedStatus($coupon, $now);

            return [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'description' => $coupon->description,
                'type' => $coupon->type->value,
                'value' => $coupon->value,
                'value_formatted' => $coupon->type === CouponType::Percentage
                    ? Money::bpsToPercent($coupon->value).'%'
                    : Money::format($coupon->value, $currency),
                'scope' => $coupon->scope->value,
                'usage_limit' => $coupon->usage_limit,
                'per_user_limit' => $coupon->per_user_limit,
                'valid_usages_count' => (int) $coupon->getAttribute('valid_usages_count'),
                'starts_at' => $coupon->starts_at?->toIso8601String(),
                'expires_at' => $coupon->expires_at?->toIso8601String(),
                'is_active' => $coupon->is_active,
                'computed_status' => $computedStatus,
            ];
        });

        return Inertia::render('admin/coupons/index', [
            'coupons' => $coupons,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/coupons/create', [
            ...$this->formOptions(),
        ]);
    }

    public function store(CouponRequest $request, ActivityLogger $activity): RedirectResponse
    {
        $payload = $request->couponPayload();

        $coupon = DB::transaction(function () use ($payload): Coupon {
            $coupon = Coupon::query()->create($payload['attributes']);
            $coupon->products()->sync($payload['product_ids']);
            $coupon->categories()->sync($payload['category_ids']);

            return $coupon;
        });

        $activity->log('coupon.created', 'Coupon '.$coupon->code.' created', $coupon, [
            'code' => $coupon->code,
            'type' => $coupon->type->value,
            'scope' => $coupon->scope->value,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Coupon created.']);

        return to_route('admin.coupons.show', $coupon);
    }

    public function show(Coupon $coupon, StoreSettingService $settings): Response
    {
        $coupon->load(['products:id,ulid,name,sku,status', 'categories:id,name,parent_id']);
        $currency = (string) $settings->get('currency.code', 'DZD');

        return Inertia::render('admin/coupons/show', [
            'coupon' => $this->serializeCoupon($coupon, $currency),
            'usage' => $this->usageSummary($coupon, $currency),
        ]);
    }

    public function edit(Coupon $coupon, StoreSettingService $settings): Response
    {
        $coupon->load(['products:id,ulid,name,sku,status', 'categories:id,name,parent_id']);
        $currency = (string) $settings->get('currency.code', 'DZD');

        return Inertia::render('admin/coupons/edit', [
            'coupon' => $this->serializeCoupon($coupon, $currency),
            'usage' => $this->usageSummary($coupon, $currency),
            ...$this->formOptions(),
        ]);
    }

    public function update(CouponRequest $request, Coupon $coupon, ActivityLogger $activity): RedirectResponse
    {
        $payload = $request->couponPayload();

        DB::transaction(function () use ($coupon, $payload): void {
            $coupon->update($payload['attributes']);
            $coupon->products()->sync($payload['product_ids']);
            $coupon->categories()->sync($payload['category_ids']);
        });

        $activity->log('coupon.updated', 'Coupon '.$coupon->code.' updated', $coupon, [
            'code' => $coupon->code,
            'type' => $coupon->type->value,
            'scope' => $coupon->scope->value,
            'is_active' => $coupon->is_active,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Coupon updated.']);

        return to_route('admin.coupons.show', $coupon);
    }

    public function destroy(Coupon $coupon, ActivityLogger $activity): RedirectResponse
    {
        if ($coupon->usages()->exists()) {
            throw ValidationException::withMessages([
                'coupon' => 'This coupon has been used and cannot be deleted. Deactivate it instead.',
            ]);
        }

        $code = $coupon->code;

        DB::transaction(function () use ($coupon): void {
            $coupon->products()->detach();
            $coupon->categories()->detach();
            $coupon->delete();
        });

        $activity->log('coupon.deleted', 'Coupon '.$code.' deleted', null, ['code' => $code]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Coupon deleted.']);

        return to_route('admin.coupons.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'types' => CouponType::options(),
            'scopes' => CouponScope::options(),
            'categories' => $this->categoryOptions(),
        ];
    }

    /**
     * @return list<array{id: int, name: string, parent_id: int|null, depth: int}>
     */
    private function categoryOptions(): array
    {
        $all = ProductCategory::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'parent_id']);
        $byParent = $all->groupBy(fn (ProductCategory $cat): int => (int) ($cat->parent_id ?? 0));
        $result = [];

        $walk = function (int $parentId, int $depth) use (&$walk, $byParent, &$result): void {
            foreach ($byParent->get($parentId, collect()) as $category) {
                $result[] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'parent_id' => $category->parent_id,
                    'depth' => $depth,
                ];
                $walk($category->id, $depth + 1);
            }
        };

        $walk(0, 0);

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeCoupon(Coupon $coupon, string $currency): array
    {
        return [
            'id' => $coupon->id,
            'code' => $coupon->code,
            'description' => $coupon->description,
            'type' => $coupon->type->value,
            'value' => $coupon->value,
            'value_input' => $coupon->type === CouponType::Percentage
                ? Money::bpsToPercent($coupon->value)
                : Money::toMajor($coupon->value),
            'value_formatted' => $coupon->type === CouponType::Percentage
                ? Money::bpsToPercent($coupon->value).'%'
                : Money::format($coupon->value, $currency),
            'min_order_cents' => $coupon->min_order_cents,
            'min_order_input' => $coupon->min_order_cents !== null ? Money::toMajor($coupon->min_order_cents) : '',
            'min_order_formatted' => $coupon->min_order_cents !== null ? Money::format($coupon->min_order_cents, $currency) : null,
            'max_discount_cents' => $coupon->max_discount_cents,
            'max_discount_input' => $coupon->max_discount_cents !== null ? Money::toMajor($coupon->max_discount_cents) : '',
            'max_discount_formatted' => $coupon->max_discount_cents !== null ? Money::format($coupon->max_discount_cents, $currency) : null,
            'usage_limit' => $coupon->usage_limit,
            'per_user_limit' => $coupon->per_user_limit,
            'scope' => $coupon->scope->value,
            'product_ids' => $coupon->products->pluck('id')->values()->all(),
            'products' => $coupon->products->map(fn ($product): array => [
                'id' => $product->id,
                'ulid' => $product->ulid,
                'name' => $product->name,
                'sku' => $product->sku,
                'status' => $product->status->value,
            ])->values()->all(),
            'category_ids' => $coupon->categories->pluck('id')->values()->all(),
            'categories' => $coupon->categories->map(fn ($category): array => [
                'id' => $category->id,
                'name' => $category->name,
            ])->values()->all(),
            'starts_at' => $coupon->starts_at?->format('Y-m-d\TH:i'),
            'expires_at' => $coupon->expires_at?->format('Y-m-d\TH:i'),
            'is_active' => $coupon->is_active,
            'computed_status' => $this->computedStatus($coupon, now()),
            'has_usages' => $coupon->usages()->exists(),
            'currency' => $currency,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function usageSummary(Coupon $coupon, string $currency): array
    {
        $validUsages = CouponUsage::query()
            ->with(['order:id,ulid,order_number,status,currency', 'user:id,name,email'])
            ->where('coupon_id', $coupon->id)
            ->whereHas('order', fn (Builder $query) => $query->where('status', '!=', OrderStatus::Cancelled->value))
            ->orderByDesc('used_at')
            ->orderByDesc('id')
            ->get();

        $totalDiscountCents = (int) $validUsages->sum('discount_cents');
        $usedCount = $validUsages->count();

        $perUser = $validUsages
            ->groupBy(fn (CouponUsage $usage): string => (string) ($usage->user_id ?? 'guest'))
            ->map(fn ($rows): array => [
                'user_id' => $rows->first()?->user_id,
                'user_name' => $rows->first()?->user->name ?? 'Guest / Deleted',
                'user_email' => $rows->first()?->user?->email,
                'count' => $rows->count(),
            ])
            ->sortByDesc('count')
            ->values()
            ->all();

        $usages = $validUsages->map(fn (CouponUsage $usage): array => [
            'id' => $usage->id,
            'order_ulid' => $usage->order?->ulid,
            'order_number' => $usage->order?->order_number,
            'order_status' => $usage->order?->status->value,
            'user_id' => $usage->user_id,
            'user_name' => $usage->user->name ?? 'Deleted user',
            'user_email' => $usage->user?->email,
            'discount_cents' => $usage->discount_cents,
            'discount_formatted' => Money::format($usage->discount_cents, $usage->order->currency ?? $currency),
            'used_at' => $usage->used_at?->toIso8601String(),
        ])->all();

        return [
            'valid_count' => $usedCount,
            'remaining' => $coupon->usage_limit !== null ? max(0, $coupon->usage_limit - $usedCount) : null,
            'total_discount_cents' => $totalDiscountCents,
            'total_discount_formatted' => Money::format($totalDiscountCents, $currency),
            'per_user' => $perUser,
            'items' => $usages,
        ];
    }

    private function computedStatus(Coupon $coupon, CarbonInterface $now): string
    {
        if (! $coupon->is_active) {
            return 'inactive';
        }

        if ($coupon->expires_at !== null && $now->gt($coupon->expires_at)) {
            return 'expired';
        }

        if ($coupon->starts_at !== null && $now->lt($coupon->starts_at)) {
            return 'scheduled';
        }

        return 'active';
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
