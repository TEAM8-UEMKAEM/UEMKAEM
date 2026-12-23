@extends('layouts.admin')
@section('title', 'Pencairan Dana Artisan')

@section('content')
    <section class="adm-head">
        <div>
            <h1>Pencairan Dana Artisan</h1>
            <p class="muted">Catat detail transfer bank dan unggah bukti transfer untuk setiap pengajuan pencairan dana artisan.</p>
        </div>
        <div class="adm-actions">
            <a href="{{ route('admin.payouts.create') }}" class="dg-btn dg-btn-primary dg-btn-sm">+ Buat Pengajuan Pencairan</a>
        </div>
    </section>

    <div class="dg-stats" style="margin-bottom:20px;">
        <article class="dg-stat">
            <span class="dg-stat-label">Menunggu Transfer</span>
            <strong class="dg-stat-value">{{ $counts['pending'] }} Pengajuan</strong>
            <small class="dg-stat-note">Total: Rp {{ number_format($totalPendingAmount, 0, ',', '.') }}</small>
        </article>
        <article class="dg-stat dg-stat-dark">
            <span class="dg-stat-label">Total Sudah Ditransfer</span>
            <strong class="dg-stat-value">Rp {{ number_format($totalDisbursed, 0, ',', '.') }}</strong>
            <small class="dg-stat-note">{{ $counts['paid'] }} pencairan terdokumentasi</small>
        </article>
        <article class="dg-stat">
            <span class="dg-stat-label">Ditolak</span>
            <strong class="dg-stat-value">{{ $counts['rejected'] }} Pengajuan</strong>
            <small class="dg-stat-note">Saldo dikembalikan ke artisan</small>
        </article>
    </div>

    <form method="GET" class="adm-filter">
        <select name="status" onchange="this.form.submit()">
            <option value="all" @selected($status === 'all')>Semua status ({{ $counts['all'] }})</option>
            <option value="pending" @selected($status === 'pending')>Menunggu Transfer ({{ $counts['pending'] }})</option>
            <option value="paid" @selected($status === 'paid')>Sudah Ditransfer ({{ $counts['paid'] }})</option>
            <option value="rejected" @selected($status === 'rejected')>Ditolak ({{ $counts['rejected'] }})</option>
        </select>
        <a href="{{ route('admin.payouts.index') }}" class="dg-btn dg-btn-outline dg-btn-sm">Reset</a>
    </form>

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>ARTISAN</th>
                    <th>REKENING TUJUAN</th>
                    <th>NOMINAL</th>
                    <th>STATUS</th>
                    <th>REF. TRANSFER</th>
                    <th>TINDAKAN</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($payouts as $payout)
                <tr>
                    <td><strong>#{{ $payout->id }}</strong></td>
                    <td>{{ $payout->artisan?->name ?? '—' }}</td>
                    <td>
                        <strong>{{ $payout->bank_name }}</strong> — {{ $payout->bank_account_number }}
                        <div class="muted" style="font-size:.82rem;">a.n. {{ $payout->bank_account_holder }}</div>
                    </td>
                    <td><strong>Rp {{ number_format($payout->amount, 0, ',', '.') }}</strong></td>
                    <td>
                        <span class="adm-badge {{ $payout->status === \App\Enums\PayoutStatus::PAID ? 'is-on' : 'is-off' }}">
                            {{ $payout->status->label() }}
                        </span>
                    </td>
                    <td>
                        @if ($payout->transfer_reference)
                            <div>{{ $payout->transfer_reference }}</div>
                            <small class="muted">{{ $payout->transfer_date?->format('d M Y') }}</small>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td class="adm-actions">
                        <a href="{{ route('admin.payouts.show', $payout) }}" class="dg-btn dg-btn-primary dg-btn-sm">
                            {{ $payout->status === \App\Enums\PayoutStatus::PENDING ? 'Catat Transfer' : 'Lihat Detail' }}
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada pengajuan pencairan dana.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">{{ $payouts->links('partials.pagination') }}</div>
@endsection
