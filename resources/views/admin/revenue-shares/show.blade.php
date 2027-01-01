@extends('layouts.admin')
@section('title', 'Rincian Bagi Hasil #' . $revenueShare->id)

@section('content')
    <section class="adm-head">
        <div>
            <h1>Rincian Bagi Hasil #{{ $revenueShare->id }}</h1>
            <p class="muted">Transparansi perhitungan pendapatan artisan untuk Pesanan #{{ $revenueShare->order_id }}.</p>
        </div>
        <div class="adm-actions">
            <a href="{{ route('admin.revenue-shares.index') }}" class="dg-btn dg-btn-outline dg-btn-sm">Kembali</a>
            @if ($revenueShare->status !== \App\Enums\RevenueShareStatus::PAID)
                <form method="POST" action="{{ route('admin.orders.recalculate-revenue', $revenueShare->order_id) }}">
                    @csrf
                    <button type="submit" class="dg-btn dg-btn-primary dg-btn-sm">Hitung Ulang</button>
                </form>
            @endif
        </div>
    </section>

    <dl class="adm-dl" style="margin-bottom:20px;">
        <dt>Pesanan</dt>
        <dd>#{{ $revenueShare->order_id }} ({{ $revenueShare->order?->status?->label() }})</dd>

        <dt>Pembeli</dt>
        <dd>{{ $revenueShare->order?->buyer?->name ?? '—' }}</dd>

        <dt>Artisan</dt>
        <dd>{{ $revenueShare->artisan?->name ?? '—' }} @if ($revenueShare->artisan?->workshop_name) — {{ $revenueShare->artisan->workshop_name }} @endif</dd>

        <dt>Harga Produk Bruto</dt>
        <dd>Rp {{ number_format($revenueShare->gross_amount, 0, ',', '.') }}</dd>

        <dt>Penyesuaian Refund</dt>
        <dd>- Rp {{ number_format($revenueShare->refund_adjustment, 0, ',', '.') }}</dd>

        <dt>Dasar Perhitungan Bersih</dt>
        <dd>Rp {{ number_format($revenueShare->adjusted_gross, 0, ',', '.') }}</dd>

        <dt>Biaya Platform ({{ $revenueShare->platform_fee_percent }}%)</dt>
        <dd>- Rp {{ number_format($revenueShare->platform_fee_amount, 0, ',', '.') }}</dd>

        <dt>Hak Bersih Artisan</dt>
        <dd><strong>Rp {{ number_format($revenueShare->net_artisan_amount, 0, ',', '.') }}</strong></dd>

        <dt>Status</dt>
        <dd><span class="adm-badge {{ $revenueShare->status === \App\Enums\RevenueShareStatus::REVERSED ? 'is-off' : 'is-on' }}">{{ $revenueShare->status->label() }}</span></dd>

        <dt>Dihitung Pada</dt>
        <dd>{{ $revenueShare->calculated_at?->format('d M Y H:i') ?? '—' }}</dd>

        <dt>Pencairan Terkait</dt>
        <dd>
            @if ($revenueShare->payout)
                <a href="{{ route('admin.payouts.show', $revenueShare->payout) }}">Pencairan #{{ $revenueShare->payout->id }} ({{ $revenueShare->payout->status->label() }})</a>
            @else
                Belum diajukan pencairan
            @endif
        </dd>
    </dl>

    @if ($revenueShare->order && $revenueShare->order->items->where('artisan_id', $revenueShare->artisan_id)->isNotEmpty())
        <h2 style="font-size:1.1rem; margin-bottom:10px;">Item Produk Terkait</h2>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>PRODUK</th>
                        <th>JUMLAH</th>
                        <th>HARGA SATUAN</th>
                        <th>SUBTOTAL</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($revenueShare->order->items->where('artisan_id', $revenueShare->artisan_id) as $item)
                    <tr>
                        <td>{{ $item->product_name }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
