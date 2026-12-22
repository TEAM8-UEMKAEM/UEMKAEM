@extends('layouts.buyer')

@section('title', 'Masuk ke Akun UEMKAEM - Kriya Nusantara')
@section('hide_navbar', '1')
@section('hide_footer', '1')

@section('content')
    @php
        $safeBackUrl = $backUrl ?? route('home');
    @endphp
    <div class="min-h-screen w-full flex flex-col justify-center items-center px-4 sm:px-6 py-8 md:py-10 bg-surface">
        {{-- Baris Aksi Kembali (Tanpa Navbar) --}}
        <div class="w-full max-w-5xl flex items-center justify-between gap-4 mb-5">
            <a
                href="{{ $safeBackUrl }}"
                dusk="login-back-btn"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-surface-container-lowest border border-outline-variant/60 text-primary font-label-md text-label-md font-semibold hover:bg-surface-container hover:border-primary/40 shadow-sm transition-colors"
            >
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                <span>Kembali</span>
            </a>

            <a href="{{ route('home') }}" class="inline-flex items-center shrink-0 hover:opacity-90 transition-opacity" title="Ke Beranda UEMKAEM">
                <img src="{{ asset('assets/Logo.png') }}" alt="UEMKAEM Kriya Nusantara" class="h-9 w-auto object-contain block">
            </a>
        </div>

        <section
            dusk="login-page"
            class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 rounded-2xl overflow-hidden bg-surface-container-lowest shadow-[0_12px_36px_-8px_rgba(19,78,72,0.10)] border border-outline-variant/30"
        >
            {{-- Left Panel: Editorial Heritage Brand Panel (Deep Forest Green) --}}
            <div class="lg:col-span-5 relative bg-primary text-on-primary p-8 md:p-10 flex flex-col justify-between overflow-hidden">
                {{-- Subtle Woven SVG Backdrop --}}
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
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-sm text-tertiary-fixed font-label-sm text-label-sm tracking-wider uppercase mb-5">
                        <span class="w-2 h-2 rounded-full bg-secondary-container"></span>
                        FAIR-TRADE NUSANTARA • SDG 8.3
                    </span>

                    <h2 class="font-headline-lg text-headline-lg text-on-primary tracking-tight leading-tight">
                        Terhubung Langsung dengan Perajin Nusantara
                    </h2>

                    <p class="font-body-md text-body-md text-on-primary/80 mt-3 leading-relaxed">
                        Masuk untuk menyimpan karya favorit ke wishlist, memantau proses produksi sanggar, dan mengonfirmasi penerimaan pesanan secara transparan.
                    </p>

                    <div class="mt-6 rounded-xl overflow-hidden border border-white/15 aspect-[16/9] bg-primary-container">
                        <img
                            src="{{ asset('assets/image1.jpg') }}"
                            alt="Karya Kriya Nusantara UEMKAEM"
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

            {{-- Right Panel: Login Form Surface --}}
            <div class="lg:col-span-7 p-8 md:p-10 lg:p-12 flex flex-col justify-center">
                <div class="mb-7">
                    <h1 class="font-headline-lg text-headline-lg text-primary tracking-tight">
                        Masuk ke Akun UEMKAEM
                    </h1>
                    <p class="font-body-md text-body-md text-on-surface-variant mt-2">
                        Masukkan email dan kata sandi Anda untuk mengelola wishlist dan melacak pesanan kriya.
                    </p>
                </div>

                @if ($errors->any())
                    <div dusk="login-error" class="mb-5 flex items-start gap-2.5 p-4 rounded-xl bg-error-container text-on-error-container font-body-sm text-body-sm">
                        <span class="material-symbols-outlined text-[18px] shrink-0 mt-0.5">error</span>
                        <div>
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}" class="space-y-5" dusk="login-form">
                    @csrf

                    {{-- Email --}}
                    <div>
                        <label for="login-email" class="block font-label-lg text-label-lg text-on-surface mb-2">
                            Alamat Email
                        </label>
                        <div class="relative flex items-center bg-surface-container rounded-xl border border-transparent focus-within:border-primary focus-within:bg-surface-container-lowest transition-colors">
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
                                placeholder="buyer.dummy@uemkaem.test"
                                class="w-full bg-transparent py-3 pr-4 font-body-md text-body-md text-on-surface placeholder:text-outline focus:outline-none"
                            >
                        </div>
                    </div>

                    {{-- Password --}}
                    <div>
                        <label for="login-password" class="block font-label-lg text-label-lg text-on-surface mb-2">
                            Kata Sandi
                        </label>
                        <div class="relative flex items-center bg-surface-container rounded-xl border border-transparent focus-within:border-primary focus-within:bg-surface-container-lowest transition-colors">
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

                    {{-- Remember Me --}}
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

                    {{-- Submit --}}
                    <button
                        type="submit"
                        dusk="login-submit"
                        class="w-full py-3.5 px-5 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-lg text-label-lg font-bold shadow-sm flex items-center justify-center gap-2 transition-colors"
                    >
                        <span class="material-symbols-outlined text-[20px]">login</span>
                        <span>Masuk ke Akun</span>
                    </button>
                </form>

                {{-- Demo Account Helper Card --}}
                <div class="mt-6 p-4 rounded-xl bg-surface-container-low border border-outline-variant/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <p class="font-label-md text-label-md text-primary font-bold flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px] text-secondary">badge</span>
                            <span>Akun Demo Pembeli</span>
                        </p>
                        <p class="font-body-sm text-body-sm text-on-surface-variant">
                            Email: <code class="text-on-surface font-semibold">buyer.dummy@uemkaem.test</code> • Sandi: <code class="text-on-surface font-semibold">password123</code>
                        </p>
                    </div>
                    <button
                        type="button"
                        onclick="fillDemoBuyer()"
                        class="shrink-0 px-3.5 py-2 rounded-lg bg-surface-container-lowest border border-primary/40 text-primary font-label-md text-label-md font-bold hover:bg-surface-container transition-colors"
                    >
                        Isi Otomatis
                    </button>
                </div>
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

        function fillDemoBuyer() {
            const email = document.getElementById('login-email');
            const pass = document.getElementById('login-password');
            if (email) email.value = 'buyer.dummy@uemkaem.test';
            if (pass) pass.value = 'password123';
        }
    </script>
@endsection
