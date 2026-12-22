@extends('layouts.buyer')

@section('title', 'Daftar Pesanan Saya - UEMKAEM Kriya Nusantara')

@section('content')
    <div class="w-full max-w-7xl mx-auto px-margin py-space-xl">
        {{-- Flash Feedback --}}
        @if (session('order_success'))
            <div dusk="order-flash-success" class="mb-6 flex items-center gap-3 px-5 py-4 rounded-2xl bg-tertiary-fixed text-tertiary font-label-lg text-label-lg shadow-sm">
                <span class="material-symbols-outlined text-[20px]">check_circle</span>
                <span>{{ session('order_success') }}</span>
            </div>
        @endif
        @if (session('order_error'))
            <div dusk="order-flash-error" class="mb-6 flex items-center gap-3 px-5 py-4 rounded-2xl bg-error-container text-on-error-container font-label-lg text-label-lg shadow-sm">
                <span class="material-symbols-outlined text-[20px]">error</span>
                <span>{{ session('order_error') }}</span>
            </div>
        @endif
        @if (session('review_success'))
            <div dusk="review-flash-success" class="mb-6 flex items-center gap-3 px-5 py-4 rounded-2xl bg-tertiary-fixed text-tertiary font-label-lg text-label-lg shadow-sm">
                <span class="material-symbols-outlined text-[20px]">rate_review</span>
                <span>{{ session('review_success') }}</span>
            </div>
        @endif
        @if (session('dispute_success'))
            <div dusk="dispute-flash-success" class="mb-6 flex items-center gap-3 px-5 py-4 rounded-2xl bg-tertiary-fixed text-tertiary font-label-lg text-label-lg shadow-sm">
                <span class="material-symbols-outlined text-[20px]">gavel</span>
                <span>{{ session('dispute_success') }}</span>
            </div>
        @endif

        {{-- Page Header & Order Search --}}
        <section class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-8" dusk="orders-header">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-surface-container text-primary-container font-label-sm text-label-sm tracking-wider mb-3">
                    <span class="w-2 h-2 rounded-full bg-secondary"></span>
                    <span>PESANAN SAYA • FAIR-TRADE TRACKING</span>
                </div>
                <h1 class="font-headline-lg text-headline-lg text-primary tracking-tight">Daftar Pesanan Saya</h1>
                <p class="font-body-lg text-body-lg text-on-surface-variant mt-1.5">
                    Pantau progres pembayaran, produksi sanggar, pengiriman kurir, dan konfirmasi penerimaan pesanan kriya Anda.
                </p>
            </div>

            <form method="GET" action="{{ route('buyer.orders.index') }}" class="w-full lg:w-80 shrink-0" dusk="orders-search-form">
                @if (($activeTab ?? 'all') !== 'all')
                    <input type="hidden" name="status" value="{{ $activeTab }}">
                @endif
                <div class="relative flex items-center bg-surface-container-lowest rounded-full px-4 py-2.5 border border-outline-variant/60 focus-within:border-primary shadow-sm transition-colors">
                    <span class="material-symbols-outlined text-on-surface-variant text-[20px] mr-2">search</span>
                    <input
                        type="text"
                        name="q"
                        value="{{ $search ?? '' }}"
                        dusk="orders-search-input"
                        placeholder="Cari nomor pesanan atau pengrajin..."
                        class="w-full bg-transparent border-none p-0 font-body-md text-body-md text-on-surface placeholder:text-on-surface-variant/70 focus:outline-none"
                    >
                    @if (!empty($search))
                        <a href="{{ route('buyer.orders.index', $activeTab !== 'all' ? ['status' => $activeTab] : []) }}" class="text-on-surface-variant hover:text-primary ml-1" title="Hapus pencarian">
                            <span class="material-symbols-outlined text-[18px]">close</span>
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Horizontal Status Filter Tabs --}}
        <section class="mb-8 overflow-x-auto pb-2" dusk="orders-status-tabs">
            <div class="flex items-center gap-2.5 min-w-max">
                @foreach ($statusTabs as $tabKey => $tabLabel)
                    @php
                        $isActive = ($activeTab ?? 'all') === $tabKey;
                        $count = (int) ($statusCounts[$tabKey] ?? 0);
                        $tabParams = array_filter([
                            'status' => $tabKey === 'all' ? null : $tabKey,
                            'q' => !empty($search) ? $search : null,
                        ], fn ($v) => $v !== null && $v !== '');
                    @endphp
                    <a
                        href="{{ route('buyer.orders.index', $tabParams) }}"
                        dusk="status-tab-{{ $tabKey }}"
                        class="px-4 py-2 rounded-full font-label-md text-label-md transition-colors {{ $isActive ? 'bg-primary text-on-primary shadow-sm font-bold' : 'bg-surface-container-lowest text-on-surface border border-outline-variant/60 hover:border-primary' }}"
                    >
                        {{ $tabLabel }} ({{ $count }})
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Order Cards List --}}
        @if ($orders->isEmpty())
            <section dusk="orders-empty" class="bg-surface-container-lowest rounded-2xl p-12 text-center shadow-[0_4px_20px_-2px_rgba(19,78,72,0.04)] border border-outline-variant/30 flex flex-col items-center">
                <div class="w-20 h-20 rounded-full bg-surface-container flex items-center justify-center text-primary-container mb-4">
                    <span class="material-symbols-outlined text-[36px]">inventory_2</span>
                </div>
                <h2 class="font-headline-md text-headline-md text-on-surface">
                    {{ ($activeTab ?? 'all') !== 'all' || !empty($search) ? 'Tidak Ada Pesanan yang Cocok' : 'Belum Ada Pesanan Kriya' }}
                </h2>
                <p class="font-body-md text-body-md text-on-surface-variant max-w-md mt-2">
                    @if (($activeTab ?? 'all') !== 'all' || !empty($search))
                        Belum ada pesanan pada filter status atau kata kunci pencarian tersebut. Coba lihat semua pesanan Anda.
                    @else
                        Anda belum memiliki pesanan aktif. Jelajahi karya kriya autentik dari pengrajin Nusantara dengan jaminan Fair-Trade.
                    @endif
                </p>
                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    @if (($activeTab ?? 'all') !== 'all' || !empty($search))
                        <a href="{{ route('buyer.orders.index') }}" class="px-5 py-2.5 rounded-xl border border-primary text-primary font-label-lg text-label-lg hover:bg-surface-container transition-colors">
                            Lihat Semua Pesanan
                        </a>
                    @endif
                    <a href="{{ route('products.index') }}" dusk="orders-explore-btn" class="px-6 py-2.5 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-lg text-label-lg transition-colors inline-flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">storefront</span>
                        <span>Jelajahi Katalog Kriya</span>
                    </a>
                </div>
            </section>
        @else
            <section class="flex flex-col gap-6" dusk="orders-list">
                @foreach ($orders as $order)
                    @php
                        $badgeStyle = match ($order['status_meta']['badge']) {
                            'success' => 'bg-tertiary-fixed text-tertiary',
                            'warning' => 'bg-secondary-fixed text-on-secondary-fixed-variant',
                            'danger' => 'bg-error-container text-on-error-container',
                            default => 'bg-surface-container text-primary-container',
                        };

                        $statusIcon = match ($order['status_meta']['group']) {
                            'completed' => 'check_circle',
                            'shipped' => 'local_shipping',
                            'processing' => 'handyman',
                            'cancelled' => 'cancel',
                            default => 'schedule',
                        };

                        $paymentApproved = !empty($order['payment']['latest'])
                            && in_array($order['payment']['latest']['status'], ['approved', 'verified', 'paid'], true);
                        $firstItem = $order['items']->first();
                        $extraItemsCount = max(0, $order['items']->count() - 1);
                        $isDelivered = $order['status'] === 'delivered';
                    @endphp

                    <article
                        dusk="order-card-{{ $order['id'] }}"
                        class="bg-surface-container-lowest rounded-2xl p-6 shadow-[0_4px_20px_-2px_rgba(19,78,72,0.04)] hover:shadow-[0_12px_28px_-4px_rgba(19,78,72,0.08)] border border-outline-variant/30 transition-all"
                    >
                        {{-- Top Meta & Status Badges --}}
                        <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-surface-container-high">
                            <div class="flex flex-wrap items-center gap-3">
                                <span dusk="order-number-{{ $order['id'] }}" class="font-headline-sm text-headline-sm text-primary font-bold">
                                    #{{ $order['order_number'] }}
                                </span>
                                @if ($order['created_at'])
                                    <span class="text-on-surface-variant">•</span>
                                    <span class="font-body-md text-body-md text-on-surface-variant">
                                        {{ $order['created_at']->translatedFormat('d M Y') }}
                                    </span>
                                @endif
                                @if (!empty($order['checkout_group']))
                                    <span class="px-2.5 py-0.5 rounded-full bg-surface-container text-on-surface-variant font-label-sm text-label-sm">
                                        Checkout Multi-Artisan #{{ $order['checkout_group'] }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($paymentApproved && !$order['is_completed'] && !$order['is_cancelled'])
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-tertiary-fixed text-tertiary font-label-md text-label-md">
                                        <span class="material-symbols-outlined text-[15px]">check_circle</span>
                                        Pembayaran Lunas
                                    </span>
                                @endif

                                @if ($order['payment']['is_rejected'])
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-error-container text-on-error-container font-label-md text-label-md">
                                        <span class="material-symbols-outlined text-[15px]">warning</span>
                                        Bukti Transfer Ditolak — Unggah Ulang
                                    </span>
                                @endif

                                <span dusk="order-status-badge-{{ $order['id'] }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full {{ $badgeStyle }} font-label-md text-label-md font-bold">
                                    <span class="material-symbols-outlined text-[15px]">{{ $statusIcon }}</span>
                                    {{ $order['status_meta']['label'] }}
                                </span>

                                @if ($order['is_completed'] && !empty($order['has_reviewed']))
                                    @php
                                        $avgRating = $order['reviews']->first()['rating'] ?? 5;
                                    @endphp
                                    <span dusk="order-reviewed-badge-{{ $order['id'] }}" class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-tertiary-fixed text-tertiary font-label-md text-label-md font-semibold">
                                        <span class="material-symbols-outlined text-[15px]" style="font-variation-settings: 'FILL' 1;">star</span>
                                        Sudah Diulas ({{ $avgRating }}/5)
                                    </span>
                                @endif

                                @if (!empty($order['dispute']))
                                    @php
                                        $cardDisputeBadge = match ($order['dispute']['badge']) {
                                            'success' => 'bg-tertiary-fixed text-tertiary',
                                            'info' => 'bg-primary-fixed text-on-primary-fixed',
                                            'danger' => 'bg-error-container text-on-error-container',
                                            default => 'bg-secondary-fixed text-on-secondary-fixed-variant',
                                        };
                                    @endphp
                                    <span dusk="order-dispute-badge-{{ $order['id'] }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full {{ $cardDisputeBadge }} font-label-md text-label-md font-bold">
                                        <span class="material-symbols-outlined text-[15px]">gavel</span>
                                        Dispute: {{ $order['dispute']['status_label'] }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Artisan Store Header --}}
                        <div class="flex flex-wrap items-center gap-2 py-3.5">
                            <span class="material-symbols-outlined text-primary-container text-[18px]">storefront</span>
                            <span class="font-label-lg text-label-lg text-on-surface font-semibold">
                                {{ $order['artisan']['workshop_name'] }} • {{ $order['artisan']['name'] }}
                                @if (!empty($order['artisan']['location']))
                                    <span class="text-on-surface-variant font-normal">({{ $order['artisan']['location'] }})</span>
                                @endif
                            </span>
                            @if ($order['artisan']['is_verified'])
                                <span class="material-symbols-outlined text-primary-container text-[18px]" style="font-variation-settings: 'FILL' 1;" title="Pengrajin Terverifikasi">verified</span>
                            @endif
                        </div>

                        {{-- Item Summary & Total --}}
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-surface-container-low rounded-xl p-4">
                            <div class="flex items-center gap-4 min-w-0">
                                @if (!empty($firstItem['image']))
                                    <img
                                        src="{{ $firstItem['image'] }}"
                                        alt="{{ $firstItem['name'] }}"
                                        class="w-20 h-20 rounded-xl object-cover shrink-0 bg-surface-container border border-outline-variant/20"
                                    >
                                @else
                                    <div class="w-20 h-20 rounded-xl bg-surface-container flex items-center justify-center text-primary-container shrink-0">
                                        <span class="material-symbols-outlined text-[28px]">local_mall</span>
                                    </div>
                                @endif

                                <div class="min-w-0">
                                    <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold truncate">
                                        {{ $firstItem ? $firstItem['name'] : ('Pesanan Kriya #' . $order['order_number']) }}
                                    </h2>
                                    <div class="flex flex-wrap items-center gap-2 font-body-md text-body-md text-on-surface-variant mt-1">
                                        @if ($firstItem)
                                            <span>{{ $firstItem['quantity'] }} pcs</span>
                                            @if ($extraItemsCount > 0)
                                                <span>•</span>
                                                <span class="font-medium text-on-surface">+{{ $extraItemsCount }} produk lainnya</span>
                                            @endif
                                            <span>•</span>
                                            <span class="inline-flex items-center gap-1 text-primary-container font-label-md text-label-md">
                                                <span class="material-symbols-outlined text-[14px]">eco</span>
                                                Fair-Price {{ $firstItem['fair_trade_percent'] }}%
                                            </span>
                                        @else
                                            <span>Ringkasan pesanan kurasi pengrajin UEMKAEM</span>
                                        @endif
                                    </div>
                                    @if (!empty($order['shipping']['courier']) || !empty($order['shipping']['tracking_number']))
                                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">
                                            Kurir: <strong class="text-on-surface">{{ $order['shipping']['courier'] ?: 'Ekspedisi Mitra' }}</strong>
                                            @if (!empty($order['shipping']['tracking_number']))
                                                • Resi: <span class="font-semibold text-primary">{{ $order['shipping']['tracking_number'] }}</span>
                                            @endif
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-col md:items-end justify-center shrink-0">
                                <span class="font-body-sm text-body-sm text-on-surface-variant">Total Pesanan</span>
                                <span dusk="order-total-{{ $order['id'] }}" class="font-headline-md text-headline-md text-primary font-extrabold">
                                    Rp {{ number_format($order['amounts']['total_amount'], 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        {{-- Bottom Action Bar --}}
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-4 mt-4 border-t border-surface-container-high">
                            <div>
                                @if (!empty($order['dispute']))
                                    <span class="font-body-sm text-body-sm text-on-surface-variant">
                                        Tiket sengketa <strong class="text-primary">#{{ $order['dispute']['ticket_code'] }}</strong> • {{ $order['dispute']['status_label'] }}
                                    </span>
                                @elseif ($order['is_completed'] && !empty($order['has_reviewed']))
                                    <span class="inline-flex items-center gap-1.5 font-body-sm text-body-sm text-tertiary font-medium">
                                        <span class="material-symbols-outlined text-[16px]" style="font-variation-settings: 'FILL' 1;">verified</span>
                                        Ulasan Anda telah tersimpan. Terima kasih telah mendukung pengrajin lokal!
                                    </span>
                                @elseif ($order['is_completed'])
                                    <span class="font-body-sm text-body-sm text-on-surface-variant">
                                        Pesanan selesai — bagikan rating &amp; ulasan Anda untuk pengrajin.
                                    </span>
                                @elseif ($order['payment']['is_rejected'] && !empty($order['payment']['rejection_reason']))
                                    <span class="font-body-sm text-body-sm text-error">
                                        Alasan tolak: {{ $order['payment']['rejection_reason'] }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-3 ml-auto">
                                @if ($order['payment']['needs_upload'] && !$order['is_cancelled'] && !$order['is_completed'])
                                    <a
                                        href="{{ $order['payment']['reupload_url'] }}"
                                        dusk="order-reupload-{{ $order['id'] }}"
                                        class="px-5 py-2.5 rounded-xl bg-secondary hover:bg-on-secondary-fixed-variant text-on-secondary font-label-lg text-label-lg inline-flex items-center gap-2 transition-colors"
                                    >
                                        <span class="material-symbols-outlined text-[18px]">upload_file</span>
                                        <span>{{ $order['payment']['is_rejected'] ? 'Unggah Ulang Bukti' : 'Bayar / Unggah Bukti' }}</span>
                                    </a>
                                @endif

                                @if (!empty($order['dispute']))
                                    <a
                                        href="{{ $order['urls']['detail'] }}#section-dispute"
                                        dusk="order-dispute-link-{{ $order['id'] }}"
                                        class="px-4 py-2.5 rounded-xl bg-secondary-fixed/70 hover:bg-secondary-fixed text-on-secondary-fixed-variant font-label-lg text-label-lg inline-flex items-center gap-1.5 transition-colors"
                                    >
                                        <span class="material-symbols-outlined text-[18px]">gavel</span>
                                        <span>Status Dispute</span>
                                    </a>
                                @elseif (!empty($order['can_submit_dispute']))
                                    <a
                                        href="{{ $order['urls']['detail'] }}#section-dispute"
                                        dusk="order-dispute-link-{{ $order['id'] }}"
                                        class="px-4 py-2.5 rounded-xl border border-secondary/60 text-secondary hover:bg-secondary-fixed/40 font-label-lg text-label-lg inline-flex items-center gap-1.5 transition-colors"
                                    >
                                        <span class="material-symbols-outlined text-[18px]">report_problem</span>
                                        <span>Ajukan Dispute</span>
                                    </a>
                                @endif

                                @if ($order['is_completed'])
                                    <a
                                        href="{{ $order['urls']['detail'] }}#section-review"
                                        dusk="order-review-link-{{ $order['id'] }}"
                                        class="px-5 py-2.5 rounded-xl {{ !empty($order['has_reviewed']) ? 'border border-tertiary/50 text-tertiary hover:bg-tertiary-fixed/40' : 'bg-primary-container hover:bg-primary text-on-primary shadow-sm' }} font-label-lg text-label-lg inline-flex items-center gap-1.5 transition-colors"
                                    >
                                        <span class="material-symbols-outlined text-[18px]">{{ !empty($order['has_reviewed']) ? 'visibility' : 'rate_review' }}</span>
                                        <span>{{ !empty($order['has_reviewed']) ? 'Lihat Ulasan' : 'Beri Ulasan' }}</span>
                                    </a>
                                @endif

                                <a
                                    href="{{ $order['urls']['detail'] }}"
                                    dusk="order-track-link-{{ $order['id'] }}"
                                    class="px-5 py-2.5 rounded-xl border border-primary text-primary font-label-lg text-label-lg hover:bg-surface-container transition-colors"
                                >
                                    Lacak Pesanan
                                </a>

                                @if ($isDelivered && $order['can_confirm_receipt'])
                                    <button
                                        type="button"
                                        dusk="order-quick-confirm-{{ $order['id'] }}"
                                        data-action="{{ $order['urls']['confirm_receipt'] }}"
                                        data-order-number="#{{ $order['order_number'] }}"
                                        onclick="openQuickConfirmModal(this)"
                                        class="px-5 py-2.5 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-lg text-label-lg inline-flex items-center gap-2 transition-colors shadow-sm"
                                    >
                                        <span class="material-symbols-outlined text-[18px]">task_alt</span>
                                        <span>Konfirmasi Diterima</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>

            {{-- Pagination Bar --}}
            @if ($orders->hasPages())
                <div dusk="orders-pagination" class="mt-8 flex flex-col sm:flex-row items-center justify-between gap-4 p-5 bg-surface-container-lowest rounded-2xl shadow-sm border border-outline-variant/30">
                    <span class="font-label-md text-label-md text-on-surface-variant">
                        Halaman {{ $orders->currentPage() }} dari {{ $orders->lastPage() }} • Menampilkan {{ $orders->count() }} dari {{ $orders->total() }} pesanan
                    </span>
                    <nav class="flex items-center gap-2" aria-label="Pagination">
                        @if ($orders->onFirstPage())
                            <span class="w-9 h-9 rounded-lg bg-surface-container flex items-center justify-center text-on-surface opacity-40 cursor-not-allowed">
                                <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                            </span>
                        @else
                            <a href="{{ $orders->previousPageUrl() }}" class="w-9 h-9 rounded-lg bg-surface-container flex items-center justify-center text-on-surface hover:bg-surface-container-high transition-colors">
                                <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                            </a>
                        @endif

                        @for ($page = 1; $page <= $orders->lastPage(); $page++)
                            @if ($page == $orders->currentPage())
                                <span aria-current="page" class="w-9 h-9 rounded-lg bg-primary text-on-primary font-label-md text-label-md flex items-center justify-center shadow-sm">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $orders->url($page) }}" class="w-9 h-9 rounded-lg bg-surface-container-lowest text-on-surface font-label-md text-label-md flex items-center justify-center hover:bg-surface-container transition-colors">
                                    {{ $page }}
                                </a>
                            @endif
                        @endfor

                        @if ($orders->hasMorePages())
                            <a href="{{ $orders->nextPageUrl() }}" class="w-9 h-9 rounded-lg bg-surface-container flex items-center justify-center text-on-surface hover:bg-surface-container-high transition-colors">
                                <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                            </a>
                        @else
                            <span class="w-9 h-9 rounded-lg bg-surface-container flex items-center justify-center text-on-surface opacity-40 cursor-not-allowed">
                                <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                            </span>
                        @endif
                    </nav>
                </div>
            @endif
        @endif
    </div>

    {{-- Quick Confirmation Modal (Daftar Pesanan) --}}
    <div
        id="quick-confirm-modal"
        dusk="quick-confirm-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 backdrop-blur-sm p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="quick-confirm-title"
        onclick="if (event.target === this) closeQuickConfirmModal()"
    >
        <div class="bg-surface-container-lowest rounded-2xl max-w-md w-full p-6 shadow-2xl border border-outline-variant/40">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-full bg-tertiary-fixed text-tertiary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[22px]">verified_user</span>
                </div>
                <h3 id="quick-confirm-title" class="font-headline-md text-headline-md text-primary">
                    Konfirmasi Pesanan Diterima?
                </h3>
            </div>
            <p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">
                Pastikan produk kriya untuk pesanan <strong id="quick-confirm-order-label" class="text-on-surface"></strong> telah diterima sesuai pesanan dan dalam kondisi baik. Status pesanan akan diubah menjadi <strong>Selesai</strong>.
            </p>
            <form id="quick-confirm-form" method="POST" action="" class="mt-6 flex items-center justify-end gap-3">
                @csrf
                @method('PATCH')
                <button
                    type="button"
                    onclick="closeQuickConfirmModal()"
                    class="px-5 py-2.5 rounded-xl border border-outline-variant text-on-surface font-label-lg text-label-lg hover:bg-surface-container transition-colors"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    dusk="quick-confirm-submit"
                    class="px-5 py-2.5 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-lg text-label-lg transition-colors shadow-sm"
                >
                    Ya, Konfirmasi Selesai
                </button>
            </form>
        </div>
    </div>

    <script>
        function openQuickConfirmModal(btn) {
            const modal = document.getElementById('quick-confirm-modal');
            const form = document.getElementById('quick-confirm-form');
            const label = document.getElementById('quick-confirm-order-label');
            if (!modal || !form) return;

            form.setAttribute('action', btn.dataset.action || '');
            if (label) label.textContent = btn.dataset.orderNumber || '';

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeQuickConfirmModal() {
            const modal = document.getElementById('quick-confirm-modal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeQuickConfirmModal();
            }
        });
    </script>
@endsection
