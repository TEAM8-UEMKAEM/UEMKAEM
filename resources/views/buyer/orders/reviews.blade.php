@extends('layouts.buyer')

@section('title', 'Beri Rating & Ulasan #' . $order['order_number'] . ' - UEMKAEM Kriya Nusantara')

@section('content')
    <div class="w-full max-w-5xl mx-auto px-margin py-space-lg">
        {{-- Breadcrumb --}}
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 font-body-md text-body-md text-on-surface-variant mb-6">
            <a href="{{ route('home') }}" class="hover:text-primary transition-colors">Beranda</a>
            <span class="material-symbols-outlined text-[16px] text-outline">chevron_right</span>
            <a href="{{ route('buyer.orders.index') }}" class="hover:text-primary transition-colors">Pesanan Saya</a>
            <span class="material-symbols-outlined text-[16px] text-outline">chevron_right</span>
            <a href="{{ $order['urls']['detail'] }}" class="hover:text-primary transition-colors">#{{ $order['order_number'] }}</a>
            <span class="material-symbols-outlined text-[16px] text-outline">chevron_right</span>
            <span class="text-primary font-semibold">Beri Rating &amp; Ulasan</span>
        </nav>

        {{-- Flash Messages --}}
        @if (session('review_success'))
            <div dusk="review-flash-success" class="mb-6 flex items-center gap-3 px-5 py-4 rounded-2xl bg-tertiary-fixed text-tertiary font-label-lg text-label-lg shadow-sm">
                <span class="material-symbols-outlined text-[20px]">check_circle</span>
                <span>{{ session('review_success') }}</span>
            </div>
        @endif
        @if (session('review_error'))
            <div dusk="review-flash-error" class="mb-6 flex items-center gap-3 px-5 py-4 rounded-2xl bg-error-container text-on-error-container font-label-lg text-label-lg shadow-sm">
                <span class="material-symbols-outlined text-[20px]">error</span>
                <span>{{ session('review_error') }}</span>
            </div>
        @endif

        {{-- Order Context Header --}}
        <section class="bg-surface-container-lowest rounded-2xl p-6 shadow-[0_4px_20px_-2px_rgba(19,78,72,0.04)] border border-outline-variant/30 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="font-headline-sm text-headline-sm text-primary font-bold">#{{ $order['order_number'] }}</p>
                <p class="font-body-md text-body-md text-on-surface-variant mt-0.5">
                    {{ $order['artisan']['workshop_name'] }} ({{ $order['artisan']['name'] }}, {{ $order['artisan']['location'] }})
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ $order['urls']['dispute'] }}" class="font-label-md text-label-md text-secondary hover:underline inline-flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">warning</span>
                    <span>Ada kendala pesanan? Ajukan Dispute</span>
                </a>
                <a href="{{ $order['urls']['detail'] }}" class="px-4 py-2 rounded-xl border border-primary text-primary font-label-md text-label-md hover:bg-surface-container transition-colors">
                    Kembali ke Detail
                </a>
            </div>
        </section>

        @php
            $orderPayload = array_merge($order, [
                'items' => $items,
                'reviews' => $items->pluck('review')->filter()->values(),
                'amounts' => ['total_amount' => $order['total_amount']],
            ]);
        @endphp

        @include('buyer.orders.partials.review-section', [
            'order' => $orderPayload,
            'redirectTo' => 'reviews',
        ])
    </div>
@endsection
