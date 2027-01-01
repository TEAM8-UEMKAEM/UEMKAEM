@extends('layouts.admin')
@section('title', 'Bagi Hasil Artisan')

@section('content')
    <section class="adm-head">
        <div>
            <h1>Bagi Hasil Artisan</h1>
            <p class="muted">Perhitungan otomatis hak bersih artisan pada pesanan selesai: harga produk dikurangi penyesuaian refund, lalu dikurangi biaya platform (tarif aktif saat ini: {{ $defaultFeePercent }}%).</p>
        </div>
        <div class="adm-actions">
            <a href="{{ route('admin.settings.edit') }}" class="dg-btn dg-btn-outline dg-btn-sm">Atur Biaya Platform</a>
            <a href="{{ route('admin.payouts.create') }}" class="dg-btn dg-btn-primary dg-btn-sm">Buat Pengajuan Pencairan</a>
        </div>
    </section>

    <div class="dg-stats" style="margin-bottom:20px;">
        <article class="dg-stat">
            <span class="dg-stat-label">Total Harga Produk Bruto</span>
            <strong class="dg-stat-value">Rp {{ number_format($summary['total_gross'], 0, ',', '.') }}</strong>
            <small class="dg-stat-note">Akumulasi pesanan selesai</small>
        </article>
        <article class="dg-stat">
            <span class="dg-stat-label">Penyesuaian Refund</span>
            <strong class="dg-stat-value">Rp {{ number_format($summary['total_refund_adjustment'], 0, ',', '.') }}</strong>
            <small class="dg-stat-note">Refund sebagian &amp; penuh</small>
        </article>
        <article class="dg-stat">
            <span class="dg-stat-label">Total Biaya Platform</span>
            <strong class="dg-stat-value">Rp {{ number_format($summary['total_platform_fee'], 0, ',', '.') }}</strong>
            <small class="dg-stat-note">Dipotong dari dasar bersih</small>
        </article>
        <article class="dg-stat dg-stat-dark">
            <span class="dg-stat-label">Total Hak Bersih Artisan</span>
            <strong class="dg-stat-value">Rp {{ number_format($summary['total_net_artisan'], 0, ',', '.') }}</strong>
            <small class="dg-stat-note">Tersedia dicairkan: Rp {{ number_format($summary['available_balance'], 0, ',', '.') }}</small>
        </article>
    </div>

    @if ($completableOrders->isNotEmpty())
        <section style="margin-bottom:24px;">
            <h2 style="font-size:1.1rem; margin-bottom:10px;">Pesanan Dibayar Menunggu Penyelesaian</h2>
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>PESANAN</th>
                            <th>PEMBELI</th>
                            <th>TOTAL</th>
                            <th>STATUS</th>
                            <th>TINDAKAN</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($completableOrders as $ord)
                        <tr>
                            <td><strong>#{{ $ord->id }}</strong></td>
                            <td>{{ $ord->buyer?->name ?? '—' }}</td>
                            <td>Rp {{ number_format($ord->total_amount, 0, ',', '.') }}</td>
                            <td><span class="adm-badge is-on">{{ $ord->status->label() }}</span></td>
                            <td>
                                <form method="POST" action="{{ route('admin.orders.complete', $ord) }}" data-confirm="Tandai Pesanan #{{ $ord->id }} selesai dan hitung bagi hasil artisan?">
                                    @csrf
                                    <button type="submit" class="dg-btn dg-btn-primary dg-btn-sm">Selesaikan &amp; Hitung Bagi Hasil</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <form method="GET" class="adm-filter">
        <select name="artisan_id" onchange="this.form.submit()">
            <option value="">Semua artisan</option>
            @foreach ($artisans as $art)
                <option value="{{ $art->id }}" @selected((string) request('artisan_id') === (string) $art->id)>{{ $art->name }}</option>
            @endforeach
        </select>
        <select name="status" onchange="this.form.submit()">
            <option value="">Semua status</option>
            @foreach (\App\Enums\RevenueShareStatus::cases() as $st)
                <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
            @endforeach
        </select>
        <a href="{{ route('admin.revenue-shares.index') }}" class="dg-btn dg-btn-outline dg-btn-sm">Reset</a>
    </form>

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>PESANAN</th>
                    <th>ARTISAN</th>
                    <th>HARGA BRUTO</th>
                    <th>REFUND</th>
                    <th>FEE PLATFORM</th>
                    <th>HAK BERSIH ARTISAN</th>
                    <th>STATUS</th>
                    <th>TINDAKAN</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($shares as $share)
                <tr>
                    <td>
                        <strong>#{{ $share->order_id }}</strong>
                        <div class="muted" style="font-size:.8rem;">{{ $share->order?->status?->label() }}</div>
                    </td>
                    <td>
                        <strong>{{ $share->artisan?->name ?? '—' }}</strong>
                        @if ($share->artisan?->workshop_name)
                            <div class="muted" style="font-size:.8rem;">{{ $share->artisan->workshop_name }}</div>
                        @endif
                    </td>
                    <td>Rp {{ number_format($share->gross_amount, 0, ',', '.') }}</td>
                    <td>{{ $share->refund_adjustment > 0 ? '- Rp ' . number_format($share->refund_adjustment, 0, ',', '.') : '—' }}</td>
                    <td>Rp {{ number_format($share->platform_fee_amount, 0, ',', '.') }} ({{ $share->platform_fee_percent }}%)</td>
                    <td><strong>Rp {{ number_format($share->net_artisan_amount, 0, ',', '.') }}</strong></td>
                    <td>
                        <span class="adm-badge {{ $share->status === \App\Enums\RevenueShareStatus::REVERSED ? 'is-off' : 'is-on' }}">
                            {{ $share->status->label() }}
                        </span>
                    </td>
                    <td class="adm-actions">
                        <a href="{{ route('admin.revenue-shares.show', $share) }}" class="dg-btn dg-btn-outline dg-btn-sm">Rincian</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada perhitungan bagi hasil artisan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">{{ $shares->links('partials.pagination') }}</div>
@endsection
