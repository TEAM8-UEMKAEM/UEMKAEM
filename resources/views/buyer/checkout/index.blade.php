@extends('layouts.buyer')

@section('title', 'Checkout - UEMKAEM')

@section('content')
<div class="max-w-7xl mx-auto px-4 md:px-8 py-10">

    <div class="mb-8">
        <a href="{{ route('buyer.cart.index') }}"
           class="inline-flex items-center gap-2 text-primary hover:text-secondary font-semibold mb-4">
            <span class="material-symbols-outlined text-lg">arrow_back</span>
            Kembali ke Keranjang
        </a>

        <h1 class="text-3xl md:text-4xl font-extrabold text-primary">
            Checkout
        </h1>

        <p class="text-on-surface-variant mt-2">
            Lengkapi informasi penerima dan alamat pengiriman pesananmu.
        </p>
    </div>

    @if (session('success'))
        <div class="mb-5 p-4 rounded-xl bg-green-50 text-green-800 border border-green-200">
            {{ session('success') }}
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

    @if ($regions->isEmpty())
        <div class="mb-6 p-4 rounded-xl bg-yellow-50 text-yellow-800 border border-yellow-200">
            <p class="font-bold">Checkout belum tersedia.</p>
            <p class="text-sm mt-1">
                Belum ada wilayah pengiriman aktif. Silakan hubungi administrator
                untuk mengatur data wilayah sebelum melakukan checkout.
            </p>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        {{-- Informasi Pengiriman --}}
        <div class="lg:col-span-2">
            <div class="bg-white rounded-2xl p-6 md:p-8 shadow-sm border border-outline-variant/30">

                <h2 class="text-xl font-bold text-primary mb-6">
                    Informasi Pengiriman
                </h2>

                <form action="{{ route('buyer.checkout.store') }}" method="POST">
                    @csrf

                    <div class="space-y-5">

                        <div>
                            <label for="recipient_name"
                                   class="block text-sm font-semibold text-primary mb-2">
                                Nama Penerima
                            </label>

                            <input
                                type="text"
                                id="recipient_name"
                                name="recipient_name"
                                value="{{ old('recipient_name', auth()->user()->name) }}"
                                maxlength="255"
                                required
                                class="w-full rounded-xl border border-outline-variant px-4 py-3 focus:ring-2 focus:ring-primary outline-none"
                                placeholder="Masukkan nama penerima"
                            >
                        </div>

                        <div>
                            <label for="recipient_phone"
                                   class="block text-sm font-semibold text-primary mb-2">
                                Nomor Telepon
                            </label>

                            <input
                                type="tel"
                                id="recipient_phone"
                                name="recipient_phone"
                                value="{{ old('recipient_phone') }}"
                                maxlength="30"
                                required
                                class="w-full rounded-xl border border-outline-variant px-4 py-3 focus:ring-2 focus:ring-primary outline-none"
                                placeholder="Contoh: 081234567890"
                            >
                        </div>

                        <div>
                            <label for="destination_region_id"
                                   class="block text-sm font-semibold text-primary mb-2">
                                Wilayah Tujuan
                            </label>

                            <select
                                id="destination_region_id"
                                name="destination_region_id"
                                required
                                {{ $regions->isEmpty() ? 'disabled' : '' }}
                                class="w-full rounded-xl border border-outline-variant px-4 py-3 focus:ring-2 focus:ring-primary outline-none disabled:bg-gray-100 disabled:cursor-not-allowed"
                            >
                                <option value="">Pilih wilayah tujuan</option>

                                @foreach ($regions as $region)
                                    <option
                                        value="{{ $region->id }}"
                                        {{ (string) old('destination_region_id') === (string) $region->id ? 'selected' : '' }}
                                    >
                                        {{ $region->name }}
                                        @if ($region->province)
                                            - {{ $region->province }}
                                        @endif
                                    </option>
                                @endforeach
                            </select>

                            <p class="text-xs text-on-surface-variant mt-2">
                                Wilayah tujuan digunakan untuk menghitung biaya pengiriman.
                            </p>
                        </div>

                        <div>
                            <label for="shipping_address"
                                   class="block text-sm font-semibold text-primary mb-2">
                                Alamat Pengiriman
                            </label>

                            <textarea
                                id="shipping_address"
                                name="shipping_address"
                                rows="5"
                                maxlength="2000"
                                required
                                class="w-full rounded-xl border border-outline-variant px-4 py-3 focus:ring-2 focus:ring-primary outline-none resize-y"
                                placeholder="Masukkan alamat lengkap, termasuk kecamatan, kota, provinsi, dan kode pos"
                            >{{ old('shipping_address') }}</textarea>
                        </div>

                    </div>

                    <div class="mt-8 pt-6 border-t border-outline-variant/40">
                        <button
                            type="submit"
                            {{ $regions->isEmpty() ? 'disabled' : '' }}
                            class="w-full py-3.5 rounded-xl bg-primary text-white font-bold hover:bg-primary-container transition disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            Buat Pesanan
                        </button>

                        <p class="text-xs text-center text-on-surface-variant mt-3">
                            Periksa kembali informasi pengiriman sebelum membuat pesanan.
                        </p>
                    </div>

                </form>
            </div>
        </div>

        {{-- Ringkasan Pesanan --}}
        <div class="lg:col-span-1">
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-outline-variant/30 sticky top-6">

                <h2 class="text-xl font-bold text-primary mb-5">
                    Ringkasan Pesanan
                </h2>

                <div class="space-y-4">
                    @foreach ($items as $item)
                        @php
                            $product = $item['product'];
                        @endphp

                        <div class="flex gap-3">
                            <div class="w-16 h-16 rounded-lg overflow-hidden bg-surface-container-low shrink-0">
                                @if ($product->image)
                                    <img
                                        src="{{ $product->image }}"
                                        alt="{{ $product->name }}"
                                        class="w-full h-full object-cover"
                                    >
                                @else
                                    <div class="w-full h-full flex items-center justify-center">
                                        <span class="material-symbols-outlined">image</span>
                                    </div>
                                @endif
                            </div>

                            <div class="flex-1 min-w-0">
                                <h3 class="font-semibold text-primary text-sm">
                                    {{ $product->name }}
                                </h3>

                                <p class="text-xs text-on-surface-variant mt-1">
                                    {{ $item['quantity'] }} barang
                                </p>

                                <p class="text-sm font-bold text-primary mt-1">
                                    Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="border-t border-outline-variant/40 mt-5 pt-5">

                    <div class="flex justify-between text-sm mb-4">
                        <span class="text-on-surface-variant">Jumlah Produk</span>
                        <span class="font-semibold">
                            {{ collect($items)->sum('quantity') }} barang
                        </span>
                    </div>

                    <div class="flex justify-between text-sm mb-4">
                        <span class="text-on-surface-variant">Subtotal Produk</span>
                        <span class="font-semibold">
                            Rp {{ number_format($total, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="flex justify-between text-sm mb-4">
                        <span class="text-on-surface-variant">Biaya Pengiriman</span>
                        <span class="font-semibold text-on-surface-variant">
                            Dihitung saat checkout
                        </span>
                    </div>

                    <div class="border-t border-outline-variant/40 pt-4">
                        <div class="flex justify-between items-center gap-3">
                            <span class="font-bold text-primary">Total Sementara</span>
                            <span class="text-xl font-extrabold text-primary">
                                Rp {{ number_format($total, 0, ',', '.') }}
                            </span>
                        </div>

                        <p class="text-xs text-on-surface-variant mt-2">
                            Total akhir akan mencakup biaya pengiriman setiap artisan.
                        </p>
                    </div>
                </div>

                <div class="mt-5 p-3 rounded-xl bg-surface-container-low text-xs text-on-surface-variant">
                    <p class="font-bold text-primary mb-1">
                        Informasi Pengiriman
                    </p>

                    Ongkir dihitung berdasarkan wilayah asal artisan,
                    wilayah tujuan, dan total berat produk.

                    Jika pesanan berasal dari beberapa artisan,
                    sistem akan membuat pesanan terpisah dan menghitung
                    biaya pengiriman untuk masing-masing artisan.
                </div>

            </div>
        </div>

    </div>
</div>
@endsection
