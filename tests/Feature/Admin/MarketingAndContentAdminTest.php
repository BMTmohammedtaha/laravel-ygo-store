<?php

namespace Tests\Feature\Admin;

use App\Enums\ContactMessageStatus;
use App\Enums\CouponScope;
use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Models\Banner;
use App\Models\Cart;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\HomepageSection;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\User;
use App\Services\Checkout\CouponService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MarketingAndContentAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_coupon_crud_scope_sync_usage_display_delete_guard_and_checkout(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create();
        $customer->assignRole(Role::CUSTOMER);

        $category = ProductCategory::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id, 'price_cents' => 2000, 'stock_quantity' => 5]);
        $otherProduct = Product::factory()->create(['price_cents' => 1000, 'stock_quantity' => 5]);

        // Percentage validation rejects > 100.
        $this->actingAs($admin)->post('/admin/coupons', [
            'code' => 'bad',
            'type' => 'percentage',
            'value' => '120',
            'scope' => 'all',
            'is_active' => true,
        ])->assertSessionHasErrors('value');

        // Expires before starts rejected.
        $this->actingAs($admin)->post('/admin/coupons', [
            'code' => 'bad2',
            'type' => 'fixed',
            'value' => '5.00',
            'scope' => 'all',
            'starts_at' => now()->addDays(5)->toDateTimeString(),
            'expires_at' => now()->addDays(1)->toDateTimeString(),
            'is_active' => true,
        ])->assertSessionHasErrors('expires_at');

        // Create percentage coupon scoped to product.
        $this->actingAs($admin)->post('/admin/coupons', [
            'code' => '  save15  ',
            'description' => '15% off target product',
            'type' => 'percentage',
            'value' => '15.00',
            'min_order' => '10.00',
            'max_discount' => '20.00',
            'usage_limit' => 5,
            'per_user_limit' => 1,
            'scope' => 'products',
            'product_ids' => [$product->id],
            'is_active' => true,
        ])->assertSessionHasNoErrors();

        $coupon = Coupon::query()->where('code', 'SAVE15')->firstOrFail();
        $this->assertSame(CouponType::Percentage, $coupon->type);
        $this->assertSame(1500, $coupon->value);
        $this->assertSame(1000, $coupon->min_order_cents);
        $this->assertSame(2000, $coupon->max_discount_cents);
        $this->assertSame([$product->id], $coupon->products()->pluck('products.id')->all());

        // End-to-end CouponService validation on cart with eligible product.
        $cart = Cart::factory()->create(['user_id' => $customer->id]);
        $cart->items()->create(['product_id' => $product->id, 'quantity' => 1, 'unit_price_cents' => 2000]);
        $cart->items()->create(['product_id' => $otherProduct->id, 'quantity' => 1, 'unit_price_cents' => 1000]);
        $result = app(CouponService::class)->validateCode('save15', $customer, $cart);
        $this->assertTrue($result->isValid());
        $this->assertSame(300, $result->discountCents);

        // Update scope to categories clears old product pivots.
        $this->actingAs($admin)->put('/admin/coupons/'.$coupon->id, [
            'code' => 'SAVE15',
            'type' => 'fixed',
            'value' => '5.50',
            'scope' => 'categories',
            'category_ids' => [$category->id],
            'is_active' => true,
        ])->assertRedirect('/admin/coupons/'.$coupon->id);

        $coupon->refresh();
        $this->assertSame(CouponScope::Categories, $coupon->scope);
        $this->assertSame(550, $coupon->value);
        $this->assertSame([], $coupon->products()->pluck('products.id')->all());
        $this->assertSame([$category->id], $coupon->categories()->pluck('product_categories.id')->all());

        // Usage summary excludes cancelled orders; delete blocked once usages exist.
        $paidOrder = Order::factory()->create(['user_id' => $customer->id, 'status' => OrderStatus::Confirmed]);
        $cancelledOrder = Order::factory()->create(['user_id' => $customer->id, 'status' => OrderStatus::Cancelled]);
        CouponUsage::query()->create(['coupon_id' => $coupon->id, 'user_id' => $customer->id, 'order_id' => $paidOrder->id, 'discount_cents' => 550, 'used_at' => now()]);
        CouponUsage::query()->create(['coupon_id' => $coupon->id, 'user_id' => $customer->id, 'order_id' => $cancelledOrder->id, 'discount_cents' => 550, 'used_at' => now()]);

        $this->actingAs($admin)->get('/admin/coupons/'.$coupon->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('usage.valid_count', 1)
                ->has('usage.items', 1));

        $this->actingAs($admin)->delete('/admin/coupons/'.$coupon->id)
            ->assertSessionHasErrors('coupon');
        $this->assertDatabaseHas('coupons', ['id' => $coupon->id]);

        // Status filter index checks.
        Coupon::factory()->create(['code' => 'FUTURE1', 'is_active' => true, 'starts_at' => now()->addDay()]);
        Coupon::factory()->create(['code' => 'OLD1', 'is_active' => true, 'expires_at' => now()->subDay()]);
        Coupon::factory()->create(['code' => 'OFF1', 'is_active' => false]);

        $this->actingAs($admin)->get('/admin/coupons?status=scheduled')->assertInertia(fn (Assert $p) => $p->where('coupons.total', 1));
        $this->actingAs($admin)->get('/admin/coupons?status=expired')->assertInertia(fn (Assert $p) => $p->where('coupons.total', 1));
        $this->actingAs($admin)->get('/admin/coupons?status=inactive')->assertInertia(fn (Assert $p) => $p->where('coupons.total', 1));

        // Unused coupon can be deleted and detaches pivots.
        $unused = Coupon::factory()->create(['code' => 'UNUSED1', 'scope' => CouponScope::Products]);
        $unused->products()->attach($product->id);
        $this->actingAs($admin)->delete('/admin/coupons/'.$unused->id)->assertRedirect('/admin/coupons');
        $this->assertDatabaseMissing('coupons', ['id' => $unused->id]);
        $this->assertDatabaseMissing('coupon_product', ['coupon_id' => $unused->id]);

        // Customer cannot access coupons admin.
        $this->actingAs($customer)->get('/admin/coupons')->assertForbidden();
    }

    public function test_banner_crud_image_cleanup_validation_and_homepage_reflection(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        // Reject javascript: and protocol-relative links.
        $this->actingAs($admin)->post('/admin/banners', [
            'title' => 'Bad Banner',
            'image' => UploadedFile::fake()->image('hero.png', 1200, 600),
            'link_url' => 'javascript:alert(1)',
            'placement' => 'home_hero',
            'sort_order' => 0,
            'is_active' => true,
        ])->assertSessionHasErrors('link_url');

        $this->actingAs($admin)->post('/admin/banners', [
            'title' => 'Bad Proto',
            'image' => UploadedFile::fake()->image('hero.png', 1200, 600),
            'link_url' => '//evil.example.com',
            'placement' => 'home_hero',
            'sort_order' => 0,
            'is_active' => true,
        ])->assertSessionHasErrors('link_url');

        // Create valid banner with internal path.
        $this->actingAs($admin)->post('/admin/banners', [
            'title' => 'Spring Promo',
            'image' => UploadedFile::fake()->image('hero.png', 1200, 600),
            'link_url' => '/products',
            'placement' => 'home_hero',
            'sort_order' => 1,
            'is_active' => true,
        ])->assertSessionHasNoErrors();

        $banner = Banner::query()->firstOrFail();
        $firstPath = $banner->image_path;
        Storage::disk('public')->assertExists($firstPath);

        // Storefront homepage reflects banner.
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('banners.0.title', 'Spring Promo'));

        // Replace image deletes old file.
        $this->actingAs($admin)->put('/admin/banners/'.$banner->id, [
            'title' => 'Spring Promo Updated',
            'image' => UploadedFile::fake()->image('hero2.jpg', 1200, 600),
            'link_url' => 'https://example.com/sale',
            'placement' => 'home_hero',
            'sort_order' => 1,
            'is_active' => true,
        ])->assertSessionHasNoErrors();

        $banner->refresh();
        $secondPath = $banner->image_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // Delete removes file and row.
        $this->actingAs($admin)->delete('/admin/banners/'.$banner->id)->assertRedirect('/admin/banners');
        Storage::disk('public')->assertMissing($secondPath);
        $this->assertDatabaseMissing('banners', ['id' => $banner->id]);
    }

    public function test_homepage_sections_and_product_lookup_endpoint(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create();
        $customer->assignRole(Role::CUSTOMER);

        $p1 = Product::factory()->create(['name' => 'Dark Magician', 'sku' => 'DM-001']);
        Product::factory()->draft()->create(['name' => 'Dark Draft', 'sku' => 'DM-002']);

        // Lookup permission and results.
        $this->actingAs($customer)->getJson('/admin/products/lookup?q=dark')->assertForbidden();
        $this->actingAs($admin)->getJson('/admin/products/lookup?q=dark')
            ->assertOk()
            ->assertJsonPath('data.0.id', $p1->id)
            ->assertJsonCount(2, 'data');

        // Reject unknown config key.
        $this->actingAs($admin)->post('/admin/homepage-sections', [
            'type' => 'featured_products',
            'title' => 'Featured',
            'sort_order' => 0,
            'is_active' => true,
            'config' => ['limit' => 8, 'unexpected' => true],
        ])->assertSessionHasErrors('config');

        // custom_products requires product_ids.
        $this->actingAs($admin)->post('/admin/homepage-sections', [
            'type' => 'custom_products',
            'title' => 'Custom',
            'sort_order' => 0,
            'is_active' => true,
            'config' => ['product_ids' => []],
        ])->assertSessionHasErrors('config.product_ids');

        // Create best_sellers and custom_products sections.
        $this->actingAs($admin)->post('/admin/homepage-sections', [
            'type' => 'best_sellers',
            'title' => 'Best sellers',
            'sort_order' => 1,
            'is_active' => true,
            'config' => ['limit' => 6],
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post('/admin/homepage-sections', [
            'type' => 'custom_products',
            'title' => 'Staff picks',
            'sort_order' => 0,
            'is_active' => true,
            'config' => ['product_ids' => [$p1->id, $p1->id]],
        ])->assertSessionHasNoErrors();

        $custom = HomepageSection::query()->where('type', 'custom_products')->firstOrFail();
        $this->assertSame([$p1->id], $custom->config['product_ids']);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('sections.0.title', 'Staff picks')
            ->where('sections.0.items.0.id', $p1->id));
    }

    public function test_pages_crud_reserved_slug_guard_and_public_reflection(): void
    {
        $admin = $this->admin();

        // Reserved page cannot be deleted.
        $reserved = Page::query()->create([
            'slug' => 'faq',
            'title' => 'FAQ',
            'body' => 'Answers',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->actingAs($admin)->delete('/admin/pages/'.$reserved->id)->assertSessionHasErrors('page');
        $this->assertDatabaseHas('pages', ['id' => $reserved->id]);

        // Auto slug from title and publish sets published_at.
        $this->actingAs($admin)->post('/admin/pages', [
            'title' => 'Tournament Rules',
            'slug' => '',
            'body' => '## Rules',
            'is_published' => true,
        ])->assertSessionHasNoErrors();

        $custom = Page::query()->where('slug', 'tournament-rules')->firstOrFail();
        $this->assertNotNull($custom->published_at);

        $this->get('/pages/tournament-rules')->assertOk();

        // Unpublish hides public page.
        $this->actingAs($admin)->put('/admin/pages/'.$custom->id, [
            'title' => 'Tournament Rules',
            'slug' => 'tournament-rules',
            'body' => '## Rules',
            'is_published' => false,
        ])->assertSessionHasNoErrors();
        $this->get('/pages/tournament-rules')->assertNotFound();

        // Custom page deletable.
        $this->actingAs($admin)->delete('/admin/pages/'.$custom->id)->assertRedirect('/admin/pages');
        $this->assertDatabaseMissing('pages', ['id' => $custom->id]);
    }

    public function test_contact_messages_inbox_read_and_status_transitions(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create();
        $msg = ContactMessage::query()->create([
            'user_id' => $customer->id,
            'name' => 'Kaiba',
            'email' => 'kaiba@example.com',
            'subject' => 'Bulk order',
            'message' => 'Need 3 Blue-Eyes.',
            'status' => ContactMessageStatus::New,
        ]);

        $this->actingAs($admin)->get('/admin/contact-messages?status=new')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('unread_count', 1)
                ->where('messages.total', 1));

        $this->actingAs($admin)->get('/admin/contact-messages/'.$msg->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('message.user.id', $customer->id)
                ->where('message.status', 'new'));

        // Mark read sets read_at; idempotent on repeat.
        $this->actingAs($admin)->post('/admin/contact-messages/'.$msg->id.'/read')->assertSessionHasNoErrors();
        $msg->refresh();
        $this->assertSame(ContactMessageStatus::Read, $msg->status);
        $this->assertNotNull($msg->read_at);

        // Update to replied.
        $this->actingAs($admin)->patch('/admin/contact-messages/'.$msg->id, ['status' => 'replied'])->assertSessionHasNoErrors();
        $this->assertSame(ContactMessageStatus::Replied, $msg->fresh()->status);

        // Invalid status rejected.
        $this->actingAs($admin)->patch('/admin/contact-messages/'.$msg->id, ['status' => 'new'])->assertSessionHasErrors('status');
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::ADMIN);

        return $user;
    }
}
