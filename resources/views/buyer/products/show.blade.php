@extends('layouts.buyer')

@section('title', $product->name . ' - Detail Kriya Nusantara')

@section('content')
    @php
        $artisan = $product->artisan;
        $artisanName = $artisan?->name ?? $product->artisan_name ?? 'Perajin Nusantara';
        $workshopName = $artisan?->workshop_name ?? ($artisan?->specialty ? 'Sanggar ' . $artisan->specialty : 'Sanggar Kriya Mandiri');
        $regionName = $product->region?->name ?? $product->origin ?? $artisan?->location ?? 'Nusantara';
        $artisanStory = $artisan?->story ?? 'Dikerjakan secara manual menggunakan teknik warisan leluhur oleh perajin lokal dengan bahan alami pilihan.';
        $isVerified = $artisan ? (bool) ($artisan->is_verified && $artisan->verification_status !== 'unverified') : true;

        $fairPrice = $product->fairPrice;
        $ftPercent = (int) ($fairPrice?->artisan_share_percent ?? $product->fair_trade_percent ?? 90);
        $minFairPrice = (int) ($fairPrice?->min_price ?? round($product->price * 0.85));
        $maxFairPrice = (int) ($fairPrice?->max_price ?? round($product->price * 1.15));
        $recommendedPrice = (int) ($fairPrice?->recommended_price ?? round(($minFairPrice + $maxFairPrice) / 2));
        $fairPriceNotes = $fairPrice?->notes ?? 'Sesuai estimasi bahan alami serta pengerjaan manual oleh artisan lokal. Bebas pemotongan rantai tengkulak.';
        $isWithinFairRange = $product->price >= $minFairPrice && $product->price <= $maxFairPrice;

        $artisanShareNominal = (int) round($product->price * $ftPercent / 100);
        $logisticPercent = max(0, 100 - $ftPercent);
        $isSaved = (bool) ($inWishlist ?? false);

        $galleryImages = [];

        if ($product->relationLoaded('images') && $product->images->isNotEmpty()) {
            foreach ($product->images as $idx => $imgRecord) {
                $src = $imgRecord->path ?? $imgRecord->url ?? $imgRecord->image ?? null;

                if (!empty($src) && !in_array($src, array_column($galleryImages, 'src'), true)) {
                    $label = !empty($imgRecord->label) ? $imgRecord->label : ('Foto ' . ($idx + 1));
                    $alt = !empty($imgRecord->alt) ? $imgRecord->alt : ($product->name . ' - ' . $label);

                    $galleryImages[] = [
                        'src' => $src,
                        'alt' => $alt,
                        'label' => $label,
                    ];
                }
            }
        }

        if (empty($galleryImages) && !empty($product->image)) {
            $galleryImages[] = [
                'src' => $product->image,
                'alt' => $product->name,
                'label' => 'Tampilan Utama',
            ];
        }

        if (empty($galleryImages)) {
            $svgTitle = htmlspecialchars($product->name, ENT_XML1, 'UTF-8');
            $svgRegion = htmlspecialchars($regionName, ENT_XML1, 'UTF-8');

            $placeholderSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600">'
                . '<rect width="800" height="600" fill="#f1eee7"/>'
                . '<rect x="36" y="36" width="728" height="528" rx="20" fill="none" stroke="#134e48" stroke-opacity="0.2" stroke-width="2"/>'
                . '<text x="400" y="270" text-anchor="middle" font-family="sans-serif" font-size="16" font-weight="700" fill="#134e48">' . $svgRegion . '</text>'
                . '<text x="400" y="318" text-anchor="middle" font-family="sans-serif" font-size="28" font-weight="700" fill="#1c1c18">' . $svgTitle . '</text>'
                . '</svg>';

            $galleryImages[] = [
                'src' => 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($placeholderSvg),
                'alt' => $product->name,
                'label' => $product->name,
            ];
        }

        $mainImage = $galleryImages[0]['src'];
        $mainImageAlt = $galleryImages[0]['alt'];
        $artisanInitial = strtoupper(mb_substr($artisanName, 0, 1));
        $productStock = (int) ($product->stock ?? 0);
        $maxQuantity = max(1, $productStock);
    @endphp

    <div class="flex flex-col w-full">
        <div class="max-w-7xl mx-auto w-full px-margin py-space-md">

            {{-- Breadcrumb Navigation --}}
            <nav aria-label="Breadcrumb" dusk="detail-breadcrumb" class="flex items-center gap-space-xs text-on-surface-variant mb-space-lg">
                <a class="font-label-md text-label-md hover:text-primary transition-colors" href="{{ route('products.index') }}" dusk="back-to-catalog">Jelajahi</a>
                <span class="material-symbols-outlined text-[16px] text-outline">chevron_right</span>

                @if ($product->category)
                    <a class="font-label-md text-label-md hover:text-primary transition-colors" href="{{ route('products.index', ['category' => $product->category->slug]) }}">
                        {{ $product->category->name }}
                    </a>
                    <span class="material-symbols-outlined text-[16px] text-outline">chevron_right</span>
                @endif

                <span class="font-label-md text-label-md text-primary font-semibold truncate">{{ $product->name }}</span>
            </nav>

            {{-- Main Product Detail --}}
            <div dusk="product-detail" class="grid grid-cols-1 lg:grid-cols-12 gap-gutter lg:gap-space-xl items-start">

                {{-- Left Panel: Gallery --}}
                <div class="lg:col-span-6 flex flex-col gap-space-md lg:sticky lg:top-24">
                    <div dusk="product-image" class="relative overflow-hidden rounded-xl bg-surface-container-low shadow-sm aspect-[4/3] sm:aspect-[1/1] w-full group">
                        <img
                            id="featured-image"
                            src="{{ $mainImage }}"
                            alt="{{ $mainImageAlt }}"
                            class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105 cursor-zoom-in"
                            onclick="openImageZoom()"
                        >

                        <div class="absolute top-4 left-4 flex flex-wrap gap-space-xs pointer-events-none">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary/90 backdrop-blur-md text-on-primary font-label-sm text-label-sm shadow-sm">
                                <span class="material-symbols-outlined text-[15px] text-tertiary-fixed">eco</span>
                                100% Pewarna Alami
                            </span>

                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-lowest/90 backdrop-blur-md text-primary font-label-sm text-label-sm shadow-sm">
                                <span class="material-symbols-outlined text-[15px] text-secondary">verified</span>
                                Karya Asli {{ $regionName }}
                            </span>
                        </div>

                        <button
                            id="zoom-image-btn"
                            dusk="zoom-image-btn"
                            aria-label="Perbesar gambar"
                            onclick="openImageZoom()"
                            class="absolute bottom-4 right-4 w-10 h-10 rounded-full bg-surface-container-lowest/90 backdrop-blur-md text-on-surface hover:text-primary flex items-center justify-center shadow-md transition-colors"
                            type="button"
                        >
                            <span class="material-symbols-outlined text-[20px]">zoom_in</span>
                        </button>
                    </div>

                    {{-- Thumbnail Switcher --}}
                    @if (count($galleryImages) > 1)
                        <div class="grid grid-cols-4 gap-space-sm" id="thumb-container" dusk="thumb-container">
                            @foreach ($galleryImages as $thumbIndex => $thumb)
                                <button
                                    dusk="thumb-btn-{{ $thumbIndex }}"
                                    class="thumb-btn {{ $thumbIndex === 0 ? 'active ring-2 ring-primary opacity-100' : 'opacity-70 hover:opacity-100' }} relative aspect-square rounded-lg overflow-hidden bg-surface-container transition-all"
                                    data-src="{{ $thumb['src'] }}"
                                    data-alt="{{ $thumb['alt'] }}"
                                    aria-pressed="{{ $thumbIndex === 0 ? 'true' : 'false' }}"
                                    onclick="switchThumb({{ $thumbIndex }})"
                                    type="button"
                                >
                                    <img class="w-full h-full object-cover" alt="{{ $thumb['alt'] }}" src="{{ $thumb['src'] }}">

                                    @if (!empty($thumb['label']))
                                        <span class="absolute inset-x-0 bottom-0 bg-primary/85 text-on-primary font-label-sm text-[10px] py-0.5 text-center truncate px-1">
                                            {{ $thumb['label'] }}
                                        </span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    @endif

                    {{-- Geographic Provenance --}}
                    <div class="p-space-md rounded-xl bg-surface-container-low flex items-center justify-between gap-space-sm">
                        <div class="flex items-center gap-space-sm">
                            <span class="material-symbols-outlined text-secondary text-[22px]">explore</span>
                            <div>
                                <p class="font-label-md text-label-md text-on-surface font-semibold">{{ $workshopName }}</p>
                                <p class="font-body-sm text-body-sm text-on-surface-variant">
                                    <span dusk="product-origin">{{ $regionName }}</span> • Warisan Budaya Nusantara
                                </p>
                            </div>
                        </div>

                        <span class="px-2.5 py-1 rounded bg-surface-container-high text-primary font-label-sm text-label-sm font-semibold">TERVERIFIKASI</span>
                    </div>
                </div>

                {{-- Right Panel --}}
                <div class="lg:col-span-6 flex flex-col gap-space-md">

                    {{-- Header Info --}}
                    <div class="flex flex-col gap-space-xs">
                        <div class="flex items-center justify-between gap-space-sm">
                            <span dusk="product-category" class="inline-flex items-center px-3 py-1 rounded-full bg-primary-container/15 text-primary-container font-label-sm text-label-sm font-bold tracking-wide">
                                {{ $product->category?->name ?? 'Kriya Nusantara' }}
                            </span>

                            <div class="flex items-center gap-1 text-on-surface-variant font-label-sm text-label-sm" dusk="product-stock">
                                <span class="material-symbols-outlined text-[16px] text-tertiary">inventory_2</span>

                                @if ($productStock > 0)
                                    <span>Stok Tersedia: {{ $productStock }} Pcs</span>
                                @else
                                    <span>Stok Habis</span>
                                @endif
                            </div>
                        </div>

                        <h1 dusk="product-title" class="font-headline-lg text-headline-lg text-on-surface tracking-tight mt-1">
                            {{ $product->name }}
                        </h1>

                        {{-- Artisan Profile --}}
                        <div class="flex flex-wrap items-center gap-space-sm pt-space-xs">
                            <div class="flex items-center gap-2">
                                <span class="font-label-lg text-label-lg text-primary font-bold">Oleh {{ $artisanName }} ({{ $regionName }})</span>

                                @if ($isVerified)
                                    <span class="material-symbols-outlined text-primary text-[18px]" title="Terverifikasi UEMKAEM">verified</span>
                                @endif
                            </div>

                            <span class="text-outline-variant">•</span>

                            <div class="flex items-center gap-1 font-label-md text-label-md text-on-surface">
                                <span class="material-symbols-outlined text-secondary text-[18px]" style="font-variation-settings: 'FILL' 1;">star</span>
                                <span class="font-bold">4.9</span>
                                <span class="text-on-surface-variant">(38 ulasan)</span>
                            </div>

                            <span class="text-outline-variant">•</span>
                            <span class="font-body-sm text-body-sm text-on-surface-variant">Kurasi Langsung Sanggar</span>
                        </div>
                    </div>

                    {{-- Price & Fair-Trade Card --}}
                    <div dusk="fair-price-section" class="rounded-xl bg-surface-container p-space-md flex flex-col gap-space-md shadow-sm">
                        <div class="flex flex-col sm:flex-row sm:items-baseline justify-between gap-space-xs">
                            <div>
                                <span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider block">Harga Kurasi Pengrajin</span>

                                <span dusk="product-price" class="font-headline-xl text-headline-xl text-primary font-extrabold tracking-tight">
                                    Rp {{ number_format($product->price, 0, ',', '.') }}
                                </span>
                            </div>

                            <span dusk="fair-price-indicator" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-surface-container-lowest text-primary font-label-md text-label-md shadow-sm self-start sm:self-auto font-bold">
                                <span class="material-symbols-outlined text-[18px] text-tertiary">balance</span>
                                {{ $isWithinFairRange ? 'Fair-Price Approved' : 'Transparansi Fair-Trade Terbuka' }}
                            </span>
                        </div>

                        <div dusk="fair-price-range" class="rounded-lg bg-surface-container-lowest p-space-md flex flex-col gap-space-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-primary font-label-lg text-label-lg font-bold">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[20px] text-tertiary">check_circle</span>

                                    <span>
                                        Panduan Harga Adil:
                                        <span dusk="fair-price-min">Rp {{ number_format($minFairPrice, 0, ',', '.') }}</span>
                                        -
                                        <span dusk="fair-price-max">Rp {{ number_format($maxFairPrice, 0, ',', '.') }}</span>
                                    </span>
                                </div>

                                <span class="font-label-sm text-label-sm text-on-surface-variant">
                                    Rekomendasi: <strong dusk="fair-price-recommended" class="text-primary">Rp {{ number_format($recommendedPrice, 0, ',', '.') }}</strong>
                                </span>
                            </div>

                            <p dusk="fair-price-notes" class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
                                {{ $fairPriceNotes }}
                            </p>

                            {{-- Visual Distribution Bar --}}
                            <div class="mt-space-xs flex flex-col gap-1.5">
                                <div class="h-2.5 w-full bg-surface-container-high rounded-full overflow-hidden flex">
                                    <div class="h-full bg-primary-container" style="width: {{ $ftPercent }}%;" title="{{ $ftPercent }}% Dana Langsung Artisan"></div>
                                    <div class="h-full bg-secondary-container" style="width: {{ $logisticPercent }}%;" title="{{ $logisticPercent }}% Logistik &amp; Kurasi"></div>
                                </div>

                                <div class="flex justify-between items-center font-label-sm text-label-sm">
                                    <span class="text-primary font-bold flex items-center gap-1">
                                        <span class="w-2 h-2 rounded-full bg-primary-container"></span>
                                        <span dusk="fair-trade-percent">{{ $ftPercent }}% Hak Perajin</span>
                                        (Rp {{ number_format($artisanShareNominal, 0, ',', '.') }})
                                    </span>

                                    <span class="text-on-surface-variant flex items-center gap-1">
                                        <span class="w-2 h-2 rounded-full bg-secondary-container"></span>
                                        {{ $logisticPercent }}% Logistik &amp; Kurasi Mutu
                                    </span>
                                </div>
                            </div>

                            {{-- Cost Transparency --}}
                            <details class="group mt-space-xs">
                                <summary class="list-none flex items-center justify-between cursor-pointer py-1 text-primary font-label-sm text-label-sm font-bold hover:text-primary-container">
                                    <span class="flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[16px]">info</span>
                                        Transparansi Rincian Komponen Biaya
                                    </span>

                                    <span class="material-symbols-outlined text-[16px] transition-transform group-open:rotate-180">expand_more</span>
                                </summary>

                                <div class="pt-space-xs text-on-surface-variant font-body-sm text-body-sm space-y-1">
                                    <div class="flex justify-between py-0.5">
                                        <span>Upah Kerja Pengerjaan Manual ({{ $artisanName }}):</span>
                                        <span class="font-semibold text-on-surface">Rp {{ number_format((int) round($product->price * 0.60), 0, ',', '.') }}</span>
                                    </div>

                                    <div class="flex justify-between py-0.5">
                                        <span>Bahan Mentah Alami Lokal:</span>
                                        <span class="font-semibold text-on-surface">Rp {{ number_format((int) round($product->price * ($ftPercent - 60) / 100), 0, ',', '.') }}</span>
                                    </div>

                                    <div class="flex justify-between py-0.5">
                                        <span>Kurasi Mutu &amp; Kemasan Ramah Lingkungan:</span>
                                        <span class="font-semibold text-on-surface">Rp {{ number_format((int) round($product->price * $logisticPercent / 100), 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            </details>
                        </div>
                    </div>

                    {{-- Product Description --}}
                    <div dusk="product-description" class="flex flex-col gap-space-sm">
                        <p class="font-body-md text-body-md text-on-surface leading-relaxed">
                            {{ $product->description ?: 'Mahakarya kriya nusantara yang dikerjakan secara autentik menggunakan material alami berkualitas tinggi.' }}
                        </p>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-space-xs">
                            <div class="p-space-sm rounded-lg bg-surface-container-low flex flex-col">
                                <span class="font-label-sm text-label-sm text-on-surface-variant">Material</span>
                                <span class="font-label-md text-label-md text-on-surface font-semibold mt-0.5">Bahan Alami Murni</span>
                            </div>

                            <div class="p-space-sm rounded-lg bg-surface-container-low flex flex-col">
                                <span class="font-label-sm text-label-sm text-on-surface-variant">Teknik</span>
                                <span class="font-label-md text-label-md text-on-surface font-semibold mt-0.5">100% Buatan Tangan</span>
                            </div>

                            <div class="p-space-sm rounded-lg bg-surface-container-low flex flex-col">
                                <span class="font-label-sm text-label-sm text-on-surface-variant">Asal Daerah</span>
                                <span class="font-label-md text-label-md text-on-surface font-semibold mt-0.5">{{ $regionName }}</span>
                            </div>

                            <div class="p-space-sm rounded-lg bg-surface-container-low flex flex-col">
                                <span class="font-label-sm text-label-sm text-on-surface-variant">Ketersediaan</span>
                                <span class="font-label-md text-label-md text-primary font-semibold mt-0.5">{{ $productStock > 0 ? 'Ready Stock' : 'Stok Habis' }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Artisan Story Card --}}
                    <div dusk="artisan-section" class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm flex items-start gap-space-md">
                        @if (!empty($artisan?->photo))
                            <img
                                class="w-14 h-14 rounded-full object-cover shrink-0 shadow-sm"
                                alt="{{ $artisanName }}"
                                src="{{ $artisan->photo }}"
                            >
                        @else
                            <div
                                aria-hidden="true"
                                class="w-14 h-14 rounded-full bg-primary-container text-on-primary shrink-0 shadow-sm flex items-center justify-center font-headline-md text-headline-md font-bold"
                            >
                                {{ $artisanInitial }}
                            </div>
                        @endif

                        <div class="flex flex-col gap-1 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span dusk="artisan-name" class="font-label-lg text-label-lg text-on-surface font-bold">{{ $artisanName }}</span>
                                    <span class="font-label-sm text-label-sm text-secondary bg-secondary-fixed/50 px-2 py-0.5 rounded-full font-bold">Master Artisan</span>
                                </div>

                                @if ($isVerified)
                                    <span dusk="artisan-verified-badge" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-primary-container/15 text-primary font-label-sm text-label-sm font-bold">
                                        <span class="material-symbols-outlined text-[14px]">verified</span>
                                        Pengrajin Terverifikasi
                                    </span>
                                @endif
                            </div>

                            <p class="font-label-sm text-label-sm text-on-surface-variant">
                                <span dusk="artisan-workshop">{{ $workshopName }}</span> • <span dusk="artisan-region">{{ $regionName }}</span>
                            </p>

                            <p dusk="artisan-story" class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed mt-1">
                                "{{ $artisanStory }}"
                            </p>
                        </div>
                    </div>

                    {{-- Action Buttons & CTA Section: PBI #29 --}}
                    <div class="flex flex-col gap-space-sm pt-space-xs">
                        <div class="flex flex-col sm:flex-row items-stretch gap-space-sm">

                            {{-- Add to Cart Form --}}
                            <form
                                id="add-to-cart-form"
                                method="POST"
                                action="{{ route('buyer.cart.store', $product->slug) }}"
                                class="flex flex-col sm:flex-row flex-1 items-stretch gap-space-sm"
                            >
                                @csrf

                                <input
                                    type="hidden"
                                    name="quantity"
                                    id="cart-quantity-input"
                                    value="1"
                                >

                                {{-- Quantity Selector --}}
                                <div class="flex items-center justify-between sm:justify-center bg-surface-container-low rounded-xl px-2 py-1 min-w-[130px] shrink-0">
                                    <button
                                        aria-label="Kurangi jumlah"
                                        class="w-10 h-10 rounded-lg flex items-center justify-center text-on-surface hover:bg-surface-container-high transition-colors"
                                        onclick="updateQty(-1)"
                                        type="button"
                                        {{ $productStock < 1 ? 'disabled' : '' }}
                                    >
                                        <span class="material-symbols-outlined text-[18px]">remove</span>
                                    </button>

                                    <span class="font-label-lg text-label-lg font-bold text-on-surface px-4" id="qty-val">1</span>

                                    <button
                                        aria-label="Tambah jumlah"
                                        class="w-10 h-10 rounded-lg flex items-center justify-center text-on-surface hover:bg-surface-container-high transition-colors"
                                        onclick="updateQty(1)"
                                        type="button"
                                        {{ $productStock < 1 ? 'disabled' : '' }}
                                    >
                                        <span class="material-symbols-outlined text-[18px]">add</span>
                                    </button>
                                </div>

                                {{-- Primary Add to Cart CTA --}}
                                <button
                                    type="submit"
                                    dusk="add-to-cart-btn"
                                    {{ $productStock < 1 ? 'disabled' : '' }}
                                    class="flex-1 bg-primary-container hover:bg-primary disabled:opacity-50 disabled:cursor-not-allowed text-on-primary font-label-lg text-label-lg font-bold py-3.5 px-space-lg rounded-xl shadow-sm flex items-center justify-center gap-2 transition-all transform active:scale-[0.99]"
                                >
                                    <span class="material-symbols-outlined text-[20px]">shopping_bag</span>
                                    <span>{{ $productStock > 0 ? 'Tambah ke Keranjang' : 'Stok Habis' }}</span>
                                </button>
                            </form>

                            {{-- Wishlist Button --}}
                            <form method="POST" action="{{ route('wishlist.toggle', $product->slug) }}" class="flex">
                                @csrf

                                <button
                                    type="submit"
                                    dusk="wishlist-toggle"
                                    data-wishlisted="{{ $isSaved ? 'true' : 'false' }}"
                                    aria-label="{{ $isSaved ? 'Tersimpan di Wishlist' : 'Simpan ke Wishlist' }}"
                                    class="w-full py-3.5 px-space-md rounded-xl {{ $isSaved ? 'bg-secondary-fixed text-secondary' : 'bg-surface-container-lowest text-secondary hover:bg-secondary-fixed/30' }} font-label-lg text-label-lg font-bold flex items-center justify-center gap-2 shadow-sm transition-colors"
                                >
                                    <span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' {{ $isSaved ? 1 : 0 }};">
                                        {{ $isSaved ? 'favorite' : 'favorite_border' }}
                                    </span>

                                    <span>{{ $isSaved ? 'Tersimpan di Wishlist' : 'Simpan ke Wishlist' }}</span>
                                </button>
                            </form>
                        </div>

                        <div class="flex items-center justify-center gap-space-sm text-on-surface-variant font-label-sm text-label-sm py-1">
                            <span class="material-symbols-outlined text-[16px] text-tertiary">inventory</span>
                            <span>Kemasan eksklusif kotak anyaman besek lontar &amp; sertifikat keaslian fisik</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bottom Section: Jaminan Etis UEMKAEM --}}
            <section class="mt-space-xl pt-space-xl">
                <div class="rounded-xl bg-surface-container-low p-space-lg lg:p-space-xl">
                    <div class="max-w-2xl mb-space-lg">
                        <span class="font-label-sm text-label-sm text-secondary uppercase font-bold tracking-widest block mb-1">Standar Etika Marketplace</span>

                        <h2 class="font-headline-md text-headline-md text-primary">Jaminan Etis UEMKAEM</h2>

                        <p class="font-body-md text-body-md text-on-surface-variant mt-1">
                            Setiap karya kriya bukan sekadar komoditas, melainkan penjaga ketahanan ekonomi keluarga perajin dan warisan nenek moyang nusantara.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-space-md">
                        <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm flex flex-col gap-space-xs">
                            <div class="w-12 h-12 rounded-xl bg-primary-container/10 flex items-center justify-center text-primary-container mb-1">
                                <span class="material-symbols-outlined text-[26px]">verified_user</span>
                            </div>

                            <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">Fair-Trade Certified Seal</h3>

                            <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
                                Jaminan 100% transparansi harga. Sistem kami mengaudit pembayaran langsung ke rekening kelompok perajin tanpa pemotongan tengkulak.
                            </p>
                        </div>

                        <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm flex flex-col gap-space-xs">
                            <div class="w-12 h-12 rounded-xl bg-secondary/10 flex items-center justify-center text-secondary mb-1">
                                <span class="material-symbols-outlined text-[26px]">workspace_premium</span>
                            </div>

                            <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">Garansi 100% Kriya Asli</h3>

                            <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
                                Dikerjakan penuh secara autentik oleh tangan terampil perajin lokal disertai sertifikat keaslian daerah asal.
                            </p>
                        </div>

                        <div class="rounded-xl bg-surface-container-lowest p-space-md shadow-sm flex flex-col gap-space-xs">
                            <div class="w-12 h-12 rounded-xl bg-tertiary-container/15 flex items-center justify-center text-tertiary-container mb-1">
                                <span class="material-symbols-outlined text-[26px]">local_shipping</span>
                            </div>

                            <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">Pengiriman Aman &amp; Lestari</h3>

                            <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
                                Pengemasan ramah lingkungan bebas plastik sekali pakai dengan asuransi penuh perlindungan perjalanan ke seluruh Indonesia.
                            </p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- Image Zoom Lightbox Modal --}}
    <div
        id="image-zoom-modal"
        dusk="image-zoom-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/80 backdrop-blur-sm p-4"
        role="dialog"
        aria-modal="true"
        aria-label="Pratinjau gambar produk diperbesar"
        onclick="if (event.target === this) closeImageZoom()"
    >
        <div class="relative max-w-4xl w-full flex flex-col items-center">
            <button
                type="button"
                aria-label="Tutup pratinjau gambar"
                onclick="closeImageZoom()"
                class="absolute -top-12 right-0 w-10 h-10 rounded-full bg-surface-container-lowest/90 text-on-surface hover:text-primary flex items-center justify-center shadow-md transition-colors"
            >
                <span class="material-symbols-outlined text-[22px]">close</span>
            </button>

            <img
                id="zoom-modal-image"
                src=""
                alt=""
                class="max-h-[82vh] w-auto max-w-full rounded-xl shadow-2xl object-contain bg-surface-container-lowest"
            >

            <p id="zoom-modal-caption" class="mt-3 text-center font-label-md text-label-md text-white/90"></p>
        </div>
    </div>

    <script>
        // PBI #29 - Shopping Cart Quantity
        let currentQuantity = 1;
        const maxQuantity = {{ $maxQuantity }};

        function updateQty(change) {
            currentQuantity += change;

            if (currentQuantity < 1) {
                currentQuantity = 1;
            }

            if (currentQuantity > maxQuantity) {
                currentQuantity = maxQuantity;
            }

            const qtyEl = document.getElementById('qty-val');
            const quantityInput = document.getElementById('cart-quantity-input');

            if (qtyEl) {
                qtyEl.innerText = currentQuantity;
            }

            if (quantityInput) {
                quantityInput.value = currentQuantity;
            }
        }

        // Product Gallery
        function switchThumb(index) {
            const btns = document.querySelectorAll('.thumb-btn');
            const featuredImg = document.getElementById('featured-image');
            const selectedBtn = btns[index];

            if (!selectedBtn) return;

            if (featuredImg) {
                const nextSrc = selectedBtn.dataset.src || selectedBtn.querySelector('img')?.getAttribute('src');
                const nextAlt = selectedBtn.dataset.alt || selectedBtn.querySelector('img')?.getAttribute('alt') || featuredImg.alt;

                if (nextSrc) {
                    featuredImg.src = nextSrc;
                    featuredImg.alt = nextAlt;
                }
            }

            btns.forEach((btn, idx) => {
                if (idx === index) {
                    btn.classList.add('active', 'ring-2', 'ring-primary', 'opacity-100');
                    btn.classList.remove('opacity-70');
                    btn.setAttribute('aria-pressed', 'true');
                } else {
                    btn.classList.remove('active', 'ring-2', 'ring-primary', 'opacity-100');
                    btn.classList.add('opacity-70');
                    btn.setAttribute('aria-pressed', 'false');
                }
            });
        }

        // Image Zoom
        function openImageZoom() {
            const featuredImg = document.getElementById('featured-image');
            const modal = document.getElementById('image-zoom-modal');
            const modalImg = document.getElementById('zoom-modal-image');
            const modalCaption = document.getElementById('zoom-modal-caption');

            if (!featuredImg || !modal || !modalImg) return;

            modalImg.src = featuredImg.currentSrc || featuredImg.src;
            modalImg.alt = featuredImg.alt || '';

            if (modalCaption) {
                modalCaption.textContent = featuredImg.alt || '';
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeImageZoom() {
            const modal = document.getElementById('image-zoom-modal');

            if (!modal) return;

            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeImageZoom();
            }
        });
    </script>
@endsection
