@extends('layouts.buyer')

@section('title', 'Masuk ke Akun UEMKAEM - Kriya Nusantara')
@section('hide_navbar', '1')
@section('hide_footer', '1')

@section('content')
    @php
        $showDemoAccounts = app()->environment('local');
        $hasAdminColumn = false;

        if ($showDemoAccounts) {
            try {
                $hasAdminColumn = \Illuminate\Support\Facades\Schema::hasColumn('users', 'is_admin');
            } catch (\Throwable $e) {
                $hasAdminColumn = false;
            }
        }
    @endphp

    <div class="min-h-screen w-full flex flex-col justify-center items-center px-4 sm:px-6 py-8 md:py-10 bg-surface">
        {{-- Baris Aksi Atas Mandiri (Tanpa Navbar Penuh) --}}
        <div class="w-full max-w-5xl flex items-center justify-between gap-4 mb-5">
            <a
                href="{{ route('home') }}"
                dusk="login-back-btn"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-surface-container-lowest border border-outline-variant/60 text-primary font-label-md text-label-md font-semibold hover:bg-surface-container hover:border-primary/40 shadow-sm transition-colors shrink-0"
            >
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                <span>Kembali</span>
            </a>

            {{-- Logo Utuh UEMKAEM KRIYA NUSANTARA (SVG + Wordmark agar tidak terpotong) --}}
            <a
                href="{{ route('home') }}"
                class="inline-flex items-center gap-2.5 shrink-0 hover:opacity-90 transition-opacity"
                aria-label="UEMKAEM Kriya Nusantara"
                title="Ke Beranda UEMKAEM"
            >
                <svg width="36" height="36" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" class="shrink-0" aria-hidden="true">
                    <rect width="40" height="40" rx="10" fill="#134E48"/>
                    <path d="M12.5 12.5L27.5 27.5M27.5 12.5L12.5 27.5" stroke="#F59E0B" stroke-width="3.4" stroke-linecap="round"/>
                    <circle cx="20" cy="20" r="3.6" fill="#C2410C"/>
                </svg>
                <span class="flex flex-col leading-none whitespace-nowrap">
                    <span class="text-[18px] font-extrabold tracking-tight text-primary">UEMKAEM</span>
                    <span class="text-[9.5px] font-bold tracking-[0.14em] text-secondary uppercase mt-0.5">KRIYA NUSANTARA</span>
                </span>
            </a>
        </div>

        <section
            dusk="login-page"
            class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 rounded-2xl overflow-hidden bg-surface-container-lowest shadow-[0_12px_36px_-8px_rgba(19,78,72,0.10)] border border-outline-variant/30"
        >
            {{-- Panel Kiri: Editorial Heritage Brand Panel (Deep Forest Green + Motif Wajik) --}}
            <div class="lg:col-span-5 relative bg-primary text-on-primary p-8 md:p-10 flex flex-col justify-between overflow-hidden">
                {{-- Latar Belakang Pola Tenun Wajik --}}
                <svg class="absolute inset-0 w-full h-full opacity-10 pointer-events-none" aria-hidden="true">
                    <defs>
                        <pattern id="login-weave" width="44" height="44" patternUnits="userSpaceOnUse">
                            <path d="M22 4 L40 22 L22 40 L4 22 Z" fill="none" stroke="#ffffff" stroke-width="1.2"/>
                            <circle cx="22" cy="22" r="2.2" fill="#fb7b54"/>
                        </pattern>
                    </defs>
                    <rect width="100%" height="100%" fill="url(#login-weave)"/>
                </svg>

                <div class="relative z-10">
                    <h2 class="font-headline-lg text-headline-lg text-on-primary tracking-tight leading-tight">
                        Terhubung Langsung dengan Perajin Nusantara
                    </h2>

                    <p class="font-body-md text-body-md text-on-primary/80 mt-3 leading-relaxed">
                        Masuk untuk menjelajahi karya kriya pilihan, mengelola etalase sanggar, memantau pesanan, hingga menjaga transparansi perdagangan berkeadilan.
                    </p>

                    <div class="mt-6 rounded-xl overflow-hidden border border-white/15 aspect-[16/9] bg-primary-container">
                        <img
                            src="{{ asset('assets/image1.jpg') }}"
                            alt="Perajin Tenun Kriya Nusantara UEMKAEM"
                            class="w-full h-full object-cover"
                        >
                    </div>
                </div>

                <ul class="relative z-10 mt-6 space-y-3 pt-6 border-t border-white/15">
                    <li class="flex items-center gap-3 font-body-sm text-body-sm text-on-primary/90">
                        <span class="w-7 h-7 rounded-full bg-white/10 flex items-center justify-center shrink-0 text-tertiary-fixed">
                            <span class="material-symbols-outlined text-[16px]">verified</span>
                        </span>
                        <span>100% Karya Asli Tangan Perajin Daerah</span>
                    </li>
                    <li class="flex items-center gap-3 font-body-sm text-body-sm text-on-primary/90">
                        <span class="w-7 h-7 rounded-full bg-white/10 flex items-center justify-center shrink-0 text-tertiary-fixed">
                            <span class="material-symbols-outlined text-[16px]">balance</span>
                        </span>
                        <span>Fair-Price Approved hingga 93% Hak Perajin</span>
                    </li>
                    <li class="flex items-center gap-3 font-body-sm text-body-sm text-on-primary/90">
                        <span class="w-7 h-7 rounded-full bg-white/10 flex items-center justify-center shrink-0 text-tertiary-fixed">
                            <span class="material-symbols-outlined text-[16px]">local_shipping</span>
                        </span>
                        <span>Pelacakan Pesanan &amp; Bukti Terima Transparan</span>
                    </li>
                </ul>
            </div>

            {{-- Panel Kanan: Form Masuk --}}
            <div class="lg:col-span-7 p-8 md:p-10 lg:p-12 flex flex-col justify-center">
                <div class="mb-7">
                    <h1 class="font-headline-lg text-headline-lg text-primary tracking-tight">
                        Masuk ke Akun UEMKAEM
                    </h1>
                    <p class="font-body-md text-body-md text-on-surface-variant mt-2">
                        Masukkan email dan kata sandi Anda untuk mengakses layanan Pembeli, Portal Artisan, maupun Panel Admin.
                    </p>
                </div>

                @if (session('status'))
                    <div dusk="login-status" class="mb-5 flex items-start gap-2.5 p-4 rounded-xl bg-tertiary-fixed text-tertiary font-body-sm text-body-sm">
                        <span class="material-symbols-outlined text-[18px] shrink-0 mt-0.5">check_circle</span>
                        <p>{{ session('status') }}</p>
                    </div>
                @endif

                @if ($errors->any())
                    <div dusk="login-error" class="mb-5 flex items-start gap-2.5 p-4 rounded-xl bg-error-container text-on-error-container font-body-sm text-body-sm">
                        <span class="material-symbols-outlined text-[18px] shrink-0 mt-0.5">error</span>
                        <div class="space-y-1">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="space-y-5" dusk="login-form">
                    @csrf

                    {{-- Email --}}
                    <div>
                        <label for="login-email" class="block font-label-lg text-label-lg text-on-surface mb-2">
                            Alamat Email
                        </label>
                        <div class="relative flex items-center bg-surface-container rounded-xl border {{ $errors->has('email') ? 'border-error' : 'border-transparent' }} focus-within:border-primary focus-within:bg-surface-container-lowest transition-colors">
                            <span class="material-symbols-outlined text-outline text-[20px] pl-3.5 pr-2">mail</span>
                            <input
                                id="login-email"
                                name="email"
                                type="email"
                                dusk="login-email"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                autocomplete="email"
                                placeholder="nama@uemkaem.test"
                                class="w-full bg-transparent py-3 pr-4 font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none"
                            >
                        </div>
                    </div>

                    {{-- Kata Sandi --}}
                    <div>
                        <label for="login-password" class="block font-label-lg text-label-lg text-on-surface mb-2">
                            Kata Sandi
                        </label>
                        <div class="relative flex items-center bg-surface-container rounded-xl border {{ $errors->has('password') ? 'border-error' : 'border-transparent' }} focus-within:border-primary focus-within:bg-surface-container-lowest transition-colors">
                            <span class="material-symbols-outlined text-outline text-[20px] pl-3.5 pr-2">lock</span>
                            <input
                                id="login-password"
                                name="password"
                                type="password"
                                dusk="login-password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                class="w-full bg-transparent py-3 pr-11 font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none"
                            >
                            <button
                                type="button"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                                onclick="toggleLoginPassword()"
                                class="absolute right-3 text-outline hover:text-primary transition-colors flex items-center justify-center"
                            >
                                <span id="login-password-icon" class="material-symbols-outlined text-[20px]">visibility</span>
                            </button>
                        </div>
                    </div>

                    {{-- Ingat Saya --}}
                    <div class="flex items-center justify-between">
                        <label class="inline-flex items-center gap-2 cursor-pointer font-body-md text-body-md text-on-surface-variant">
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                                @checked(old('remember'))
                                class="w-4 h-4 rounded border-outline-variant accent-[#134e48]"
                            >
                            <span>Ingat saya</span>
                        </label>
                    </div>

                    {{-- Tombol Masuk --}}
                    <button
                        type="submit"
                        dusk="login-submit"
                        class="w-full py-3.5 px-5 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-lg text-label-lg font-bold shadow-sm flex items-center justify-center gap-2 transition-colors"
                    >
                        <span class="material-symbols-outlined text-[20px]">login</span>
                        <span>Masuk ke Akun</span>
                    </button>
                </form>

                {{-- Kotak Akun Demo (Hanya tampil di environment local) --}}
                @if ($showDemoAccounts)
                    <div dusk="demo-accounts-box" class="mt-6 p-4 rounded-xl bg-surface-container-low border border-outline-variant/40 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-label-md text-label-md text-primary font-bold flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-secondary">badge</span>
                                <span>Akun Demo Lokal</span>
                            </p>
                            <span class="font-label-sm text-label-sm text-on-surface-variant">Sandi: <code class="text-on-surface font-semibold">password123</code></span>
                        </div>

                        <div class="space-y-2">
                            {{-- Demo Pembeli --}}
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant/30">
                                <div class="min-w-0">
                                    <p class="font-label-md text-label-md text-on-surface font-semibold">Pembeli (Buyer)</p>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant truncate">
                                        <code class="text-on-surface font-semibold">buyer.dummy@uemkaem.test</code>
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onclick="fillDemoAccount('buyer.dummy@uemkaem.test', 'password123')"
                                    class="shrink-0 px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-primary/40 text-primary font-label-md text-label-md font-bold hover:bg-surface-container transition-colors"
                                >
                                    Isi Otomatis
                                </button>
                            </div>

                            {{-- Demo Artisan --}}
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant/30">
                                <div class="min-w-0">
                                    <p class="font-label-md text-label-md text-on-surface font-semibold">Artisan Terverifikasi</p>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant truncate">
                                        <code class="text-on-surface font-semibold">ni.luh.sari.dummy@uemkaem.test</code>
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onclick="fillDemoAccount('ni.luh.sari.dummy@uemkaem.test', 'password123')"
                                    class="shrink-0 px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-primary/40 text-primary font-label-md text-label-md font-bold hover:bg-surface-container transition-colors"
                                >
                                    Isi Otomatis
                                </button>
                            </div>

                            {{-- Demo Admin (hanya jika kolom is_admin tersedia di DB) --}}
                            @if ($hasAdminColumn)
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant/30">
                                    <div class="min-w-0">
                                        <p class="font-label-md text-label-md text-on-surface font-semibold">Admin</p>
                                        <p class="font-body-sm text-body-sm text-on-surface-variant truncate">
                                            <code class="text-on-surface font-semibold">admin.dummy@uemkaem.test</code>
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onclick="fillDemoAccount('admin.dummy@uemkaem.test', 'password123')"
                                        class="shrink-0 px-3 py-1.5 rounded-lg bg-surface-container-lowest border border-primary/40 text-primary font-label-md text-label-md font-bold hover:bg-surface-container transition-colors"
                                    >
                                        Isi Otomatis
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <script>
        function toggleLoginPassword() {
            const input = document.getElementById('login-password');
            const icon = document.getElementById('login-password-icon');
            if (!input || !icon) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            icon.textContent = isHidden ? 'visibility_off' : 'visibility';
        }

        function fillDemoAccount(emailValue, passwordValue) {
            const email = document.getElementById('login-email');
            const pass = document.getElementById('login-password');
            if (email) {
                email.value = emailValue;
                email.focus();
            }
            if (pass) {
                pass.value = passwordValue;
            }
        }
    </script>
@endsection
