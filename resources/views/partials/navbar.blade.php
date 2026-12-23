@php
    $headerWishlistCount = 0;
    try {
        if (auth()->check() && class_exists(\App\Models\Wishlist::class)) {
            $headerWishlistCount = \App\Models\Wishlist::where('user_id', auth()->id())->count();
        }
    } catch (\Throwable $e) {
        $headerWishlistCount = 0;
    }

    $userName = auth()->check() ? auth()->user()->name : 'Tamu';
    $userInitial = auth()->check() ? strtoupper(mb_substr(auth()->user()->name, 0, 1)) : 'U';
    $wishlistHref = \Illuminate\Support\Facades\Route::has('wishlist.index') ? route('wishlist.index') : url('/wishlist');
@endphp

<style>
    .uem-navbar {
        position: sticky;
        top: 0;
        left: 0;
        width: 100%;
        z-index: 50;
        background: rgba(252, 249, 242, 0.94);
        -webkit-backdrop-filter: blur(16px);
        backdrop-filter: blur(16px);
        border-bottom: 1px solid rgba(191, 200, 198, 0.35);
        box-shadow: 0 1px 8px rgba(0, 0, 0, 0.04);
        font-family: 'Plus Jakarta Sans', sans-serif;
    }

    .uem-navbar *,
    .uem-navbar *::before,
    .uem-navbar *::after {
        box-sizing: border-box;
    }

    .uem-navbar-inner {
        max-width: 1280px;
        margin: 0 auto;
        min-height: 76px;
        padding: 12px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
    }

    .uem-brand {
        display: inline-flex;
        align-items: center;
        flex: 0 0 auto;
        text-decoration: none;
    }

    .uem-brand-img {
        height: 36px;
        width: auto;
        display: block;
        object-fit: contain;
    }

    .uem-search-form {
        position: relative;
        display: flex;
        align-items: center;
        flex: 1 1 200px;
        max-width: 280px;
        min-width: 140px;
        margin: 0;
    }

    .uem-search-icon {
        position: absolute;
        left: 14px;
        width: 18px;
        height: 18px;
        color: #707977;
        pointer-events: none;
    }

    .uem-search-input {
        width: 100%;
        height: 40px;
        padding: 8px 48px 8px 40px;
        border: 1px solid transparent;
        border-radius: 9999px;
        background: #f1eee7;
        color: #1c1c18;
        font-family: inherit;
        font-size: 13.5px;
        font-weight: 400;
        line-height: 1.4;
        outline: none;
        transition: background-color 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
    }

    .uem-search-input::placeholder {
        color: #707977;
        opacity: 1;
    }

    .uem-search-input:focus {
        background: #ffffff;
        border-color: rgba(0, 54, 49, 0.22);
        box-shadow: 0 2px 10px rgba(0, 54, 49, 0.06);
    }

    .uem-search-kbd {
        position: absolute;
        right: 11px;
        padding: 2px 6px;
        border-radius: 6px;
        background: #e7e3da;
        color: #404947;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.02em;
        line-height: 1.3;
        pointer-events: none;
    }

    .uem-nav-links {
        display: flex;
        align-items: center;
        gap: 18px;
        flex: 0 0 auto;
    }

    .uem-nav-link {
        position: relative;
        display: inline-flex;
        align-items: center;
        white-space: nowrap;
        padding: 6px 2px;
        color: #404947;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.4;
        text-decoration: none;
        background: transparent;
        border-radius: 0;
        transition: color 0.16s ease;
    }

    .uem-nav-link:hover {
        color: #003631;
        background: transparent;
    }

    .uem-nav-link.is-active {
        color: #003631;
        font-weight: 700;
        background: transparent;
    }

    .uem-nav-link.is-active::after {
        content: '';
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 2px;
        border-radius: 9999px;
        background: #003631;
    }

    .uem-nav-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex: 0 0 auto;
    }

    .uem-wishlist-btn {
        position: relative;
        flex: 0 0 auto;
        width: 40px;
        height: 40px;
        border-radius: 9999px;
        background: #f6f3ec;
        color: #a53c19;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: background-color 0.16s ease, transform 0.16s ease;
    }

    .uem-wishlist-btn:hover {
        background: #ebe8e1;
    }

    .uem-wishlist-badge {
        position: absolute;
        top: 3px;
        right: 3px;
        min-width: 17px;
        height: 17px;
        padding: 0 4px;
        border-radius: 9999px;
        background: #a53c19;
        color: #ffffff;
        font-size: 10px;
        font-weight: 700;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .uem-account-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
    }

    .uem-account-trigger {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        padding: 3px 6px 3px 3px;
        border: 0;
        border-radius: 9999px;
        background: transparent;
        color: #1c1c18;
        font-family: inherit;
        cursor: pointer;
        transition: background-color 0.16s ease;
    }

    .uem-account-trigger:hover {
        background: rgba(235, 232, 225, 0.7);
    }

    .uem-account-avatar {
        width: 36px;
        height: 36px;
        border-radius: 9999px;
        background: #003631;
        color: #ffffff;
        font-size: 13px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
    }

    .uem-account-name {
        font-size: 13px;
        font-weight: 600;
        color: #1c1c18;
        white-space: nowrap;
        max-width: 108px;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .uem-account-dropdown {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        min-width: 185px;
        padding: 6px;
        border-radius: 14px;
        background: #ffffff;
        border: 1px solid rgba(191, 200, 198, 0.45);
        box-shadow: 0 12px 28px rgba(0, 54, 49, 0.12);
        z-index: 60;
    }

    .uem-account-dropdown[hidden] {
        display: none;
    }

    .uem-account-dropdown a {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 12px;
        border-radius: 10px;
        color: #1c1c18;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .uem-account-dropdown a:hover,
    .uem-account-dropdown button:hover {
        background: #f1eee7;
        color: #003631;
    }

    .uem-account-dropdown-divider {
        height: 1px;
        margin: 6px 4px;
        background: rgba(191, 200, 198, 0.45);
    }

    .uem-login-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 16px;
        border-radius: 9999px;
        background: #134e48;
        color: #ffffff;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        transition: background-color 0.16s ease;
    }

    .uem-login-pill:hover {
        background: #003631;
        color: #ffffff;
    }

    .uem-logout-btn {
        width: 100%;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 12px;
        border: 0;
        border-radius: 10px;
        background: transparent;
        color: #ba1a1a;
        font-family: inherit;
        font-size: 13px;
        font-weight: 600;
        text-align: left;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .uem-logout-btn:hover {
        background: #ffdad6 !important;
        color: #93000a !important;
    }

    @media (max-width: 1240px) {
        .uem-navbar-inner {
            padding: 12px 20px;
            gap: 14px;
        }
        .uem-nav-links {
            gap: 14px;
        }
        .uem-search-form {
            max-width: 220px;
            min-width: 130px;
        }
    }

    @media (max-width: 1120px) {
        .uem-navbar-inner {
            flex-wrap: wrap;
            row-gap: 10px;
        }
        .uem-brand {
            order: 1;
        }
        .uem-nav-actions {
            order: 2;
        }
        .uem-search-form {
            order: 3;
            flex: 1 1 100%;
            max-width: 100%;
            min-width: 0;
        }
        .uem-nav-links {
            order: 4;
            flex: 1 1 100%;
            overflow-x: auto;
            padding-bottom: 2px;
            gap: 16px;
        }
    }

    @media (max-width: 640px) {
        .uem-account-name {
            display: none;
        }
        .uem-brand-img {
            height: 34px;
        }
    }
</style>

<header class="uem-navbar" role="banner">
    <div class="uem-navbar-inner">
        {{-- Logo kiri --}}
        <a href="{{ route('home') }}" class="uem-brand" aria-label="UEMKAEM Kriya Nusantara">
            <img src="{{ asset('assets/Logo.png') }}" alt="UEMKAEM Kriya Nusantara" class="uem-brand-img">
        </a>

        {{-- Search bar global --}}
        <form method="GET" action="{{ route('products.index') }}" class="uem-search-form" role="search">
            <svg class="uem-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"></circle>
                <path d="m20 20-4-4"></path>
            </svg>
            <input
                id="uem-global-search"
                type="text"
                name="q"
                value="{{ request('q') }}"
                class="uem-search-input"
                placeholder="Cari tenun, tembikar, batik..."
                autocomplete="off"
                aria-label="Cari produk kriya"
            >
            <span class="uem-search-kbd" aria-hidden="true">⌘K</span>
        </form>

        {{-- Menu navigasi utama --}}
        <nav class="uem-nav-links" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="uem-nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}">Beranda</a>
            <a href="{{ route('products.index') }}" class="uem-nav-link {{ request()->routeIs('products.*', 'buyer.products.*') ? 'is-active' : '' }}">Jelajahi Produk</a>
            <a href="{{ route('categories.index') }}" class="uem-nav-link {{ request()->routeIs('categories.*') ? 'is-active' : '' }}">Kategori Kriya</a>
            <a href="{{ route('categories.index') }}" class="uem-nav-link {{ request()->routeIs('story.*') ? 'is-active' : '' }}">Cerita Artisan</a>
            <a href="{{ route('home') }}#dampak" class="uem-nav-link {{ request()->routeIs('impact.*') ? 'is-active' : '' }}">Fair-Trade Impact</a>
        </nav>

        {{-- Sisi kanan: Wishlist + Akun --}}
        <div class="uem-nav-actions">
            <a
                href="{{ $wishlistHref }}"
                dusk="nav-wishlist"
                title="Wishlist Saya"
                aria-label="Wishlist Saya ({{ $headerWishlistCount }} produk)"
                class="uem-wishlist-btn"
            >
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                </svg>
                <span class="uem-wishlist-badge">{{ $headerWishlistCount }}</span>
            </a>

            @guest
                @if (\Illuminate\Support\Facades\Route::has('login'))
                    <a href="{{ route('login') }}" dusk="nav-login" class="uem-login-pill">
                        Masuk
                    </a>
                @endif
            @endguest

            <div class="uem-account-wrap" id="uem-account-menu">
                <button
                    type="button"
                    class="uem-account-trigger"
                    id="uem-account-toggle"
                    title="Menu Akun"
                    aria-haspopup="true"
                    aria-expanded="false"
                    aria-controls="uem-account-dropdown"
                >
                    <span class="uem-account-avatar">{{ $userInitial }}</span>
                    <span class="uem-account-name">{{ $userName }}</span>
                </button>

                <div class="uem-account-dropdown" id="uem-account-dropdown" hidden>
                    @guest
                        @if (\Illuminate\Support\Facades\Route::has('login'))
                            <a href="{{ route('login') }}">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                                Masuk ke Akun
                            </a>
                            <div class="uem-account-dropdown-divider"></div>
                        @endif
                    @endguest
                    @if (\Illuminate\Support\Facades\Route::has('dashboard'))
                        <a href="{{ route('dashboard') }}">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"></rect><rect x="14" y="3" width="7" height="5" rx="1.5"></rect><rect x="14" y="12" width="7" height="9" rx="1.5"></rect><rect x="3" y="16" width="7" height="5" rx="1.5"></rect></svg>
                            Dashboard
                        </a>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('account'))
                        <a href="{{ route('account') }}">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5"></circle><path d="M5 20c0-3.5 3-6 7-6s7 2.5 7 6z"></path></svg>
                            Akun Saya
                        </a>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('buyer.orders.index'))
                        <a href="{{ route('buyer.orders.index') }}" dusk="nav-orders">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16.5 9.4 7.55 4.24"></path><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.29 7 12 12 20.71 7"></polyline><line x1="12" y1="22" x2="12" y2="12"></line></svg>
                            Pesanan Saya
                        </a>
                    @endif
                    <a href="{{ $wishlistHref }}">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path></svg>
                        Wishlist Saya ({{ $headerWishlistCount }})
                    </a>
                    @auth
                        @if (\Illuminate\Support\Facades\Route::has('logout'))
                            <div class="uem-account-dropdown-divider"></div>
                            <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                                @csrf
                                <button type="submit" dusk="nav-logout" class="uem-logout-btn">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                                    Keluar
                                </button>
                            </form>
                        @endif
                    @endauth
                </div>
            </div>
        </div>
    </div>
</header>

<script>
    (function () {
        const toggle = document.getElementById('uem-account-toggle');
        const menu = document.getElementById('uem-account-dropdown');
        const wrap = document.getElementById('uem-account-menu');
        const searchInput = document.getElementById('uem-global-search');

        if (toggle && menu && wrap) {
            function setOpen(open) {
                menu.hidden = !open;
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }

            toggle.addEventListener('click', function (e) {
                e.stopPropagation();
                setOpen(menu.hidden);
            });

            document.addEventListener('click', function (e) {
                if (!wrap.contains(e.target)) {
                    setOpen(false);
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !menu.hidden) {
                    setOpen(false);
                    toggle.focus();
                }
            });
        }

        if (searchInput) {
            document.addEventListener('keydown', function (e) {
                if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    searchInput.focus();
                    searchInput.select();
                }
            });
        }
    })();
</script>
