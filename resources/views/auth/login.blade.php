@extends('layouts.guest')

@section('title', 'Login - Nivora')

@section('content')
    <div class="auth-page mx-auto flex min-h-screen max-w-6xl items-center px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid w-full overflow-hidden rounded-[32px] border border-[#e7ebff] bg-white shadow-[0_30px_80px_rgba(31,37,68,0.12)] md:grid-cols-[.95fr_1.05fr]">
            <div class="relative hidden overflow-hidden bg-[#1f2544] p-10 text-white md:flex md:flex-col md:justify-between lg:p-12">
                <div>
                    <div class="absolute -right-16 -top-16 h-64 w-64 rounded-full bg-[#687EFF]/40 blur-3xl"></div><div class="absolute bottom-24 -left-20 h-64 w-64 rounded-full bg-[#98E4FF]/20 blur-3xl"></div>
                    <span class="relative inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-[#687EFF] to-[#98E4FF] text-xl font-bold shadow-lg">N</span>
                    <h1 class="relative mt-10 max-w-sm text-4xl font-semibold leading-tight tracking-[-0.04em]">Bisnis lokal, tumbuh bersama.</h1>
                    <p class="relative mt-4 max-w-sm text-sm leading-7 text-white/70">Satu ruang untuk mengelola usaha, menjangkau pelanggan, dan menemukan potensi baru.</p>
                </div>
                <div class="relative rounded-2xl border border-white/15 bg-white/10 p-5 backdrop-blur">
                    <p class="font-semibold">Satu akun, akses yang sesuai</p>
                    <p class="mt-2 text-sm leading-6 text-white/70">Masuk sebagai Owner, Kasir, Member, atau Super Admin. NIVORA akan membuka ruang kerja Anda.</p>
                </div>
            </div>

            <div class="auth-form-panel relative p-7 sm:p-10 lg:p-14">
                <div class="mb-8">
                    <span class="text-xs font-semibold uppercase tracking-[.2em] text-[#687EFF]">Selamat datang kembali</span>
                    <h2 class="mt-3 text-3xl font-semibold tracking-[-0.05em] text-[#1f2544]">Masuk ke akun</h2>
                    <p class="mt-2 text-sm text-[#5e647f]">Selamat datang kembali di dashboard bisnis Anda.</p>
                </div>

                <form class="space-y-5" data-auth-form="login">
                    <div data-auth-message class="hidden rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert"></div>
                    <x-input label="Email" name="email" type="email" placeholder="nama@email.com" required autocomplete="email" />
                    <x-input label="Password" name="password" type="password" placeholder="Masukkan password" required autocomplete="current-password" show-toggle />

                    <div class="flex items-center justify-between gap-3 text-sm">
                        <label class="inline-flex items-center gap-2 text-[#5e647f]">
                            <input type="checkbox" class="h-4 w-4 rounded border-[#dfe7ff] text-[#687EFF] focus:ring-[#dfe7ff]" />
                            <span>Ingat saya</span>
                        </label>
                        <a href="{{ route('password.request') }}" class="font-medium text-[#1f2544] hover:text-[#687EFF]">Lupa password?</a>
                    </div>

                    <x-button type="primary" class="w-full" size="lg" button-type="submit">Masuk</x-button>
                </form>

                <p class="mt-6 text-center text-sm text-[#5e647f]">
                    Belum punya akun?
                    <a href="{{ route('register') }}" class="font-semibold text-[#1f2544] hover:text-[#687EFF]">Buat akun</a>
                </p>
                <div class="mt-4 flex justify-center">
                    <a href="{{ route('home') }}" class="auth-back-link inline-flex h-10 w-10 items-center justify-center rounded-xl border border-[#e2e8ff] bg-[#f8faff] text-[#536dfe] transition hover:-translate-y-0.5 hover:border-[#bdc9ff] hover:bg-[#eef2ff] focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[#536dfe]/15" aria-label="Kembali ke beranda" title="Kembali ke beranda">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7" /></svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
