<?php

namespace App\Http\Controllers\Buyer;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Region;
use App\Services\ShippingCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function index()
    {
        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return redirect()
                ->route('buyer.cart.index')
                ->with('error', 'Keranjang masih kosong.');
        }

        $products = Product::published()
            ->whereIn('id', array_keys($cart))
            ->get()
            ->keyBy('id');

        $items = [];
        $total = 0;

        foreach ($cart as $productId => $item) {
            $product = $products->get($productId);

            if (! $product) {
                continue;
            }

            $quantity = (int) $item['quantity'];
            $subtotal = (int) $product->price * $quantity;

            $items[] = [
                'product' => $product,
                'quantity' => $quantity,
                'subtotal' => $subtotal,
            ];

            $total += $subtotal;
        }

        $regions = Region::active()
            ->orderBy('name')
            ->get();

        return view('buyer.checkout.index', compact(
            'items',
            'total',
            'regions'
        ));
    }

    public function store(
        Request $request,
        ShippingCalculator $shippingCalculator
    ) {
        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => ['required', 'string', 'max:2000'],
            'destination_region_id' => [
                'required',
                'integer',
                Rule::exists('regions', 'id')
                    ->where('is_active', true),
            ],
        ]);

        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return redirect()
                ->route('buyer.cart.index')
                ->with('error', 'Keranjang masih kosong.');
        }

        $checkoutGroupCode = (string) Str::uuid();

        DB::transaction(function () use (
            $cart,
            $validated,
            $checkoutGroupCode,
            $shippingCalculator
        ) {
            $products = Product::with(['artisan.region'])
                ->whereIn('id', array_keys($cart))
                ->where('status', 'published')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($cart)) {
                throw ValidationException::withMessages([
                    'cart' => 'Ada produk yang sudah tidak tersedia. Periksa kembali keranjang.',
                ]);
            }

            $groups = [];

            foreach ($cart as $productId => $item) {
                $product = $products->get($productId);
                $quantity = (int) $item['quantity'];

                if ($quantity < 1 || $quantity > $product->stock) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok {$product->name} tidak mencukupi. Perbarui keranjang.",
                    ]);
                }

                if (! $product->artisan_id || ! $product->artisan) {
                    throw ValidationException::withMessages([
                        'cart' => "Produk {$product->name} belum memiliki data artisan.",
                    ]);
                }

                $artisan = $product->artisan;
                $originRegion = $artisan->region;

                if (! $artisan->region_id || ! $originRegion || ! $originRegion->is_active) {
                    throw ValidationException::withMessages([
                        'cart' => "Wilayah asal artisan untuk produk {$product->name} belum tersedia atau tidak aktif.",
                    ]);
                }

                if (! $product->weight_grams || $product->weight_grams <= 0) {
                    throw ValidationException::withMessages([
                        'cart' => "Berat produk {$product->name} belum diatur.",
                    ]);
                }

                $groups[$artisan->id]['artisan'] = $artisan;
                $groups[$artisan->id]['items'][] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'subtotal' => (int) $product->price * $quantity,
                    'weight' => (int) $product->weight_grams * $quantity,
                ];
            }

            foreach ($groups as $artisanId => $group) {
                $subtotal = 0;
                $totalWeight = 0;

                foreach ($group['items'] as $item) {
                    $subtotal += $item['subtotal'];
                    $totalWeight += $item['weight'];
                }

                $shippingCost = $shippingCalculator->calculate(
                    (int) $group['artisan']->region_id,
                    (int) $validated['destination_region_id'],
                    $totalWeight
                );

                $order = Order::create([
                    'user_id' => auth()->id(),
                    'artisan_id' => $artisanId,
                    'checkout_group_code' => $checkoutGroupCode,
                    'destination_region_id' => $validated['destination_region_id'],
                    'total_amount' => $subtotal + $shippingCost,
                    'shipping_cost' => $shippingCost,
                    'status' => OrderStatus::PENDING_PAYMENT,
                    'recipient_name' => $validated['recipient_name'],
                    'recipient_phone' => $validated['recipient_phone'],
                    'shipping_address' => $validated['shipping_address'],
                ]);

                foreach ($group['items'] as $item) {
                    $product = $item['product'];
                    $quantity = $item['quantity'];

                    $order->items()->create([
                        'product_id' => $product->id,
                        'artisan_id' => $artisanId,
                        'product_name' => $product->name,
                        'unit_price' => (int) $product->price,
                        'quantity' => $quantity,
                        'subtotal' => $item['subtotal'],
                    ]);

                    $product->decrement('stock', $quantity);
                }
            }
        });

        session()->forget('cart');

        return redirect()
            ->route('buyer.orders.index')
            ->with(
                'success',
                'Checkout berhasil. Pesanan dibuat terpisah berdasarkan artisan. Silakan periksa daftar pesanan untuk melakukan pembayaran.'
            );
    }
}
