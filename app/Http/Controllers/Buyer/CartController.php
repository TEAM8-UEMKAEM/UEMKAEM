<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index()
    {
        $cart = session()->get('cart', []);
        $items = [];
        $total = 0;
        $itemCount = 0;

        foreach ($cart as $productId => $item) {
            $product = Product::published()->find($productId);

            if (!$product) {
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
            $itemCount += $quantity;
        }

        return view('buyer.cart.index', compact(
            'items',
            'total',
            'itemCount'
        ));
    }

    public function store(Request $request, Product $product)
    {
        abort_unless($product->status === 'published', 404);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $quantity = (int) $validated['quantity'];

        if ($quantity > $product->stock) {
            return back()->withErrors([
                'quantity' => 'Jumlah melebihi stok produk.',
            ]);
        }

        $cart = session()->get('cart', []);
        $currentQuantity = (int) ($cart[$product->id]['quantity'] ?? 0);

        if ($currentQuantity + $quantity > $product->stock) {
            return back()->withErrors([
                'quantity' => 'Jumlah produk di keranjang melebihi stok tersedia.',
            ]);
        }

        $cart[$product->id] = [
            'quantity' => $currentQuantity + $quantity,
        ];

        session()->put('cart', $cart);

        return redirect()->route('buyer.cart.index')
            ->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $quantity = (int) $validated['quantity'];
        $cart = session()->get('cart', []);

        if (!isset($cart[$product->id])) {
            return back()->with('error', 'Produk tidak ditemukan di keranjang.');
        }

        if ($product->status !== 'published' || $quantity > $product->stock) {
            return back()->withErrors([
                'quantity' => 'Jumlah melebihi stok tersedia atau produk tidak tersedia.',
            ]);
        }

        $cart[$product->id]['quantity'] = $quantity;

        session()->put('cart', $cart);

        return back()->with('success', 'Keranjang berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        $cart = session()->get('cart', []);

        unset($cart[$product->id]);

        session()->put('cart', $cart);

        return back()->with('success', 'Produk berhasil dihapus dari keranjang.');
    }
}
