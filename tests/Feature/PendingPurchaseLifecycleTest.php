<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Card;
use App\Models\CardCondition;
use App\Models\CardPrinting;
use App\Models\CardRarity;
use App\Models\CardSet;
use App\Models\Cart;
use App\Models\Language;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductSingleDetail;
use App\Models\Role;
use App\Models\ShippingMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PendingPurchaseLifecycleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{card: Card, product: Product}
     */
    private function createCardProduct(int $stock = 5, int $price = 1000): array
    {
        $card = Card::factory()->create();
        $printing = CardPrinting::factory()->create([
            'card_id' => $card->id,
            'card_set_id' => CardSet::factory()->create()->id,
            'rarity_id' => CardRarity::factory()->create()->id,
            'language_id' => Language::factory()->create()->id,
        ]);
        $product = Product::factory()->create([
            'stock_quantity' => $stock,
            'price_cents' => $price,
        ]);
        ProductSingleDetail::create([
            'product_id' => $product->id,
            'card_printing_id' => $printing->id,
            'condition_id' => CardCondition::factory()->create()->id,
        ]);

        return ['card' => $card, 'product' => $product];
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $role = Role::create([
            'name' => 'admin',
            'label' => 'Administrator',
            'is_system' => true,
        ]);
        $admin->roles()->attach($role);

        return $admin;
    }

    /**
     * @return array{0: User, 1: Order}
     */
    private function purchase(Product $product, int $quantity = 1): array
    {
        $user = User::factory()->create();
        $cart = Cart::forUser($user);
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price_cents' => $product->price_cents,
        ]);

        $shippingMethod = ShippingMethod::factory()->create([
            'is_active' => true,
            'rate_cents' => 0,
        ]);

        $response = $this->actingAs($user)->post(route('checkout.store'), [
            'payment_method' => 'manual',
            'shipping_method_id' => $shippingMethod->id,
            'shipping' => [
                'first_name' => 'Test',
                'last_name' => 'Customer',
                'line_1' => '1 Main St',
                'city' => 'Springfield',
                'postal_code' => '12345',
                'country' => 'US',
            ],
        ]);

        $order = Order::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('orders.confirmation', $order));

        return [$user, $order];
    }

    public function test_active_card_and_product_are_visible_on_public_pages(): void
    {
        ['card' => $card, 'product' => $product] = $this->createCardProduct();

        $this->get(route('products.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('storefront/products/index')
                ->has('products.data', 1)
                ->where('products.data.0.ulid', $product->ulid));

        $this->get(route('products.show', $product))->assertOk();
        $this->get(route('cards.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('cards.data', 1));
        $this->get(route('cards.show', $card))->assertOk();
    }

    public function test_purchase_marks_card_product_pending_purchase_and_hides_them(): void
    {
        ['card' => $card, 'product' => $product] = $this->createCardProduct();

        [, $order] = $this->purchase($product);

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertSame(Card::STATUS_PENDING_PURCHASE, $card->fresh()->status);
        $this->assertSame(ProductStatus::PendingPurchase, $product->fresh()->status);
        $this->assertSame(4, $product->fresh()->stock_quantity);
        $this->assertSame(1000, $order->grand_total_cents);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'status' => PaymentStatus::Pending->value,
            'amount_cents' => 1000,
        ]);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('storefront/products/index')
                ->has('products.data', 0));

        $this->get(route('products.show', $product))->assertNotFound();
        $this->get(route('cards.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('cards.data', 0));
        $this->get(route('cards.show', $card))->assertNotFound();
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_admin_approval_confirms_order_decrements_stock_and_restores_public_status(): void
    {
        ['card' => $card, 'product' => $product] = $this->createCardProduct(stock: 5);
        [, $order] = $this->purchase($product);

        $this->actingAs($this->admin())
            ->post(route('admin.orders.approve', $order))
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertNotNull($order->confirmed_at);
        $this->assertSame(4, $product->fresh()->stock_quantity);
        $this->assertSame(Card::STATUS_ACTIVE, $card->fresh()->status);
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'quantity_delta' => -1,
            'quantity_before' => 5,
            'quantity_after' => 4,
            'type' => 'sale',
        ]);

        $this->get(route('cards.show', $card))->assertOk();
        $this->get(route('products.show', $product))->assertOk();
    }

    public function test_admin_cancellation_restores_card_visibility_without_changing_stock(): void
    {
        ['card' => $card, 'product' => $product] = $this->createCardProduct(stock: 5);
        [, $order] = $this->purchase($product);

        $this->actingAs($this->admin())
            ->post(route('admin.orders.cancel', $order))
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertNotNull($order->cancelled_at);
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame(Card::STATUS_ACTIVE, $card->fresh()->status);
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);

        $this->get(route('cards.show', $card))->assertOk();
        $this->get(route('products.show', $product))->assertOk();
        $this->get(route('products.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('products.data', 1));
    }

    public function test_cancelling_confirmed_order_restores_stock(): void
    {
        ['card' => $card, 'product' => $product] = $this->createCardProduct(stock: 5);
        [, $order] = $this->purchase($product);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.orders.approve', $order))->assertRedirect();
        $this->assertSame(4, $product->fresh()->stock_quantity);

        $this->actingAs($admin)->post(route('admin.orders.cancel', $order))->assertRedirect();

        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->restocked_at);
        $this->assertSame(Card::STATUS_ACTIVE, $card->fresh()->status);
    }

    public function test_card_stays_hidden_while_another_pending_order_exists(): void
    {
        ['card' => $card, 'product' => $product] = $this->createCardProduct(stock: 5);
        [, $firstOrder] = $this->purchase($product);

        $secondOrder = Order::factory()->create();
        OrderItem::create([
            'order_id' => $secondOrder->id,
            'product_id' => $product->id,
            'card_id' => $card->id,
            'product_name' => $product->name,
            'product_slug' => $product->slug,
            'sku' => $product->sku,
            'product_type' => $product->type,
            'unit_price_cents' => $product->price_cents,
            'quantity' => 1,
            'line_total_cents' => $product->price_cents,
        ]);

        $this->assertSame(Card::STATUS_PENDING_PURCHASE, $card->fresh()->status);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.orders.cancel', $firstOrder))->assertRedirect();

        $this->assertSame(Card::STATUS_PENDING_PURCHASE, $card->fresh()->status);
        $this->assertSame(ProductStatus::PendingPurchase, $product->fresh()->status);
        $this->get(route('cards.show', $card))->assertNotFound();

        $this->actingAs($admin)->post(route('admin.orders.cancel', $secondOrder))->assertRedirect();

        $this->assertSame(Card::STATUS_ACTIVE, $card->fresh()->status);
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->get(route('cards.show', $card))->assertOk();
    }

    public function test_pending_purchase_products_cannot_be_added_to_cart_or_reordered(): void
    {
        ['product' => $product] = $this->createCardProduct(stock: 5);
        $this->purchase($product);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertNotFound();
    }

    public function test_non_admin_cannot_approve_or_cancel_orders(): void
    {
        ['product' => $product] = $this->createCardProduct();
        [$user, $order] = $this->purchase($product);

        $this->actingAs($user)->post(route('admin.orders.approve', $order))->assertForbidden();
        $this->actingAs($user)->post(route('admin.orders.cancel', $order))->assertForbidden();
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_admin_status_endpoint_approves_and_rejects_direct_cancellation(): void
    {
        ['product' => $product] = $this->createCardProduct();
        [, $order] = $this->purchase($product);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => 'confirmed'])
            ->assertRedirect();
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => 'cancelled'])
            ->assertSessionHasErrors('status');
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }
}
