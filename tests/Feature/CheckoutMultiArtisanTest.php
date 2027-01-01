<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Artisan;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Region;
use App\Models\ShippingRate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutMultiArtisanTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_creates_separate_orders_and_calculates_shipping_per_artisan(): void
    {
        $buyer = User::factory()->create();

        $originA = Region::factory()->create([
            'is_active' => true,
        ]);

        $originB = Region::factory()->create([
            'is_active' => true,
        ]);

        $destination = Region::factory()->create([
            'is_active' => true,
        ]);

        $artisanA = Artisan::factory()->create([
            'region_id' => $originA->id,
        ]);

        $artisanB = Artisan::factory()->create([
            'region_id' => $originB->id,
        ]);

        $category = Category::factory()->create();

        $productA1 = Product::factory()->create([
            'category_id' => $category->id,
            'artisan_id' => $artisanA->id,
            'region_id' => $originA->id,
            'price' => 100000,
            'weight_grams' => 700,
            'stock' => 5,
            'status' => 'published',
        ]);

        $productA2 = Product::factory()->create([
            'category_id' => $category->id,
            'artisan_id' => $artisanA->id,
            'region_id' => $originA->id,
            'price' => 100000,
            'weight_grams' => 600,
            'stock' => 4,
            'status' => 'published',
        ]);

        $productB = Product::factory()->create([
            'category_id' => $category->id,
            'artisan_id' => $artisanB->id,
            'region_id' => $originB->id,
            'price' => 50000,
            'weight_grams' => 500,
            'stock' => 5,
            'status' => 'published',
        ]);

        // Artisan A: berat total 1.300 gram.
        ShippingRate::create([
            'origin_region_id' => $originA->id,
            'destination_region_id' => $destination->id,
            'base_weight_grams' => 1000,
            'base_cost' => 10000,
            'additional_cost_per_kg' => 5000,
            'is_active' => true,
        ]);

        // Artisan B: berat total 1.000 gram.
        ShippingRate::create([
            'origin_region_id' => $originB->id,
            'destination_region_id' => $destination->id,
            'base_weight_grams' => 1000,
            'base_cost' => 12000,
            'additional_cost_per_kg' => 4000,
            'is_active' => true,
        ]);

        $cart = [
            $productA1->id => ['quantity' => 1],
            $productA2->id => ['quantity' => 1],
            $productB->id => ['quantity' => 2],
        ];

        $response = $this
            ->actingAs($buyer)
            ->withSession(['cart' => $cart])
            ->post(route('buyer.checkout.store'), [
                'recipient_name' => 'Pembeli Test',
                'recipient_phone' => '081234567890',
                'shipping_address' => 'Alamat pengiriman untuk pengujian',
                'destination_region_id' => $destination->id,
            ]);

        $response->assertRedirect(route('buyer.orders.index'));

        $orders = Order::query()
            ->where('user_id', $buyer->id)
            ->get();

        $this->assertCount(2, $orders);

        $orderA = $orders->firstWhere('artisan_id', $artisanA->id);
        $orderB = $orders->firstWhere('artisan_id', $artisanB->id);

        $this->assertNotNull($orderA);
        $this->assertNotNull($orderB);

        // Artisan A:
        // Subtotal = Rp200.000
        // Berat = 1.300 gram
        // Ongkir = Rp10.000 + Rp5.000
        // Total = Rp215.000

        $this->assertEquals(15000, $orderA->shipping_cost);
        $this->assertEquals(215000, $orderA->total_amount);
        $this->assertEquals(
            OrderStatus::PENDING_PAYMENT,
            $orderA->status
        );

        // Artisan B:
        // Subtotal = Rp100.000
        // Berat = 1.000 gram
        // Ongkir = Rp12.000
        // Total = Rp112.000

        $this->assertEquals(12000, $orderB->shipping_cost);
        $this->assertEquals(112000, $orderB->total_amount);
        $this->assertEquals(
            OrderStatus::PENDING_PAYMENT,
            $orderB->status
        );

        // Kedua order berasal dari satu proses checkout.
        $this->assertNotEmpty($orderA->checkout_group_code);

        $this->assertEquals(
            $orderA->checkout_group_code,
            $orderB->checkout_group_code
        );

        // Pastikan item masuk ke order artisan yang benar.
        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderA->id,
            'product_id' => $productA1->id,
            'quantity' => 1,
            'subtotal' => 100000,
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderA->id,
            'product_id' => $productA2->id,
            'quantity' => 1,
            'subtotal' => 100000,
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderB->id,
            'product_id' => $productB->id,
            'quantity' => 2,
            'subtotal' => 100000,
        ]);

        // Pastikan stok berkurang sesuai jumlah pembelian.
        $this->assertDatabaseHas('products', [
            'id' => $productA1->id,
            'stock' => 4,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $productA2->id,
            'stock' => 3,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $productB->id,
            'stock' => 3,
        ]);

        // Keranjang harus dikosongkan setelah checkout berhasil.
        $response->assertSessionMissing('cart');
    }

    public function test_checkout_is_rejected_when_shipping_rate_is_missing(): void
    {
        $buyer = User::factory()->create();

        $origin = Region::factory()->create([
            'is_active' => true,
        ]);

        $destination = Region::factory()->create([
            'is_active' => true,
        ]);

        $artisan = Artisan::factory()->create([
            'region_id' => $origin->id,
        ]);

        $category = Category::factory()->create();

        $product = Product::factory()->create([
            'category_id' => $category->id,
            'artisan_id' => $artisan->id,
            'region_id' => $origin->id,
            'price' => 150000,
            'weight_grams' => 750,
            'stock' => 5,
            'status' => 'published',
        ]);

        // Sengaja tidak membuat ShippingRate.

        $response = $this
            ->actingAs($buyer)
            ->withSession([
                'cart' => [
                    $product->id => ['quantity' => 2],
                ],
            ])
            ->post(route('buyer.checkout.store'), [
                'recipient_name' => 'Pembeli Test',
                'recipient_phone' => '081234567890',
                'shipping_address' => 'Alamat pengiriman untuk pengujian',
                'destination_region_id' => $destination->id,
            ]);

        $response->assertSessionHasErrors('shipping');

        // Tidak boleh ada order yang dibuat.
        $this->assertDatabaseCount('orders', 0);

        // Stok harus tetap.
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 5,
        ]);

        // Keranjang harus tetap tersedia agar pembeli bisa mencoba lagi.
        $response->assertSessionHas('cart');
    }
}
