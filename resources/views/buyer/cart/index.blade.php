```php
@extends('layouts.buyer')

@section('title', 'Keranjang Belanja - UEMKAEM')

@section('content')
<div class="max-w-7xl mx-auto px-4 md:px-8 py-10">

    {{-- Header --}}
    <div class="mb-8">
        <a href="{{ route('products.index') }}"
           class="inline-flex items-center gap-2 text-primary hover:text-secondary font-label-md mb-4">
            <span class="material-symbols-outlined text-lg">arrow_back</span>
            Lanjut Belanja
        </a>

        <h1 class="text-3xl md:text-4xl font-extrabold text-primary">
            Keranjang Belanja
        </h1>
        <p class="text-on-surface-variant mt-2">
            Periksa kembali produk kriya pilihanmu sebelum melanjutkan.
        </p>
    </div>

    {{-- Notification --}}
    @if (session('success'))
        <div class="mb-5 p-4 rounded-xl bg-green-50 text-green-800 border border-green-200">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-5 p-4 rounded-xl bg-red-50 text-red-700 border border-red-200">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 p-4 rounded-xl bg-red-50 text-red-700 border border-red-200">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (count($items) > 0)

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            {{-- Product List --}}
            <div class="lg:col-span-2 space-y-4">

                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-bold text-primary">
                        Produk Pilihan
                    </h2>
                    <span class="text-sm text-on-surface-variant">
                        {{ $itemCount }} barang
                    </span>
                </div>

                @foreach ($items as $item)
                    @php
                        $product = $item['product'];
                    @endphp

                    <div class="bg-white rounded-2xl p-4 md:p-5 shadow-sm border border-outline-variant/30">

                        <div class="flex flex-col sm:flex-row gap-5">

                            {{-- Product Image --}}
                            <div class="w-full sm:w-36 h-36 rounded-xl overflow-hidden bg-surface-container-low shrink-0">
                                @if ($product->image)
                                    <img
                                        src="{{ $product->image }}"
                                        alt="{{ $product->name }}"
                                        class="w-full h-full object-cover"
                                    >
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-primary">
                                        <span class="material-symbols-outlined text-5xl">image</span>
                                    </div>
                                @endif
                            </div>

                            {{-- Product Information --}}
                            <div class="flex-1 flex flex-col justify-between gap-4">

                                <div>
                                    <p class="text-xs uppercase tracking-wider text-secondary font-bold mb-1">
                                        {{ $product->category?->name ?? 'Kriya Nusantara' }}
                                    </p>

                                    <h3 class="text-lg font-bold text-primary">
                                        {{ $product->name }}
                                    </h3>

                                    <p class="text-sm text-on-surface-variant mt-1">
                                        {{ $product->artisan_name ?? 'Perajin Nusantara' }}
                                    </p>

                                    <p class="text-primary font-bold mt-2">
                                        Rp {{ number_format($product->price, 0, ',', '.') }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3">

                                    {{-- Update Quantity --}}
                                    <form
                                        action="{{ route('buyer.cart.update', $product->slug) }}"
                                        method="POST"
                                        class="flex items-center gap-2"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <label for="quantity-{{ $product->id }}"
                                               class="text-sm text-on-surface-variant">
                                            Jumlah:
                                        </label>

                                        <input
                                            id="quantity-{{ $product->id }}"
                                            type="number"
                                            name="quantity"
                                            value="{{ $item['quantity'] }}"
                                            min="1"
                                            max="{{ $product->stock }}"
                                            required
                                            class="w-20 rounded-lg border border-outline-variant px-3 py-2 text-center focus:ring-2 focus:ring-primary outline-none"
                                        >

                                        <button
                                            type="submit"
                                            class="px-3 py-2 rounded-lg bg-primary text-white text-sm font-semibold hover:bg-primary-container transition"
                                        >
                                            Update
                                        </button>
                                    </form>

                                    {{-- Delete Product --}}
                                    <form
                                        action="{{ route('buyer.cart.destroy', $product->slug) }}"
                                        method="POST"
                                        onsubmit="return confirm('Hapus produk ini dari keranjang?')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="flex items-center gap-1 text-red-600 hover:text-red-800 text-sm font-semibold"
                                        >
                                            <span class="material-symbols-outlined text-lg">delete</span>
                                            Hapus
                                        </button>
                                    </form>

                                </div>

                                {{-- Product Subtotal --}}
                                <div class="flex justify-between items-center pt-3 border-t border-outline-variant/30">
                                    <span class="text-sm text-on-surface-variant">
                                        Subtotal Produk
                                    </span>
                                    <span class="text-lg font-bold text-primary">
                                        Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                                    </span>
                                </div>

                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Order Summary --}}
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-outline-variant/30 sticky top-6">

                    <h2 class="text-xl font-bold text-primary mb-5">
                        Ringkasan Belanja
                    </h2>

                    <div class="flex justify-between text-sm mb-4">
                        <span class="text-on-surface-variant">Total Barang</span>
                        <span class="font-semibold">{{ $itemCount }} barang</span>
                    </div>

                    <div class="flex justify-between text-sm mb-4">
                        <span class="text-on-surface-variant">Subtotal</span>
                        <span class="font-semibold">
                            Rp {{ number_format($total, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="border-t border-outline-variant/40 pt-4 mt-4">
                        <div class="flex justify-between items-center gap-3">
                            <span class="font-bold text-primary">Total Belanja</span>
                            <span class="text-xl font-extrabold text-primary">
                                Rp {{ number_format($total, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-6 p-3 rounded-xl bg-surface-container-low text-sm text-on-surface-variant">
                        Biaya pengiriman dan detail penerima akan diisi pada tahap checkout.
                    </div>

                    {{-- Checkout Button --}}
                    <a
                        href="{{ route('buyer.checkout.index') }}"
                        class="block w-full mt-5 py-3.5 rounded-xl bg-primary text-white font-bold text-center hover:bg-primary-container transition"
                    >
                        Lanjut ke Checkout
                    </a>

                    <p class="text-xs text-center text-on-surface-variant mt-3">
                        Lengkapi informasi penerima untuk melanjutkan pesanan.
                    </p>

                </div>
            </div>

        </div>

    @else

        {{-- Empty Cart --}}
        <div class="bg-white rounded-2xl p-10 md:p-16 text-center shadow-sm border border-outline-variant/30">

            <div class="w-24 h-24 rounded-full bg-surface-container-low flex items-center justify-center mx-auto mb-6">
                <span class="material-symbols-outlined text-5xl text-primary">
                    shopping_cart
                </span>
            </div>

            <h2 class="text-2xl font-bold text-primary mb-2">
                Keranjang Masih Kosong
            </h2>

            <p class="text-on-surface-variant mb-7">
                Yuk, temukan kriya Nusantara favoritmu dan tambahkan ke keranjang.
            </p>

            <a
                href="{{ route('products.index') }}"
                class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-primary text-white font-bold hover:bg-primary-container transition"
            >
                <span class="material-symbols-outlined">storefront</span>
                Jelajahi Produk
            </a>

        </div>

    @endif

</div>
@endsection
```