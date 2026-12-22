@extends('layouts.buyer')

@section('title', 'Detail Pesanan #' . $order['order_number'] . ' - UEMKAEM Kriya Nusantara')

@section('content')
    @php
        $badgeStyle = match ($order['status_meta']['badge']) {
            'success' => 'bg-tertiary-fixed text-tertiary',
            'warning' => 'bg-secondary-fixed text-on-secondary-fixed-variant',
            'danger' => 'bg-error-container text-on-error-container',
            default => 'bg-surface-container text-primary-container',
        };

        $latestPayment = $order['payment']['latest'];
        $paymentApproved = $latestPayment && in_array($latestPayment['status'], ['approved', 'verified', 'paid'], true);
        $paymentPendingReview = $latestPayment && $latestPayment['status'] === 'pending';
    @endphp

    <div class="w-full max-w-7xl mx-auto px-margin py-space-lg">
        {{-- Breadcrumb --}}
        <nav aria-label="Breadcrumb" dusk="order-detail-breadcrumb" class="flex flex-wrap items-center gap-2 font-body-md text-body-md text-on-surface-variant mb-6">
            <a href="{{ route('home') }}" class="hover:text-primary transition-colors">Beranda</a>
            <span class="material-symbols-outlined text-[16px] text-outline">chevron_right</span>
            <a href="{{ route('buyer.orders.index') }}" dusk="back-to-orders" class="hover:text-primary transition-colors">Pesanan Saya</a>
            <span class="material-symbols-outlined text-[16px] text-outline">chevron_right</span>
            <span class="text-primary font-semibold">Detail Pesanan #{{ $order['order_number'] }}</span>
        </nav>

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
        @if (session('review_error'))
            <div dusk="review-flash-error" class="mb-6 flex items-center gap-3 px-5 py-4 rounded-2xl bg-error-container text-on-error-container font-label-lg text-label-lg shadow-sm">
                <span class="material-symbols-outlined text-[20px]">error</span>
                <span>{{ session('review_error') }}</span>
            </div>
        @endif
        @if (session('dispute_success'))
            <div dusk="dispute-flash-success" class="mb-6 flex items-center gap-3 px-5 py-4 rounded-2xl bg-tertiary-fixed text-tertiary font-label-lg text-label-lg shadow-sm">
                <span class="material-symbols-outlined text-[20px]">gavel</span>
                <span>{{ session('dispute_success') }}</span>
            </div>
        @endif
        @if (session('dispute_error'))
            <div dusk="dispute-flash-error" class="mb-6 flex items-center gap-3 px-5 py-4 rounded-2xl bg-error-container text-on-error-container font-label-lg text-label-lg shadow-sm">
                <span class="material-symbols-outlined text-[20px]">error</span>
                <span>{{ session('dispute_error') }}</span>
            </div>
        @endif

        {{-- Top Summary Banner & Horizontal 4-Step Progress Stepper --}}
        <section dusk="order-summary-card" class="bg-surface-container-lowest rounded-2xl p-6 md:p-8 shadow-[0_4px_20px_-2px_rgba(19,78,72,0.04)] border border-outline-variant/30 mb-8">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 pb-8 border-b border-surface-container-high">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-3">
                        <h1 dusk="order-detail-title" class="font-headline-lg text-headline-lg text-primary tracking-tight">
                            Pesanan #{{ $order['order_number'] }}
                        </h1>
                        <span dusk="order-detail-status" class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full {{ $badgeStyle }} font-label-md text-label-md font-bold">
                            <span class="material-symbols-outlined text-[15px]">
                                {{ $order['is_completed'] ? 'check_circle' : ($order['is_cancelled'] ? 'cancel' : 'local_shipping') }}
                            </span>
                            {{ $order['status_meta']['label'] }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 font-body-md text-body-md text-on-surface-variant">
                        @if ($order['created_at'])
                            <span class="inline-flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-outline">calendar_today</span>
                                {{ $order['created_at']->translatedFormat('d M Y, H:i') }} WIB
                            </span>
                            <span class="text-outline-variant">•</span>
                        @endif
                        <span class="inline-flex items-center gap-1.5 text-on-surface font-medium">
                            @if ($order['artisan']['is_verified'])
                                <span class="material-symbols-outlined text-[16px] text-primary-container" style="font-variation-settings: 'FILL' 1;">verified</span>
                            @endif
                            {{ $order['artisan']['workshop_name'] }} • {{ $order['artisan']['name'] }}
                            @if (!empty($order['artisan']['location']))
                                ({{ $order['artisan']['location'] }})
                            @endif
                        </span>
                    </div>
                </div>

                <div class="shrink-0">
                    @if ($order['can_confirm_receipt'])
                        <button
                            type="button"
                            dusk="confirm-receipt-trigger-top"
                            onclick="openConfirmModal()"
                            class="w-full lg:w-auto px-6 py-3 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-lg text-label-lg inline-flex items-center justify-center gap-2 transition-colors shadow-sm"
                        >
                            <span class="material-symbols-outlined text-[20px]">check_circle</span>
                            <span>Konfirmasi Pesanan Diterima</span>
                        </button>
                    @elseif ($order['is_completed'])
                        <span dusk="order-completed-badge" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-tertiary-fixed text-tertiary font-label-lg text-label-lg font-bold">
                            <span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' 1;">verified</span>
                            <span>Selesai</span>
                        </span>
                    @endif
                </div>
            </div>

            {{-- Horizontal 4-Step Progress Stepper: Pembayaran -> Produksi -> Pengiriman -> Selesai --}}
            <div class="pt-8" dusk="order-stepper">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-5 relative">
                    @foreach ($order['stepper'] as $step)
                        @php
                            $stepState = $step['state'];
                            $circleClass = match ($stepState) {
                                'completed' => 'bg-primary-container text-on-primary',
                                'active' => 'bg-secondary text-on-secondary ring-4 ring-secondary-fixed',
                                'cancelled' => 'bg-error text-on-error',
                                default => 'bg-surface-container-low border-2 border-outline-variant text-outline',
                            };
                            $icon = match ($step['key']) {
                                'payment' => $stepState === 'completed' ? 'check' : ($stepState === 'cancelled' ? 'close' : 'payments'),
                                'production' => $stepState === 'completed' ? 'check' : 'handyman',
                                'shipping' => $stepState === 'completed' ? 'check' : 'package_2',
                                default => $stepState === 'completed' ? 'check' : 'flag',
                            };
                            $titleClass = match ($stepState) {
                                'completed' => 'text-primary',
                                'active' => 'text-secondary',
                                'cancelled' => 'text-error',
                                default => 'text-on-surface-variant',
                            };
                            $subCaption = match ($step['key']) {
                                'payment' => $paymentApproved
                                    ? ('Terverifikasi' . ($latestPayment['verified_at'] ? ' ' . $latestPayment['verified_at']->translatedFormat('d M') : ''))
                                    : ($order['payment']['is_rejected'] ? 'Bukti ditolak' : ($paymentPendingReview ? 'Menunggu verifikasi' : 'Menunggu bayar')),
                                'production' => $order['production']['status_label'],
                                'shipping' => $order['shipping']['delivered_at']
                                    ? ('Tiba ' . $order['shipping']['delivered_at']->translatedFormat('d M'))
                                    : ($order['shipping']['shipped_at'] ? ('Dikirim ' . $order['shipping']['shipped_at']->translatedFormat('d M')) : 'Menunggu pengiriman'),
                                default => $order['is_completed']
                                    ? ('Selesai' . ($order['completed_at'] ? ' ' . $order['completed_at']->translatedFormat('d M') : ''))
                                    : ($order['is_cancelled'] ? 'Pesanan dibatalkan' : 'Menunggu konfirmasi'),
                            };
                        @endphp

                        <div dusk="stepper-step-{{ $step['key'] }}" data-state="{{ $stepState }}" class="flex items-start md:flex-col md:items-center text-left md:text-center gap-3">
                            <div class="w-10 h-10 rounded-full {{ $circleClass }} flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[20px]">{{ $icon }}</span>
                            </div>
                            <div>
                                <p class="font-label-lg text-label-lg font-bold {{ $titleClass }}">{{ $step['label'] }}</p>
                                <p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">{{ $subCaption }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Two-Column Detail Body --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- LEFT COLUMN (8 cols) --}}
            <div class="lg:col-span-8 space-y-6">
                {{-- 1. Panel Status Pembayaran --}}
                <section dusk="panel-payment" class="bg-surface-container-lowest rounded-2xl p-6 shadow-[0_4px_20px_-2px_rgba(19,78,72,0.04)] border border-outline-variant/30">
                    <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-surface-container-low flex items-center justify-center text-primary-container">
                                <span class="material-symbols-outlined">payments</span>
                            </div>
                            <div>
                                <h2 class="font-headline-md text-headline-md text-primary">Status Pembayaran</h2>
                                <p class="font-body-sm text-body-sm text-on-surface-variant">
                                    @if ($paymentApproved && $latestPayment['verified_at'])
                                        Diverifikasi oleh {{ $latestPayment['verifier_name'] ?: 'Admin UEMKAEM' }} pada {{ $latestPayment['verified_at']->translatedFormat('d M Y, H:i') }} WIB
                                    @elseif ($order['payment']['is_rejected'])
                                        Bukti pembayaran ditolak oleh admin — silakan unggah ulang bukti transfer.
                                    @elseif ($paymentPendingReview)
                                        Bukti transfer telah diterima dan sedang menunggu verifikasi admin.
                                    @else
                                        Menunggu pembayaran dan unggah bukti transfer dari pembeli.
                                    @endif
                                </p>
                            </div>
                        </div>

                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-label-md text-label-md font-bold {{ $paymentApproved ? 'bg-tertiary-fixed text-tertiary' : ($order['payment']['is_rejected'] ? 'bg-error-container text-on-error-container' : 'bg-secondary-fixed text-on-secondary-fixed-variant') }}">
                            <span class="material-symbols-outlined text-[15px]">
                                {{ $paymentApproved ? 'verified' : ($order['payment']['is_rejected'] ? 'error' : 'schedule') }}
                            </span>
                            {{ $latestPayment ? $latestPayment['status_label'] : 'Belum Ada Bukti Bayar' }}
                        </span>
                    </div>

                    @if ($latestPayment && !empty($latestPayment['proof_url']))
                        <div class="flex flex-wrap items-center justify-between gap-3 py-3 px-4 rounded-xl bg-surface-container-low mb-4">
                            <span class="font-body-md text-body-md text-on-surface">
                                Bukti diunggah pada <strong>{{ $latestPayment['created_at'] ? $latestPayment['created_at']->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}</strong>
                            </span>
                            <a href="{{ $latestPayment['proof_url'] }}" target="_blank" rel="noopener" class="font-label-lg text-label-lg text-primary-container hover:text-primary inline-flex items-center gap-1.5 underline underline-offset-4">
                                <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                                <span>Lihat Bukti Transfer</span>
                            </a>
                        </div>
                    @endif

                    @if ($order['payment']['is_rejected'])
                        <div dusk="payment-rejected-box" class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-xl bg-error-container/70 border border-error/25">
                            <div class="flex items-start gap-3">
                                <span class="material-symbols-outlined text-on-error-container text-[20px] shrink-0 mt-0.5">report</span>
                                <div>
                                    <p class="font-label-lg text-label-lg text-on-error-container font-bold">Alasan Penolakan Bukti Bayar</p>
                                    <p class="font-body-sm text-body-sm text-on-error-container mt-0.5">
                                        {{ $order['payment']['rejection_reason'] ?: 'Bukti transfer tidak sesuai atau tidak terbaca. Mohon unggah ulang bukti pembayaran yang jelas.' }}
                                    </p>
                                </div>
                            </div>
                            <a
                                href="{{ $order['payment']['reupload_url'] }}"
                                dusk="payment-reupload-link"
                                class="shrink-0 px-4 py-2.5 rounded-xl bg-error text-on-error font-label-md text-label-md font-bold inline-flex items-center justify-center gap-1.5 hover:opacity-90 transition-opacity"
                            >
                                <span class="material-symbols-outlined text-[16px]">upload_file</span>
                                <span>Unggah Ulang Bukti</span>
                            </a>
                        </div>
                    @elseif ($order['payment']['needs_upload'] && !$order['is_cancelled'])
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-xl bg-surface-container border border-outline-variant/40">
                            <p class="font-body-sm text-body-sm text-on-surface-variant">
                                Selesaikan pembayaran dan unggah bukti transfer agar pesanan segera diteruskan ke pengrajin.
                            </p>
                            <a
                                href="{{ $order['payment']['reupload_url'] }}"
                                class="shrink-0 px-4 py-2.5 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-md text-label-md font-bold inline-flex items-center justify-center gap-1.5 transition-colors"
                            >
                                <span class="material-symbols-outlined text-[16px]">upload_file</span>
                                <span>Unggah Bukti Pembayaran</span>
                            </a>
                        </div>
                    @endif
                </section>

                {{-- 2. Panel Progres Produksi Pengrajin --}}
                <section dusk="panel-production" class="bg-surface-container-lowest rounded-2xl p-6 shadow-[0_4px_20px_-2px_rgba(19,78,72,0.04)] border border-outline-variant/30">
                    <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-surface-container-low flex items-center justify-center text-primary-container">
                                <span class="material-symbols-outlined">handyman</span>
                            </div>
                            <div>
                                <h2 class="font-headline-md text-headline-md text-primary">Progres Produksi Pengrajin</h2>
                                <p class="font-body-sm text-body-sm text-on-surface-variant">
                                    {{ $order['artisan']['workshop_name'] }} • {{ $order['artisan']['name'] }}
                                </p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container text-primary-container font-label-md text-label-md font-semibold">
                            {{ $order['production']['status_label'] }}
                        </span>
                    </div>

                    <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant/30">
                        @if (!empty($order['production']['notes']))
                            <p class="font-label-md text-label-md text-on-surface-variant mb-1">Catatan Pengrajin:</p>
                            <p class="font-body-md text-body-md text-on-surface italic">"{{ $order['production']['notes'] }}"</p>
                        @else
                            <p class="font-body-md text-body-md text-on-surface-variant">
                                @if ($order['production']['status'] === 'completed')
                                    Pesanan telah selesai dikerjakan dan lolos kurasi kualitas sanggar pengrajin.
                                @elseif ($order['production']['status'] === 'in_production')
                                    Pengrajin sedang mengerjakan dan mengemas pesanan kriya Anda secara manual.
                                @else
                                    Pembaruan progres produksi sanggar akan tampil di sini setelah pembayaran terverifikasi.
                                @endif
                            </p>
                        @endif

                        @if ($order['production']['started_at'] || $order['production']['completed_at'] || $order['production']['estimated_days'])
                            <div class="flex flex-wrap gap-4 mt-3 pt-3 border-t border-outline-variant/30 font-body-sm text-body-sm text-on-surface-variant">
                                @if ($order['production']['started_at'])
                                    <span>Mulai produksi: <strong class="text-on-surface">{{ $order['production']['started_at']->translatedFormat('d M Y') }}</strong></span>
                                @endif
                                @if ($order['production']['completed_at'])
                                    <span>Selesai produksi: <strong class="text-on-surface">{{ $order['production']['completed_at']->translatedFormat('d M Y') }}</strong></span>
                                @endif
                                @if ($order['production']['estimated_days'])
                                    <span>Estimasi: <strong class="text-on-surface">{{ $order['production']['estimated_days'] }} hari</strong></span>
                                @endif
                            </div>
                        @endif
                    </div>
                </section>

                {{-- 3. Panel Pengiriman Kurir & Proof of Delivery --}}
                <section dusk="panel-shipping" class="bg-surface-container-lowest rounded-2xl p-6 shadow-[0_4px_20px_-2px_rgba(19,78,72,0.04)] border border-outline-variant/30">
                    <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-surface-container-low flex items-center justify-center text-primary-container">
                                <span class="material-symbols-outlined">local_shipping</span>
                            </div>
                            <div>
                                <h2 class="font-headline-md text-headline-md text-primary">Pengiriman Kurir &amp; Proof of Delivery</h2>
                                <p class="font-body-sm text-body-sm text-on-surface-variant">
                                    @if (!empty($order['shipping']['courier']) || !empty($order['shipping']['tracking_number']))
                                        {{ $order['shipping']['courier'] ?: 'Kurir Mitra' }}
                                        @if (!empty($order['shipping']['service']))
                                            ({{ $order['shipping']['service'] }})
                                        @endif
                                        @if (!empty($order['shipping']['tracking_number']))
                                            • No. Resi: <strong class="text-on-surface">{{ $order['shipping']['tracking_number'] }}</strong>
                                        @endif
                                    @else
                                        Detail kurir dan nomor resi akan tampil setelah paket diserahkan ke ekspedisi.
                                    @endif
                                </p>
                            </div>
                        </div>

                        @if ($order['shipping']['delivered_at'] || $order['shipping']['shipped_at'])
                            <div class="text-left sm:text-right">
                                @if ($order['shipping']['delivered_at'])
                                    <p class="font-label-md text-label-md text-primary-container font-bold">
                                        Tiba: {{ $order['shipping']['delivered_at']->translatedFormat('d M Y, H:i') }} WIB
                                    </p>
                                @endif
                                @if ($order['shipping']['shipped_at'])
                                    <p class="font-body-sm text-body-sm text-on-surface-variant">
                                        Dikirim: {{ $order['shipping']['shipped_at']->translatedFormat('d M Y') }}
                                    </p>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if (!empty($order['shipping']['proof_of_delivery_url']))
                        <div dusk="pod-preview-card" class="flex flex-col sm:flex-row gap-4 p-4 rounded-xl bg-surface-container-low border border-outline-variant/40">
                            <div class="relative w-full sm:w-44 h-36 rounded-xl overflow-hidden shrink-0 bg-surface-container group">
                                <img
                                    id="pod-thumb-img"
                                    src="{{ $order['shipping']['proof_of_delivery_url'] }}"
                                    alt="Foto Proof of Delivery Pesanan #{{ $order['order_number'] }}"
                                    class="w-full h-full object-cover cursor-zoom-in"
                                    onclick="openPodZoom()"
                                >
                                <button
                                    type="button"
                                    aria-label="Perbesar foto proof of delivery"
                                    onclick="openPodZoom()"
                                    class="absolute bottom-2 right-2 w-8 h-8 rounded-full bg-primary-container/90 text-on-primary flex items-center justify-center hover:bg-primary transition-colors shadow"
                                >
                                    <span class="material-symbols-outlined text-[16px]">zoom_in</span>
                                </button>
                            </div>
                            <div class="flex flex-col justify-center space-y-1.5">
                                <span class="inline-flex items-center gap-1 font-label-md text-label-md text-primary-container font-bold">
                                    <span class="material-symbols-outlined text-[16px]">photo_camera</span>
                                    Foto Proof of Delivery (POD)
                                </span>
                                @if (!empty($order['shipping']['receiver_name']))
                                    <p class="font-headline-sm text-headline-sm text-on-surface font-bold">
                                        Diterima oleh: {{ $order['shipping']['receiver_name'] }}
                                    </p>
                                @endif
                                <p class="font-body-md text-body-md text-on-surface-variant">
                                    {{ $order['shipping']['delivery_notes'] ?: 'Paket telah diserahkan kurir di alamat tujuan sesuai bukti foto terlampir.' }}
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="flex items-center gap-3 p-4 rounded-xl bg-surface-container-low border border-outline-variant/30 text-on-surface-variant">
                            <span class="material-symbols-outlined text-[22px] text-outline">photo_camera</span>
                            <p class="font-body-md text-body-md">
                                Foto <em>Proof of Delivery</em> (POD) belum tersedia — akan muncul otomatis setelah kurir mengunggah bukti serah terima paket.
                            </p>
                        </div>
                    @endif
                </section>

                {{-- 4. Rincian Item Produk & Ringkasan Biaya --}}
                <section dusk="panel-items" class="bg-surface-container-lowest rounded-2xl p-6 shadow-[0_4px_20px_-2px_rgba(19,78,72,0.04)] border border-outline-variant/30">
                    <h2 class="font-headline-md text-headline-md text-primary mb-5">Rincian Item Produk &amp; Ringkasan Biaya</h2>

                    @if ($order['items']->isNotEmpty())
                        <div class="divide-y divide-surface-container-high pb-4 border-b border-surface-container-high">
                            @foreach ($order['items'] as $item)
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 py-4 first:pt-0">
                                    <div class="flex items-center gap-4">
                                        @if (!empty($item['image']))
                                            <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" class="w-20 h-20 rounded-xl object-cover shrink-0 border border-outline-variant/30 bg-surface-container">
                                        @else
                                            <div class="w-20 h-20 rounded-xl bg-surface-container flex items-center justify-center text-primary-container shrink-0">
                                                <span class="material-symbols-outlined text-[28px]">local_mall</span>
                                            </div>
                                        @endif
                                        <div class="space-y-1">
                                            <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">
                                                @if (!empty($item['slug']))
                                                    <a href="{{ route('products.show', $item['slug']) }}" class="hover:text-primary transition-colors">{{ $item['name'] }}</a>
                                                @else
                                                    {{ $item['name'] }}
                                                @endif
                                            </h3>
                                            <p class="font-body-md text-body-md text-on-surface-variant">
                                                {{ $item['quantity'] }} pcs × Rp {{ number_format($item['unit_price'], 0, ',', '.') }}
                                            </p>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-surface-container-low text-primary-container font-label-sm text-label-sm border border-primary-container/20">
                                                <span class="material-symbols-outlined text-[13px]">eco</span>
                                                Fair-Price Approved • {{ $item['fair_trade_percent'] }}% Hak Perajin
                                            </span>
                                        </div>
                                    </div>
                                    <div class="text-left sm:text-right shrink-0">
                                        <p class="font-headline-sm text-headline-sm text-primary font-bold">
                                            Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-4 rounded-xl bg-surface-container-low mb-4 font-body-md text-body-md text-on-surface-variant">
                            Rincian item produk akan tampil lengkap setelah data item checkout tersinkronisasi.
                        </div>
                    @endif

                    <div class="pt-4 space-y-2.5">
                        <div class="flex items-center justify-between font-body-md text-body-md text-on-surface-variant">
                            <span>Subtotal Produk</span>
                            <span class="text-on-surface font-medium">Rp {{ number_format($order['amounts']['subtotal'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between font-body-md text-body-md text-on-surface-variant">
                            <span>
                                Ongkos Kirim
                                @if (!empty($order['shipping']['courier']))
                                    ({{ $order['shipping']['courier'] }})
                                @endif
                            </span>
                            <span class="text-on-surface font-medium">Rp {{ number_format($order['amounts']['shipping_cost'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between pt-3 border-t border-surface-container-high">
                            <span class="font-headline-sm text-headline-sm text-primary font-bold">Total Pembayaran</span>
                            <span dusk="order-detail-total" class="font-headline-md text-headline-md text-primary font-extrabold">
                                Rp {{ number_format($order['amounts']['total_amount'], 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </section>

                {{-- 5. Timeline Riwayat Status Pesanan --}}
                <section dusk="panel-timeline" class="bg-surface-container-lowest rounded-2xl p-6 shadow-[0_4px_20px_-2px_rgba(19,78,72,0.04)] border border-outline-variant/30">
                    <h2 class="font-headline-md text-headline-md text-primary mb-6">Timeline Riwayat Status Pesanan</h2>

                    @if ($order['timeline']->isNotEmpty())
                        <div class="relative pl-6 space-y-6 border-l-2 border-outline-variant/50 ml-2">
                            @foreach ($order['timeline'] as $entry)
                                <div class="relative">
                                    <span class="absolute -left-[31px] top-1 w-3.5 h-3.5 rounded-full {{ $loop->first ? 'bg-secondary ring-4 ring-secondary-fixed' : 'bg-primary-container' }}"></span>
                                    <p class="font-label-md text-label-md {{ $loop->first ? 'text-secondary font-bold' : 'text-on-surface-variant' }}">
                                        {{ $entry['timestamp'] ? $entry['timestamp']->translatedFormat('d M Y, H:i') : '-' }}
                                        • {{ $entry['actor_name'] }}
                                        @if (!empty($entry['actor_role']))
                                            ({{ ucfirst($entry['actor_role']) }})
                                        @endif
                                    </p>
                                    <p class="font-label-lg text-label-lg text-on-surface font-semibold mt-0.5">{{ $entry['status_label'] }}</p>
                                    <p class="font-body-md text-body-md text-on-surface-variant mt-0.5">{{ $entry['note'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="font-body-md text-body-md text-on-surface-variant">Belum ada catatan riwayat perubahan status.</p>
                    @endif
                </section>

                {{-- 6. Bagian Rate & Review (PBI #28) --}}
                @if ($order['is_completed'] || $order['reviews']->isNotEmpty())
                    @include('buyer.orders.partials.review-section', [
                        'order' => $order,
                        'redirectTo' => 'detail',
                    ])
                @endif

                {{-- 7. Bagian Pengajuan & Status Dispute (PBI #28) --}}
                @if ($order['can_submit_dispute'] || !empty($order['dispute']))
                    @include('buyer.orders.partials.dispute-section', [
                        'order' => $order,
                        'disputeReasons' => $disputeReasons ?? \App\Models\Dispute::REASON_LABELS,
                        'redirectTo' => 'detail',
                    ])
                @endif
            </div>

            {{-- RIGHT COLUMN (4 cols sticky) --}}
            <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-24">
                {{-- 1. Kartu Konfirmasi Penerimaan / Status Selesai --}}
                <section dusk="panel-confirm-action" class="bg-surface-container-lowest rounded-2xl p-6 shadow-[0_4px_20px_-2px_rgba(19,78,72,0.04)] border border-outline-variant/30">
                    @if ($order['can_confirm_receipt'])
                        <h2 class="font-headline-sm text-headline-sm text-primary font-bold mb-2">Konfirmasi Penerimaan</h2>
                        <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed mb-4">
                            Konfirmasi penerimaan akan menandai pesanan <strong>Selesai</strong> dan meneruskan dana Fair-Trade kepada pengrajin.
                        </p>
                        <button
                            type="button"
                            dusk="confirm-receipt-btn"
                            onclick="openConfirmModal()"
                            class="w-full py-3 px-4 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-lg text-label-lg font-bold inline-flex items-center justify-center gap-2 transition-colors shadow-sm"
                        >
                            <span class="material-symbols-outlined text-[20px]">check_circle</span>
                            <span>Konfirmasi Pesanan Diterima</span>
                        </button>
                    @elseif ($order['is_completed'])
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-10 h-10 rounded-full bg-tertiary-fixed text-tertiary flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[22px]" style="font-variation-settings: 'FILL' 1;">verified</span>
                            </div>
                            <div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-tertiary-fixed text-tertiary font-label-sm text-label-sm font-bold">
                                    Selesai
                                </span>
                                <h2 class="font-headline-sm text-headline-sm text-primary font-bold mt-0.5">Pesanan Telah Diterima</h2>
                            </div>
                        </div>
                        <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
                            Terima kasih telah mendukung karya pengrajin lokal Nusantara.
                            @if ($order['completed_at'])
                                Dikonfirmasi pada <strong class="text-on-surface">{{ $order['completed_at']->translatedFormat('d M Y, H:i') }} WIB</strong>.
                            @endif
                        </p>
                    @elseif ($order['is_cancelled'])
                        <div class="flex items-center gap-3 mb-2">
                            <span class="material-symbols-outlined text-error text-[24px]">cancel</span>
                            <h2 class="font-headline-sm text-headline-sm text-error font-bold">Pesanan Dibatalkan</h2>
                        </div>
                        <p class="font-body-sm text-body-sm text-on-surface-variant">
                            Pesanan ini telah dibatalkan dan tidak memerlukan konfirmasi penerimaan.
                        </p>
                    @else
                        <h2 class="font-headline-sm text-headline-sm text-primary font-bold mb-2">Konfirmasi Penerimaan</h2>
                        <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
                            Tombol <strong>Konfirmasi Pesanan Diterima</strong> akan aktif secara otomatis setelah pesanan dikirim atau tiba di alamat Anda.
                        </p>
                    @endif
                </section>

                {{-- 2. Kartu Alamat Pengiriman --}}
                <section dusk="panel-address" class="bg-surface-container-lowest rounded-2xl p-6 shadow-[0_4px_20px_-2px_rgba(19,78,72,0.04)] border border-outline-variant/30">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="material-symbols-outlined text-primary-container text-[20px]">location_on</span>
                        <h2 class="font-headline-sm text-headline-sm text-primary font-bold">Alamat Pengiriman</h2>
                    </div>
                    @if (!empty($order['shipping']['address']) || !empty($order['shipping']['recipient_name']))
                        <p class="font-label-lg text-label-lg text-on-surface font-semibold">
                            {{ $order['shipping']['recipient_name'] ?: auth()->user()->name }}
                            @if (!empty($order['shipping']['recipient_phone']))
                                <span class="text-on-surface-variant font-normal">({{ $order['shipping']['recipient_phone'] }})</span>
                            @endif
                        </p>
                        <p class="font-body-md text-body-md text-on-surface-variant mt-1 leading-relaxed">
                            {{ $order['shipping']['address'] }}
                        </p>
                    @else
                        <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
                            Detail alamat pengiriman pembeli akan tampil otomatis saat data checkout tersambung.
                        </p>
                    @endif
                </section>

                {{-- 3. Area Pasca-Selesai: Ulasan & Dispute (PBI #28) --}}
                @php
                    $postSectionActive = $order['is_completed']
                        || $order['reviews']->isNotEmpty()
                        || $order['can_submit_dispute']
                        || !empty($order['dispute']);
                    $firstReviewRating = $order['reviews']->first()['rating'] ?? null;
                @endphp
                <section dusk="panel-post-completion" class="bg-surface-container-low rounded-2xl p-6 border border-outline-variant/40">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">Ulasan &amp; Dispute</h2>
                        @if ($postSectionActive)
                            <span class="px-2.5 py-0.5 rounded-full bg-tertiary-fixed text-tertiary font-label-sm text-label-sm font-bold">
                                Aktif
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full bg-surface-container-high text-on-surface-variant font-label-sm text-label-sm">
                                Setelah Tiba / Selesai
                            </span>
                        @endif
                    </div>

                    <div class="space-y-2.5">
                        @if ($order['is_completed'] || $order['reviews']->isNotEmpty())
                            <a
                                href="#section-review"
                                dusk="post-review-link"
                                class="w-full py-2.5 px-4 rounded-xl {{ $order['has_reviewed'] ? 'bg-tertiary-fixed text-tertiary hover:opacity-90' : 'bg-primary-container hover:bg-primary text-on-primary' }} font-label-md text-label-md font-bold flex items-center justify-center gap-2 transition-colors shadow-sm"
                            >
                                <span class="material-symbols-outlined text-[18px]">{{ $order['has_reviewed'] ? 'verified' : 'rate_review' }}</span>
                                <span>
                                    @if ($order['has_reviewed'])
                                        Lihat Ulasan Saya{{ $firstReviewRating ? ' (★ ' . $firstReviewRating . '/5)' : '' }}
                                    @else
                                        Tulis Ulasan Produk
                                    @endif
                                </span>
                            </a>
                        @else
                            <button
                                type="button"
                                disabled
                                class="w-full py-2.5 px-4 rounded-xl bg-surface-container-high text-on-surface-variant font-label-md text-label-md flex items-center justify-center gap-2 opacity-65 cursor-not-allowed"
                            >
                                <span class="material-symbols-outlined text-[18px]">rate_review</span>
                                <span>Tulis Ulasan Produk</span>
                            </button>
                        @endif

                        @if (!empty($order['dispute']))
                            @php
                                $sideDisputeClass = match ($order['dispute']['badge']) {
                                    'success' => 'bg-tertiary-fixed text-tertiary',
                                    'info' => 'bg-primary-fixed text-on-primary-fixed',
                                    'danger' => 'bg-error-container text-on-error-container',
                                    default => 'bg-secondary-fixed text-on-secondary-fixed-variant',
                                };
                            @endphp
                            <a
                                href="#section-dispute"
                                dusk="post-dispute-link"
                                class="w-full py-2.5 px-4 rounded-xl {{ $sideDisputeClass }} font-label-md text-label-md font-bold flex items-center justify-center gap-2 hover:opacity-90 transition-opacity"
                            >
                                <span class="material-symbols-outlined text-[18px]">gavel</span>
                                <span>Dispute: {{ $order['dispute']['status_label'] }}</span>
                            </a>
                        @elseif ($order['can_submit_dispute'])
                            <a
                                href="#section-dispute"
                                dusk="post-dispute-link"
                                class="w-full py-2.5 px-4 rounded-xl border border-secondary text-secondary hover:bg-secondary-fixed/50 font-label-md text-label-md font-bold flex items-center justify-center gap-2 transition-colors"
                            >
                                <span class="material-symbols-outlined text-[18px]">report_problem</span>
                                <span>Ajukan Dispute</span>
                            </a>
                        @else
                            <button
                                type="button"
                                disabled
                                class="w-full py-2.5 px-4 rounded-xl bg-surface-container-high text-on-surface-variant font-label-md text-label-md flex items-center justify-center gap-2 opacity-65 cursor-not-allowed"
                            >
                                <span class="material-symbols-outlined text-[18px]">report_problem</span>
                                <span>Ajukan Dispute</span>
                            </button>
                        @endif
                    </div>

                    @if ($postSectionActive)
                        <div class="mt-3 pt-3 border-t border-outline-variant/30 flex flex-wrap items-center justify-between gap-2 font-label-sm text-label-sm">
                            @if (($order['is_completed'] || $order['reviews']->isNotEmpty()) && !empty($order['urls']['reviews']))
                                <a href="{{ $order['urls']['reviews'] }}" class="text-primary-container hover:text-primary underline underline-offset-4">
                                    Halaman Ulasan Penuh
                                </a>
                            @endif
                            @if (($order['can_submit_dispute'] || !empty($order['dispute'])) && !empty($order['urls']['dispute']))
                                <a href="{{ $order['urls']['dispute'] }}" class="text-secondary hover:text-primary underline underline-offset-4">
                                    Halaman Dispute Penuh
                                </a>
                            @endif
                        </div>
                    @else
                        <p class="font-body-sm text-body-sm text-on-surface-variant mt-3 leading-relaxed">
                            Ulasan produk aktif setelah pesanan <strong>Selesai</strong>. Pengajuan dispute dapat dilakukan bila paket sudah <strong>Tiba</strong> atau <strong>Selesai</strong>.
                        </p>
                    @endif
                </section>
            </aside>
        </div>
    </div>

    {{-- Modal Konfirmasi Pesanan Diterima --}}
    @if ($order['can_confirm_receipt'])
        <div
            id="confirm-receipt-modal"
            dusk="confirm-receipt-modal"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 backdrop-blur-sm p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="confirm-modal-title"
            onclick="if (event.target === this) closeConfirmModal()"
        >
            <div class="bg-surface-container-lowest rounded-2xl max-w-md w-full p-6 shadow-2xl border border-outline-variant/40">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-10 h-10 rounded-full bg-tertiary-fixed text-tertiary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[22px]">verified_user</span>
                    </div>
                    <h3 id="confirm-modal-title" class="font-headline-md text-headline-md text-primary">
                        Konfirmasi Pesanan Diterima?
                    </h3>
                </div>
                <p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">
                    Pastikan produk kriya pada pesanan <strong class="text-on-surface">#{{ $order['order_number'] }}</strong> telah Anda terima sesuai pesanan dan dalam kondisi baik. Tindakan ini tidak dapat dibatalkan.
                </p>
                <form method="POST" action="{{ $order['urls']['confirm_receipt'] }}" class="mt-6 flex items-center justify-end gap-3">
                    @csrf
                    @method('PATCH')
                    <button
                        type="button"
                        dusk="confirm-receipt-cancel"
                        onclick="closeConfirmModal()"
                        class="px-5 py-2.5 rounded-xl border border-outline-variant text-on-surface font-label-lg text-label-lg hover:bg-surface-container transition-colors"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        dusk="confirm-receipt-submit"
                        class="px-5 py-2.5 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-lg text-label-lg font-bold transition-colors shadow-sm"
                    >
                        Ya, Konfirmasi Selesai
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Zoom Proof of Delivery --}}
    @if (!empty($order['shipping']['proof_of_delivery_url']))
        <div
            id="pod-zoom-modal"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-black/80 backdrop-blur-sm p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Pratinjau Foto Proof of Delivery"
            onclick="if (event.target === this) closePodZoom()"
        >
            <div class="relative max-w-3xl w-full flex flex-col items-center">
                <button
                    type="button"
                    aria-label="Tutup pratinjau foto"
                    onclick="closePodZoom()"
                    class="absolute -top-12 right-0 w-10 h-10 rounded-full bg-surface-container-lowest/90 text-on-surface hover:text-primary flex items-center justify-center shadow-md"
                >
                    <span class="material-symbols-outlined text-[22px]">close</span>
                </button>
                <img
                    src="{{ $order['shipping']['proof_of_delivery_url'] }}"
                    alt="Foto Proof of Delivery Pesanan #{{ $order['order_number'] }}"
                    class="max-h-[80vh] w-auto max-w-full rounded-xl shadow-2xl object-contain bg-surface-container-lowest"
                >
            </div>
        </div>
    @endif

    <script>
        function openConfirmModal() {
            const modal = document.getElementById('confirm-receipt-modal');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeConfirmModal() {
            const modal = document.getElementById('confirm-receipt-modal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        function openPodZoom() {
            const modal = document.getElementById('pod-zoom-modal');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closePodZoom() {
            const modal = document.getElementById('pod-zoom-modal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeConfirmModal();
                closePodZoom();
            }
        });
    </script>
@endsection
