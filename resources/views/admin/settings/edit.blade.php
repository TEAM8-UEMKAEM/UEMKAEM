@extends('layouts.admin')
@section('title', 'Pengaturan Tarif & Biaya Platform')

@section('content')
    <section class="adm-head">
        <div>
            <h1>Tarif Upah &amp; Biaya Platform</h1>
            <p class="muted">Tarif upah dipakai Panduan Harga Artisan untuk menghitung biaya tenaga kerja. Biaya platform dipakai perhitungan otomatis bagi hasil artisan (PBI #40).</p>
        </div>
    </section>

    @if ($rate === null)
        <div class="adm-alert err">Tarif upah belum ditetapkan. Panduan Harga belum dapat menghitung sampai tarif diisi.</div>
    @endif

    <form class="adm-form" method="POST" action="{{ route('admin.settings.update') }}">
        @csrf
        @method('PUT')
        <label>Tarif upah per jam (Rp) *
            <input type="number" name="labor_hourly_rate" min="1" step="1" required value="{{ old('labor_hourly_rate', $rate) }}">
            <small>Tentukan berdasarkan kebijakan Anda, misalnya mengacu pada upah minimum daerah. Setiap perubahan tercatat di Riwayat Perubahan.</small>
        </label>
        <label>Biaya platform (%)
            <input type="number" name="platform_fee_percent" min="0" max="100" step="0.01" value="{{ old('platform_fee_percent', $platformFeePercent) }}">
            <small>Persentase potongan platform untuk perhitungan bagi hasil artisan pada pesanan selesai (bawaan: 10%).</small>
        </label>
        <div class="adm-actions"><button type="submit" class="dg-btn dg-btn-primary">Simpan</button></div>
    </form>
@endsection
