@extends('layouts.admin')
@section('title', 'Detail Pencairan #' . $payout->id)

@section('content')
    <section class="adm-head">
        <div>
            <h1>Pencairan Dana #{{ $payout->id }}</h1>
            <p class="muted">Artisan: <strong>{{ $payout->artisan?->name ?? '—' }}</strong> • Nominal: <strong>Rp {{ number_format($payout->amount, 0, ',', '.') }}</strong></p>
        </div>
        <a href="{{ route('admin.payouts.index') }}" class="dg-btn dg-btn-outline dg-btn-sm">Kembali</a>
    </section>

    <dl class="adm-dl" style="margin-bottom:24px;">
        <dt>Status</dt>
        <dd><span class="adm-badge {{ $payout->status === \App\Enums\PayoutStatus::PAID ? 'is-on' : 'is-off' }}">{{ $payout->status->label() }}</span></dd>

        <dt>Nominal Pencairan</dt>
        <dd><strong>Rp {{ number_format($payout->amount, 0, ',', '.') }}</strong></dd>

        <dt>Bank Tujuan</dt>
        <dd>{{ $payout->bank_name }} — {{ $payout->bank_account_number }} (a.n. {{ $payout->bank_account_holder }})</dd>

        <dt>Referensi Transfer</dt>
        <dd>{{ $payout->transfer_reference ?? 'Belum dicatat' }}</dd>

        <dt>Tanggal Transfer</dt>
        <dd>{{ $payout->transfer_date?->format('d M Y') ?? '—' }}</dd>

        <dt>Bukti Transfer</dt>
        <dd>
            @if ($payout->transfer_proof_path)
                <a href="{{ asset('storage/' . $payout->transfer_proof_path) }}" target="_blank" class="dg-btn dg-btn-outline dg-btn-sm">Lihat Bukti Transfer</a>
            @else
                Belum diunggah
            @endif
        </dd>

        @if ($payout->notes)
            <dt>Catatan</dt>
            <dd>{{ $payout->notes }}</dd>
        @endif

        @if ($payout->rejection_reason)
            <dt>Alasan Penolakan</dt>
            <dd>{{ $payout->rejection_reason }}</dd>
        @endif

        @if ($payout->processor)
            <dt>Diproses Oleh</dt>
            <dd>{{ $payout->processor->name }} ({{ $payout->processed_at?->format('d M Y H:i') }})</dd>
        @endif
    </dl>

    <h2 style="font-size:1.1rem; margin-bottom:10px;">Rincian Bagi Hasil Tercakup</h2>
    <div class="adm-table-wrap" style="margin-bottom:24px;">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>PESANAN</th>
                    <th>HARGA BRUTO</th>
                    <th>REFUND</th>
                    <th>FEE PLATFORM</th>
                    <th>HAK BERSIH</th>
                    <th>STATUS</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($payout->revenueShares as $share)
                <tr>
                    <td><a href="{{ route('admin.revenue-shares.show', $share) }}">#{{ $share->order_id }}</a></td>
                    <td>Rp {{ number_format($share->gross_amount, 0, ',', '.') }}</td>
                    <td>{{ $share->refund_adjustment > 0 ? '- Rp ' . number_format($share->refund_adjustment, 0, ',', '.') : '—' }}</td>
                    <td>Rp {{ number_format($share->platform_fee_amount, 0, ',', '.') }} ({{ $share->platform_fee_percent }}%)</td>
                    <td><strong>Rp {{ number_format($share->net_artisan_amount, 0, ',', '.') }}</strong></td>
                    <td><span class="adm-badge is-on">{{ $share->status->label() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6">Tidak ada rincian bagi hasil tertaut.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if ($payout->status === \App\Enums\PayoutStatus::PENDING)
        <h2 style="font-size:1.1rem; margin-bottom:10px;">Catat Transfer Bank &amp; Unggah Bukti Transfer</h2>
        <form class="adm-form" method="POST" action="{{ route('admin.payouts.transfer', $payout) }}" enctype="multipart/form-data" style="margin-bottom:24px;">
            @csrf
            <div class="adm-grid-2">
                <label>Nama Bank *
                    <input type="text" name="bank_name" required value="{{ old('bank_name', $payout->bank_name) }}">
                </label>
                <label>Nomor Rekening *
                    <input type="text" name="bank_account_number" required value="{{ old('bank_account_number', $payout->bank_account_number) }}">
                </label>
            </div>

            <label>Nama Pemilik Rekening *
                <input type="text" name="bank_account_holder" required value="{{ old('bank_account_holder', $payout->bank_account_holder) }}">
            </label>

            <div class="adm-grid-2">
                <label>Nomor Referensi Transfer *
                    <input type="text" name="transfer_reference" required placeholder="Contoh: TRF-20261223-001" value="{{ old('transfer_reference') }}">
                </label>
                <label>Tanggal Transfer *
                    <input type="date" name="transfer_date" required max="{{ now()->toDateString() }}" value="{{ old('transfer_date', now()->toDateString()) }}">
                </label>
            </div>

            <label>Unggah Bukti Transfer (JPG, PNG, WEBP, PDF maks. 4 MB) *
                <input type="file" name="transfer_proof" required accept=".jpg,.jpeg,.png,.webp,.pdf">
            </label>

            <label>Catatan Transfer (opsional)
                <textarea name="notes" placeholder="Catatan berita transfer atau detail tambahan...">{{ old('notes', $payout->notes) }}</textarea>
            </label>

            <div class="adm-actions">
                <button type="submit" class="dg-btn dg-btn-primary">Konfirmasi &amp; Dokumentasikan Transfer</button>
            </div>
        </form>

        <h2 style="font-size:1.1rem; margin-bottom:10px;">Tolak Pengajuan Pencairan</h2>
        <form class="adm-form" method="POST" action="{{ route('admin.payouts.reject', $payout) }}" data-confirm="Tolak pengajuan pencairan #{{ $payout->id }}? Saldo bagi hasil akan dikembalikan ke status tersedia.">
            @csrf
            <label>Alasan Penolakan *
                <textarea name="rejection_reason" required placeholder="Jelaskan alasan penolakan (min. 5 karakter)...">{{ old('rejection_reason') }}</textarea>
            </label>
            <div class="adm-actions">
                <button type="submit" class="dg-btn dg-btn-outline">Tolak Pengajuan</button>
            </div>
        </form>
    @endif
@endsection
