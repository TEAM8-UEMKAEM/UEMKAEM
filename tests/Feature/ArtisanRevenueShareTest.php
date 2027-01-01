<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\RevenueShareStatus;
use App\Models\Artisan;
use App\Models\ArtisanRevenueShare;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\RevenueShareService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArtisanRevenueShareTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function createVerifiedArtisan(string $name = 'Mama Marta', string $slug = 'mama-marta'): Artisan
    {
        $user = User::factory()->create(['name' => $name]);

        return Artisan::create([
            'user_id' => $user->id,
            'name' => $name,
            'slug' => $slug,
            'workshop_name' => 'Sanggar ' . $name,
            'is_verified' => true,
            'verification_status' => 'verified',
        ]);
    }

    public function test_guest_and_regular_user_cannot_access_admin_revenue_shares(): void
    {
        $this->get(route('admin.revenue-shares.index'))->assertRedirect('/login');

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('admin.revenue-shares.index'))->assertForbidden();
    }

    public function test_revenue_share_is_calculated_automatically_when_order_is_completed(): void
    {
        $admin = $this->admin();
        $buyer = User::factory()->create();
        $artisan = $this->createVerifiedArtisan();
        $category = Category::create(['name' => 'Tenun', 'slug' => 'tenun']);
        $product = Product::create([
            'category_id' => $category->id,
            'artisan_id' => $artisan->id,
            'name' => 'Kain Tenun Sumba',
            'slug' => 'kain-tenun-sumba',
            'artisan_name' => $artisan->name,
            'origin' => 'Sumba Timur',
            'price' => 1000000,
            'fair_trade_percent' => 90,
            'stock' => 3,
        ]);

        Setting::setValue(RevenueShareService::PLATFORM_FEE_KEY, '10');

        $order = Order::create([
            'user_id' => $buyer->id,
            'total_amount' => 1000000,
            'status' => OrderStatus::PAID,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'artisan_id' => $artisan->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 1000000,
            'subtotal' => 1000000,
        ]);

        // Belum ada bagi hasil sebelum pesanan selesai
        $this->assertDatabaseCount('artisan_revenue_shares', 0);

        $this->actingAs($admin)
            ->post(route('admin.orders.complete', $order))
            ->assertRedirect(route('admin.revenue-shares.index'));

        $order->refresh();
        $this->assertSame(OrderStatus::COMPLETED, $order->status);
        $this->assertNotNull($order->completed_at);

        $share = ArtisanRevenueShare::where('order_id', $order->id)
            ->where('artisan_id', $artisan->id)
            ->firstOrFail();

        $this->assertSame(1000000, $share->gross_amount);
        $this->assertSame(0, $share->refund_adjustment);
        $this->assertSame(10.0, $share->platform_fee_percent);
        $this->assertSame(100000, $share->platform_fee_amount);
        $this->assertSame(900000, $share->net_artisan_amount);
        $this->assertSame(RevenueShareStatus::AVAILABLE, $share->status);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => 'ArtisanRevenueShare',
            'auditable_id' => $share->id,
            'action' => 'calculated',
        ]);

        // Admin & Artisan bisa melihat rincian transparan
        $this->actingAs($admin)
            ->get(route('admin.revenue-shares.show', $share))
            ->assertOk()
            ->assertSee('Rp 1.000.000')
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 900.000');

        $this->actingAs($artisan->user)
            ->get(route('artisan.earnings.index'))
            ->assertOk()
            ->assertSee('Rp 900.000');
    }

    public function test_multi_artisan_order_with_partial_refund_allocates_proportionally_and_is_idempotent(): void
    {
        $buyer = User::factory()->create();
        $artisanA = $this->createVerifiedArtisan('Artisan A', 'artisan-a');
        $artisanB = $this->createVerifiedArtisan('Artisan B', 'artisan-b');

        Setting::setValue(RevenueShareService::PLATFORM_FEE_KEY, '10');

        $order = Order::create([
            'user_id' => $buyer->id,
            'total_amount' => 1000000,
            'status' => OrderStatus::PAID,
        ]);

        // Artisan A: 600.000 (60%), Artisan B: 400.000 (40%)
        OrderItem::create([
            'order_id' => $order->id,
            'artisan_id' => $artisanA->id,
            'product_name' => 'Produk A',
            'quantity' => 1,
            'unit_price' => 600000,
            'subtotal' => 600000,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'artisan_id' => $artisanB->id,
            'product_name' => 'Produk B',
            'quantity' => 2,
            'unit_price' => 200000,
            'subtotal' => 400000,
        ]);

        // Selesaikan pesanan -> hitung otomatis via model event
        $order->update(['status' => OrderStatus::COMPLETED]);
        $this->assertDatabaseCount('artisan_revenue_shares', 2);

        // Terapkan refund sebagian sebesar Rp 200.000 -> A mendapat refund_adj 120.000, B mendapat 80.000
        $order->update([
            'status' => OrderStatus::PARTIALLY_REFUNDED,
            'refunded_amount' => 200000,
        ]);

        // Panggil ulang untuk memastikan idempoten (tidak menggandakan baris)
        app(RevenueShareService::class)->calculateForOrder($order->fresh());
        $this->assertDatabaseCount('artisan_revenue_shares', 2);

        $shareA = ArtisanRevenueShare::where('order_id', $order->id)->where('artisan_id', $artisanA->id)->firstOrFail();
        $shareB = ArtisanRevenueShare::where('order_id', $order->id)->where('artisan_id', $artisanB->id)->firstOrFail();

        // A: 600.000 - 120.000 = 480.000; fee 10% = 48.000; net = 432.000
        $this->assertSame(120000, $shareA->refund_adjustment);
        $this->assertSame(48000, $shareA->platform_fee_amount);
        $this->assertSame(432000, $shareA->net_artisan_amount);

        // B: 400.000 - 80.000 = 320.000; fee 10% = 32.000; net = 288.000
        $this->assertSame(80000, $shareB->refund_adjustment);
        $this->assertSame(32000, $shareB->platform_fee_amount);
        $this->assertSame(288000, $shareB->net_artisan_amount);
    }

    public function test_admin_can_configure_platform_fee_percent_in_settings(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'labor_hourly_rate' => 25000,
                'platform_fee_percent' => 8.5,
            ])
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('8.5', Setting::getValue(RevenueShareService::PLATFORM_FEE_KEY));
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => 'Setting',
            'action' => 'created',
        ]);
    }

    public function test_buyer_confirm_receipt_pbi27_triggers_automated_revenue_share_pbi40(): void
    {
        $buyer = User::factory()->create();
        $artisan = $this->createVerifiedArtisan('Pak Joko', 'pak-joko');
        Setting::setValue(RevenueShareService::PLATFORM_FEE_KEY, '10');

        $order = Order::create([
            'user_id' => $buyer->id,
            'total_amount' => 750000,
            'status' => OrderStatus::DELIVERED,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'artisan_id' => $artisan->id,
            'product_name' => 'Mangkuk Kayu Jati',
            'quantity' => 1,
            'unit_price' => 750000,
            'subtotal' => 750000,
        ]);

        $this->assertDatabaseCount('artisan_revenue_shares', 0);

        $this->actingAs($buyer)
            ->post(route('buyer.orders.confirm-receipt', $order->id))
            ->assertRedirect(route('buyer.orders.show', $order->id));

        $order->refresh();
        $this->assertSame(OrderStatus::COMPLETED, $order->status);

        $share = ArtisanRevenueShare::where('order_id', $order->id)
            ->where('artisan_id', $artisan->id)
            ->firstOrFail();

        $this->assertSame(750000, $share->gross_amount);
        $this->assertSame(75000, $share->platform_fee_amount);
        $this->assertSame(675000, $share->net_artisan_amount);
        $this->assertSame(RevenueShareStatus::AVAILABLE, $share->status);
    }
}
