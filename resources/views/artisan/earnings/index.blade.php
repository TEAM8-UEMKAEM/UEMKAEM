@extends('layouts.artisan')
@section('title', 'Pendapatan & Pencairan Dana')

@section('content')
    <section class="adm-head">
        <div>
            <h1>Pendapatan &amp; Pencairan Dana</h1>
            <p class="muted">Rincian transparan bagi hasil dari pesanan selesai (harga produk dikurangi penyesuaian refund dan biaya platform) serta riwayat transfer pencairan Anda.</p>
        </div>
    </section>

    <div class="dg-stats" style="margin-bottom:20px;">
        <article class="dg-stat dg-stat-dark">
            <span class="dg-stat-label">Saldo Tersedia untuk Dicairkan</span>
            <strong class="dg-stat-value">Rp {{ number_format($summary['available'], 0, ',', '.') }}</strong>
            <small class="dg-stat-note">Siap diajukan transfer bank</small>
        </article>
        <article class="dg-stat">
            <span class="dg-stat-label">Dalam Pengajuan Pencairan</span>
            <strong class="dg-stat-value">Rp {{ number_format($summary['reserved'], 0, ',', '.') }}</strong>
            <small class="dg-stat-note">Menunggu transfer admin</small>
        </article>
        <article class="dg-stat">
            <span class="dg-stat-label">Total Sudah Diterima</span>
            <strong class="dg-stat-value">Rp {{ number_format($summary['paid'], 0, ',', '.') }}</strong>
            <small class="dg-stat-note">Terdokumentasi dengan bukti transfer</small>
        </article>
    </div>

    @if ($summary['available'] > 0)
        <section style="margin-bottom:24px;">
            <h2 style="font-size:1.1rem; margin-bottom:10px;">Ajukan Pencairan Saldo (Rp {{ number_format($summary['available'], 0, ',', '.') }})</h2>
            <form class="adm-form" method="POST" action="{{ route('artisan.payouts.store') }}">
                @csrf
                <div class="adm-grid-2">
                    <label>Nama Bank *
                        <input type="text" name="bank_name" required placeholder="Contoh: BRI / BCA / BPD" value="{{ old('bank_name') }}">
                    </label>
                    <label>Nomor Rekening *
                        <input type="text" name="bank_account_number" required value="{{ old('bank_account_number') }}">
                    </label>
                </div>
                <label>Nama Pemilik Rekening *
                    <input type="text" name="bank_account_holder" required value="{{ old('bank_account_holder', $artisan->name) }}">
                </label>
                <label>Catatan (opsional)
                    <textarea name="notes" placeholder="Catatan tambahan untuk admin...">{{ old('notes') }}</textarea>
                </label>
                <div class="adm-actions">
                    <button type="submit" class="dg-btn dg-btn-primary">Ajukan Pencairan Dana</button>
                </div>
            </form>
        </section>
    @endif

    <h2 style="font-size:1.1rem; margin-bottom:10px;">Rincian Bagi Hasil Pesanan</h2>
    <div class="adm-table-wrap" style="margin-bottom:24px;">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>PESANAN</th>
                    <th>HARGA BRUTO</th>
                    <th>REFUND</th>
                    <th>FEE PLATFORM</th>
                    <th>HAK BERSIH ANDA</th>
                    <th>STATUS</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($revenueShares as $share)
                <tr>
                    <td><strong>#{{ $share->order_id }}</strong></td>
                    <td>Rp {{ number_format($share->gross_amount, 0, ',', '.') }}</td>
                    <td>{{ $share->refund_adjustment > 0 ? '- Rp ' . number_format($share->refund_adjustment, 0, ',', '.') : '—' }}</td>
                    <td>Rp {{ number_format($share->platform_fee_amount, 0, ',', '.') }} ({{ $share->platform_fee_percent }}%)</td>
                    <td><strong>Rp {{ number_format($share->net_artisan_amount, 0, ',', '.') }}</strong></td>
                    <td><span class="adm-badge {{ $share->status === \App\Enums\RevenueShareStatus::REVERSED ? 'is-off' : 'is-on' }}">{{ $share->status->label() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada perhitungan bagi hasil.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <h2 style="font-size:1.1rem; margin-bottom:10px;">Riwayat Pencairan Dana</h2>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>REKENING</th>
                    <th>NOMINAL</th>
                    <th>STATUS</th>
                    <th>REF. &amp; BUKTI TRANSFER</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($payouts as $payout)
                <tr>
                    <td><strong>#{{ $payout->id }}</strong></td>
                    <td>{{ $payout->bank_name }} — {{ $payout->bank_account_number }} (a.n. {{ $payout->bank_account_holder }})</td>
                    <td><strong>Rp {{ number_format($payout->amount, 0, ',', '.') }}</strong></td>
                    <td><span class="adm-badge {{ $payout->status === \App\Enums\PayoutStatus::PAID ? 'is-on' : 'is-off' }}">{{ $payout->status->label() }}</span></td>
                    <td>
                        @if ($payout->transfer_proof_path)
                            <div>Ref: {{ $payout->transfer_reference }} ({{ $payout->transfer_date?->format('d M Y') }})</div>
                            <a href="{{ asset('storage/' . $payout->transfer_proof_path) }}" target="_blank" class="dg-btn dg-btn-outline dg-btn-sm">Lihat Bukti</a>
                        @elseif ($payout->rejection_reason)
                            <span class="muted">Ditolak: {{ $payout->rejection_reason }}</span>
                        @else
                            <span class="muted">Menunggu transfer admin</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada pengajuan pencairan dana.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
