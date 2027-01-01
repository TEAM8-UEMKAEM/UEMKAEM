@extends('layouts.admin')
@section('title', 'Sengketa Pembeli')

@section('content')
    <section class="adm-head">
        <div>
            <h1>Penyelesaian Sengketa Pembeli</h1>
            <p class="muted">Tinjau pengaduan pembeli (PBI #28) beserta bukti pendukung, lalu tetapkan keputusan refund penuh, refund sebagian, atau penolakan secara adil.</p>
        </div>
    </section>

    <div class="dg-stats" style="margin-bottom:20px;">
        <article class="dg-stat">
            <span class="dg-stat-label">Menunggu Tinjauan</span>
            <strong class="dg-stat-value">{{ $counts['pending_review'] }}</strong>
            <small class="dg-stat-note">Sengketa baru masuk</small>
        </article>
        <article class="dg-stat">
            <span class="dg-stat-label">Sedang Ditinjau</span>
            <strong class="dg-stat-value">{{ $counts['open'] }}</strong>
            <small class="dg-stat-note">Dalam evaluasi bukti</small>
        </article>
        <article class="dg-stat dg-stat-dark">
            <span class="dg-stat-label">Sudah Diselesaikan</span>
            <strong class="dg-stat-value">{{ $counts['resolved'] }}</strong>
            <small class="dg-stat-note">Total semua sengketa: {{ $counts['all'] }}</small>
        </article>
    </div>

    <form method="GET" class="adm-filter">
        <select name="status" onchange="this.form.submit()">
            <option value="all" @selected($status === 'all')>Semua status ({{ $counts['all'] }})</option>
            <option value="active" @selected($status === 'active')>Aktif / Belum Diputuskan ({{ $counts['pending_review'] + $counts['open'] }})</option>
            <option value="pending_review" @selected($status === 'pending_review')>Menunggu Tinjauan ({{ $counts['pending_review'] }})</option>
            <option value="open" @selected($status === 'open')>Sedang Ditinjau ({{ $counts['open'] }})</option>
            <option value="resolved" @selected($status === 'resolved')>Selesai ({{ $counts['resolved'] }})</option>
            <option value="full_refund" @selected($status === 'full_refund')>Full Refund</option>
            <option value="partial_refund" @selected($status === 'partial_refund')>Partial Refund</option>
            <option value="rejected" @selected($status === 'rejected')>Ditolak</option>
        </select>
        <a href="{{ route('admin.disputes.index') }}" class="dg-btn dg-btn-outline dg-btn-sm">Reset</a>
    </form>

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>TIKET</th>
                    <th>PESANAN</th>
                    <th>PEMBELI</th>
                    <th>ALASAN</th>
                    <th>BUKTI</th>
                    <th>STATUS / KEPUTUSAN</th>
                    <th>REFUND</th>
                    <th>TINDAKAN</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($disputes as $dispute)
                <tr>
                    <td><strong>{{ $dispute->ticket_code }}</strong></td>
                    <td>
                        <strong>Pesanan #{{ $dispute->order_id }}</strong>
                        <div class="muted" style="font-size:.82rem;">Rp {{ number_format($dispute->order?->total_amount ?? 0, 0, ',', '.') }}</div>
                    </td>
                    <td>{{ $dispute->user?->name ?? '—' }}</td>
                    <td>{{ $dispute->reason_label }}</td>
                    <td>{{ count($dispute->evidenceEntries()) }} berkas</td>
                    <td>
                        <span class="adm-badge {{ $dispute->isResolved() ? 'is-on' : 'is-off' }}">
                            {{ $dispute->status_label }}
                        </span>
                    </td>
                    <td>
                        @if ($dispute->refund_amount > 0)
                            <strong>Rp {{ number_format((int) round((float) $dispute->refund_amount), 0, ',', '.') }}</strong>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td class="adm-actions">
                        <a href="{{ route('admin.disputes.show', $dispute) }}" class="dg-btn dg-btn-primary dg-btn-sm">
                            {{ $dispute->isResolved() ? 'Lihat Detail' : 'Tinjau & Putuskan' }}
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada sengketa pembeli.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">{{ $disputes->links('partials.pagination') }}</div>
@endsection
