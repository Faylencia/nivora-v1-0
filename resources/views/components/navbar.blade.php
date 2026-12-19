@props(['dashboard' => false, 'role' => 'owner'])

@php
    $publicNav = [
        ['label' => 'Home', 'href' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'Explore', 'href' => route('explore'), 'active' => request()->routeIs('explore')],
        ['label' => 'Kategori', 'href' => route('home') . '#categories'],
        ['label' => 'Tentang', 'href' => route('home') . '#about'],
    ];

    $dashboardHeader = match ($role) {
        'super-admin' => [
            'workspace' => 'SUPER ADMIN WORKSPACE',
            'context' => 'Platform overview',
            'roleLabel' => 'Super Admin',
            'menuLabel' => 'Super Admin',
        ],
        'cashier' => [
            'workspace' => 'CASHIER WORKSPACE',
            'context' => 'Toko aktif',
            'roleLabel' => 'Kasir aktif',
            'menuLabel' => 'Kasir',
        ],
        'member' => [
            'workspace' => 'MEMBER WORKSPACE',
            'context' => 'Member Nivora',
            'roleLabel' => 'Member',
            'menuLabel' => 'Member',
        ],
        default => [
            'workspace' => 'OWNER WORKSPACE',
            'context' => 'Bisnis aktif',
            'roleLabel' => 'Admin Toko',
            'menuLabel' => 'Owner',
        ],
    };
@endphp

@if ($dashboard && ! in_array($role, ['owner', 'member'], true))
    <header class="sticky top-0 z-40 border-b border-[#e7ebff]/80 bg-white/85 backdrop-blur-xl">
        <div class="flex h-16 items-center justify-between px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <button type="button" data-sidebar-toggle class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-[#e7ebff] bg-white text-[#1f2544] shadow-sm lg:hidden" aria-label="Buka menu {{ $dashboardHeader['menuLabel'] }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                @if ($role === 'cashier')
                    <button type="button" data-cashier-sidebar-toggle aria-expanded="true" class="hidden h-10 w-10 items-center justify-center rounded-xl border border-[#e7ebff] bg-white text-[#536dfe] shadow-sm transition hover:border-[#b8c4ff] hover:bg-[#f7f8ff] lg:inline-flex" aria-label="Tutup sidebar kasir" title="Tutup sidebar"><svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16m3-11h5m-5 4h5"/></svg></button>
                @endif
                @if ($role !== 'owner')
                    <div>
                        <p class="text-sm font-semibold text-[#1f2544]">NIVORA</p>
                        <p class="text-[10px] uppercase tracking-[0.14em] text-[#5e647f]">{{ $dashboardHeader['workspace'] }}</p>
                    </div>
                @endif
            </div>

                @if ($role === 'owner')
                    <a href="{{ route('home') }}" class="rounded-xl border border-[#dfe7ff] bg-white px-4 py-2 text-sm font-semibold text-[#1f2544] transition hover:border-[#b8c4ff] hover:bg-[#f7f8ff]">Home</a>
                @endif

            @if ($role !== 'owner')
                <div class="hidden items-center gap-3 text-sm text-[#5e647f] sm:flex">
                @if ($role === 'super-admin')
                    <label class="flex items-center gap-2 rounded-xl border border-[#e7ebff] bg-white px-3 py-2 text-xs"><span>Konteks bisnis</span><select data-super-admin-business class="max-w-48 bg-transparent font-semibold text-[#1f2544] outline-none"><option value="">Memuat…</option></select></label>
                @endif
                <span @if (in_array($role, ['owner', 'cashier'], true)) data-session-business @endif>{{ $dashboardHeader['context'] }}</span>
                <span class="h-2 w-2 rounded-full bg-[#687EFF]"></span>
                <span>{{ $dashboardHeader['roleLabel'] }}</span>
                </div>
            @endif
        </div>
    </header>
@else
    <header class="public-site-header {{ $dashboard && in_array($role, ['owner', 'member'], true) ? 'owner-member-dashboard-header' : '' }} sticky top-0 z-50 border-b border-[#e7ebff]/80 bg-white/85 backdrop-blur-xl">
        <nav class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="public-header-inner flex h-20 items-center justify-between">
                <div data-public-brand-slot class="public-brand-slot {{ $dashboard ? 'dashboard-brand-slot' : '' }}">
                    <a href="{{ route('home') }}" data-public-brand class="public-brand" aria-label="Nivora home">
                        <img class="nivora-brand-logo" src="{{ asset('images/nivora-logo.png') }}" alt="Nivora" width="640" height="199" decoding="async">
                    </a>
                </div>

                <div class="public-site-desktop-nav hidden items-center gap-8 md:flex">
                    @foreach ($publicNav as $item)
                        <a href="{{ $item['href'] }}" aria-current="{{ ($item['active'] ?? false) ? 'page' : 'false' }}" class="public-site-nav-link text-sm font-medium text-[#5e647f] transition hover:text-[#1f2544]">{{ $item['label'] }}</a>
                    @endforeach
                </div>

                <div class="public-header-actions flex items-center gap-3">
                    @if (! $dashboard)
                        <button type="button" data-cart-trigger class="public-login-link public-auth-icon-link public-header-cart-button" aria-controls="public-cart-drawer" aria-expanded="false" aria-label="Buka keranjang belanja" title="Keranjang belanja">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.5L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                            <span class="public-cart-badge" data-cart-count hidden>0</span>
                        </button>
                    @endif
                    <div data-auth-guest class="flex items-center gap-3">
                        <a href="{{ route('login') }}" class="public-login-link public-auth-icon-link" aria-label="Profil" title="Profil"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/></svg></a>
                    </div>
                    <div data-auth-super-admin-profile class="hidden items-center gap-3">
                        <a href="{{ route('super-admin.dashboard') }}" class="public-login-link public-auth-icon-link" aria-label="Dashboard Super Admin" title="Dashboard"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/></svg></a>
                    </div>
                    <div data-authenticated-nav class="hidden flex items-center gap-3">
                        <a data-session-dashboard href="{{ route('member.dashboard') }}" class="public-login-link public-auth-icon-link" aria-label="Dashboard" title="Dashboard"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/></svg></a>
                    </div>
                </div>

                <button type="button" data-sidebar-toggle data-member-sidebar-trigger aria-expanded="false" class="public-mobile-menu-button hidden inline-flex h-11 w-11 items-center justify-center rounded-xl border border-[#e7ebff] bg-white text-[#1f2544] {{ $dashboard ? 'dashboard-sidebar-trigger' : '' }}" aria-label="Buka sidebar" title="Buka sidebar">
                    <svg data-desktop-sidebar-icon xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16" /></svg>
                    <svg data-mobile-sidebar-icon xmlns="http://www.w3.org/2000/svg" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="4" width="17" height="16" rx="3"/><path d="M9 4v16m4-11h4m-4 4h3"/></svg>
                </button>
                <button type="button" data-mobile-nav-toggle aria-controls="public-mobile-menu" aria-expanded="false" class="public-mobile-menu-button inline-flex h-11 w-11 items-center justify-center rounded-xl border border-[#e7ebff] bg-white text-[#1f2544] {{ $dashboard ? 'dashboard-mobile-nav-toggle' : '' }}" aria-label="Buka menu">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </nav>

        <div id="public-mobile-menu" data-mobile-menu class="public-mobile-menu hidden border-t border-[#e7ebff] bg-[#f8faff]">
            <div class="space-y-1 px-4 py-4">
                @foreach ($publicNav as $item)
                    <a href="{{ $item['href'] }}" aria-current="{{ ($item['active'] ?? false) ? 'page' : 'false' }}" class="public-site-mobile-link block rounded-xl px-3 py-3 text-sm font-medium text-[#5e647f] transition hover:bg-white hover:text-[#1f2544]">{{ $item['label'] }}</a>
                @endforeach
                <div class="mt-3 space-y-1 border-t border-[#e7ebff] pt-3">
                    @if (! $dashboard)
                        <button type="button" data-cart-trigger class="public-mobile-profile-link public-mobile-cart-link" aria-controls="public-cart-drawer" aria-expanded="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.5L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                            <span>Keranjang belanja</span>
                            <span class="public-cart-badge public-cart-inline-count" data-cart-count hidden>0</span>
                        </button>
                    @endif
                    <div data-auth-guest class="flex">
                        <a href="{{ route('login') }}" class="public-mobile-profile-link"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/></svg><span>Profil / Masuk</span></a>
                    </div>
                    <div data-auth-super-admin-profile class="hidden">
                        <a href="{{ route('super-admin.dashboard') }}" class="public-mobile-profile-link"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/></svg><span>Dashboard Super Admin</span></a>
                    </div>
                    <div data-authenticated-nav class="hidden flex-col">
                        <a data-session-dashboard href="{{ route('member.dashboard') }}" class="public-mobile-profile-link"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/></svg><span>Dashboard</span></a>
                    </div>
                </div>
            </div>
        </div>
    </header>
@endif
