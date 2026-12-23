@extends('layouts.admin')
@section('title', 'Tinjau Sengketa ' . $dispute->ticket_code)

@section('content')
    <section class="adm-head">
        <div>
            <h1>Sengketa {{ $dispute->ticket_code }} — Pesanan #{{ $dispute->order_id }}</h1>
            <p class="muted">Diajukan oleh <strong>{{ $dispute->user?->name ?? '—' }}</strong> pada {{ $dispute->created_at?->format('d M Y H:i') }}.</p>
        </div>
        <div class="adm-actions">
            <a href="{{ route('admin.disputes.index') }}" class="dg-btn dg-btn-outline dg-btn-sm">Kembali</a>
            @if (strtolower((string) $dispute->status) === \App\Models\Dispute::STATUS_PENDING_REVIEW)
                <form method="POST" action="{{ route('admin.disputes.review', $dispute) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="dg-btn dg-btn-soft dg-btn-sm">Tandai Sedang Ditinjau</button>
                </form>
            @endif
        </div>
    </section>

    <dl class="adm-dl" style="margin-bottom:24px;">
        <dt>Kode Tiket</dt>
        <dd><strong>{{ $dispute->ticket_code }}</strong></dd>

        <dt>Status Sengketa</dt>
        <dd><span class="adm-badge {{ $dispute->isResolved() ? 'is-on' : 'is-off' }}">{{ $dispute->status_label }}</span></dd>

        <dt>Total Pesanan</dt>
        <dd><strong>Rp {{ number_format($dispute->order?->total_amount ?? 0, 0, ',', '.') }}</strong> (Status: {{ $dispute->order?->status?->label() }})</dd>

        <dt>Alasan Sengketa</dt>
        <dd><strong>{{ $dispute->reason_label }}</strong></dd>

        <dt>Deskripsi Pembeli</dt>
        <dd style="white-space:pre-line;">{{ $dispute->description }}</dd>

        @if ($dispute->isResolved())
            <dt>Keputusan Admin</dt>
            <dd><strong>{{ $dispute->status_label }}</strong></dd>

            <dt>Nominal Refund</dt>
            <dd>Rp {{ number_format((int) round((float) ($dispute->refund_amount ?? 0)), 0, ',', '.') }}</dd>

            <dt>Catatan Keputusan</dt>
            <dd style="white-space:pre-line;">{{ $dispute->resolution_note }}</dd>

            <dt>Diputuskan Oleh</dt>
            <dd>{{ $dispute->resolver?->name ?? '—' }} ({{ $dispute->resolved_at?->format('d M Y H:i') }})</dd>
        @endif
    </dl>

    <h2 style="font-size:1.1rem; margin-bottom:10px;">Bukti Pendukung ({{ count($evidences) }})</h2>
    <div class="adm-table-wrap" style="margin-bottom:24px;">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>BERKAS</th>
                    <th>TIPE</th>
                    <th>TINDAKAN</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($evidences as $idx => $ev)
                <tr>
                    <td>{{ $ev['original_name'] }}</td>
                    <td>{{ $ev['mime_type'] ?? 'File' }}</td>
                    <td class="adm-actions">
                        <a href="{{ route('admin.disputes.evidence', ['dispute' => $dispute, 'index' => $idx]) }}" target="_blank" class="dg-btn dg-btn-outline dg-btn-sm">Pratinjau</a>
                        <a href="{{ route('admin.disputes.evidence', ['dispute' => $dispute, 'index' => $idx, 'download' => 1]) }}" class="dg-btn dg-btn-soft dg-btn-sm">Unduh</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3">Tidak ada lampiran bukti pendukung.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if ($dispute->order && $dispute->order->revenueShares->isNotEmpty())
        <h2 style="font-size:1.1rem; margin-bottom:10px;">Dampak Bagi Hasil Artisan</h2>
        <div class="adm-table-wrap" style="margin-bottom:24px;">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>ARTISAN</th>
                        <th>HARGA BRUTO</th>
                        <th>PENYESUAIAN REFUND</th>
                        <th>FEE PLATFORM</th>
                        <th>HAK BERSIH ARTISAN</th>
                        <th>STATUS</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($dispute->order->revenueShares as $share)
                    <tr>
                        <td>{{ $share->artisan?->name ?? '—' }}</td>
                        <td>Rp {{ number_format($share->gross_amount, 0, ',', '.') }}</td>
                        <td>{{ $share->refund_adjustment > 0 ? '- Rp ' . number_format($share->refund_adjustment, 0, ',', '.') : '—' }}</td>
                        <td>Rp {{ number_format($share->platform_fee_amount, 0, ',', '.') }} ({{ $share->platform_fee_percent }}%)</td>
                        <td><strong>Rp {{ number_format($share->net_artisan_amount, 0, ',', '.') }}</strong></td>
                        <td><span class="adm-badge is-on">{{ $share->status->label() }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if (! $dispute->isResolved())
        @php $orderTotalInt = (int) round((float) ($dispute->order?->total_amount ?? 0)); @endphp
        <h2 style="font-size:1.1rem; margin-bottom:10px;">Tetapkan Keputusan Sengketa</h2>
        <form class="adm-form" method="POST" action="{{ route('admin.disputes.resolve', $dispute) }}" data-confirm="Konfirmasi keputusan sengketa {{ $dispute->ticket_code }}? Bagi hasil artisan akan disesuaikan otomatis.">
            @csrf
            <label>Keputusan Penyelesaian *
                <select name="resolution" id="resolution-select" required>
                    <option value="">-- Pilih Keputusan --</option>
                    <option value="full_refund" @selected(old('resolution') === 'full_refund')>Refund Penuh (Rp {{ number_format($orderTotalInt, 0, ',', '.') }})</option>
                    <option value="partial_refund" @selected(old('resolution') === 'partial_refund')>Refund Sebagian (sesuaikan nominal di bawah)</option>
                    <option value="rejected" @selected(old('resolution') === 'rejected')>Tolak Sengketa (Rp 0 — transaksi tetap sah)</option>
                </select>
            </label>

            <label id="partial-refund-field">Nominal Refund Sebagian (Rp)
                <input type="number" name="refund_amount" min="1" max="{{ max(1, $orderTotalInt - 1) }}" step="1" value="{{ old('refund_amount') }}" placeholder="Wajib diisi jika memilih Refund Sebagian">
                <small>Harus lebih besar dari Rp 0 dan lebih kecil dari total pesanan (Rp {{ number_format($orderTotalInt, 0, ',', '.') }}).</small>
            </label>

            <label>Catatan &amp; Dasar Keputusan *
                <textarea name="resolution_note" required placeholder="Jelaskan evaluasi bukti dan alasan keputusan ini...">{{ old('resolution_note') }}</textarea>
            </label>

            <div class="adm-actions">
                <button type="submit" class="dg-btn dg-btn-primary">Simpan Keputusan Sengketa</button>
            </div>
        </form>
    @endif
@endsection
