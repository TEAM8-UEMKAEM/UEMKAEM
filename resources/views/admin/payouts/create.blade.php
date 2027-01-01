@extends('layouts.admin')
@section('title', 'Buat Pengajuan Pencairan')

@section('content')
    <section class="adm-head">
        <div>
            <h1>Buat Pengajuan Pencairan Dana</h1>
            <p class="muted">Buat pengajuan pencairan dari saldo bagi hasil artisan yang berstatus tersedia.</p>
        </div>
        <a href="{{ route('admin.payouts.index') }}" class="dg-btn dg-btn-outline dg-btn-sm">Kembali</a>
    </section>

    <form class="adm-form" method="POST" action="{{ route('admin.payouts.store') }}">
        @csrf
        <label>Artisan *
            <select name="artisan_id" required>
                <option value="">-- Pilih Artisan --</option>
                @foreach ($artisans as $art)
                    @php $avail = (int) $art->revenueShares->sum('net_artisan_amount'); @endphp
                    <option value="{{ $art->id }}" @selected((string) old('artisan_id') === (string) $art->id)>
                        {{ $art->name }} — Saldo tersedia: Rp {{ number_format($avail, 0, ',', '.') }}
                    </option>
                @endforeach
            </select>
        </label>

        <div class="adm-grid-2">
            <label>Nama Bank *
                <input type="text" name="bank_name" required placeholder="Contoh: BRI / BCA / Mandiri / BPD" value="{{ old('bank_name') }}">
            </label>
            <label>Nomor Rekening *
                <input type="text" name="bank_account_number" required placeholder="Contoh: 1234567890" value="{{ old('bank_account_number') }}">
            </label>
        </div>

        <label>Nama Pemilik Rekening *
            <input type="text" name="bank_account_holder" required value="{{ old('bank_account_holder') }}">
        </label>

        <label>Catatan (opsional)
            <textarea name="notes" placeholder="Catatan tambahan untuk pencairan ini...">{{ old('notes') }}</textarea>
        </label>

        <div class="adm-actions">
            <button type="submit" class="dg-btn dg-btn-primary">Buat Pengajuan Pencairan</button>
        </div>
    </form>
@endsection
