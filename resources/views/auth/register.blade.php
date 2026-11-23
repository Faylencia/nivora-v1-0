@extends('layouts.guest')

@section('title', 'Register - Nivora')

@section('content')
    <div class="auth-page mx-auto flex min-h-screen max-w-6xl items-center px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid w-full overflow-hidden rounded-[32px] border border-[#e7ebff] bg-white shadow-[0_30px_80px_rgba(31,37,68,0.12)] md:grid-cols-[.95fr_1.05fr]">
            <div class="relative hidden overflow-hidden bg-[#1f2544] p-10 text-white md:flex md:flex-col md:justify-between lg:p-12">
                <div>
                    <div class="absolute -right-16 -top-16 h-64 w-64 rounded-full bg-[#687EFF]/40 blur-3xl"></div><span class="relative inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-[#687EFF] to-[#98E4FF] text-xl font-bold shadow-lg">N</span>
                    <h1 class="relative mt-10 max-w-sm text-4xl font-semibold leading-tight tracking-[-0.04em]">Mulai perjalanan Anda bersama bisnis lokal.</h1>
                    <p class="relative mt-4 max-w-sm text-sm leading-7 text-white/70">Temukan toko sekitar, nikmati promo, dan kumpulkan keuntungan dalam satu akun.</p>
                </div>
                <div class="relative rounded-2xl border border-white/15 bg-white/10 p-5 backdrop-blur">
                    <p class="font-semibold">Semua manfaat dalam satu tempat</p>
                    <p class="mt-2 text-sm leading-6 text-white/70">Riwayat belanja, poin, kupon, dan kabar promo favorit Anda.</p>
                </div>
            </div>

            <div class="auth-form-panel relative p-7 sm:p-10 lg:p-12">
                <div class="mb-7 pt-7">
                    <span class="text-xs font-semibold uppercase tracking-[.2em] text-[#687EFF]">Bergabung dengan NIVORA</span>
                    <h2 class="mt-3 text-3xl font-semibold tracking-[-0.05em] text-[#1f2544]">Buat akun member</h2>
                    <p class="mt-2 text-sm text-[#5e647f]">Buat akun member Nivora. Anda tetap dapat menjelajahi halaman umum tanpa mendaftar.</p>
                </div>

                <form class="space-y-5" data-auth-form="register">
                    <div data-auth-message class="hidden rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert"></div>
                    <div data-register-fields class="space-y-5">
                    <x-input label="Nama lengkap" name="name" placeholder="Nama lengkap" required autocomplete="name" />
                    <x-input label="Email" name="email" type="email" placeholder="nama@email.com" required autocomplete="email" />
                    <x-input label="Nomor ponsel" name="phone" type="tel" placeholder="08xxxxxxxxxx" required autocomplete="tel" />
                    <x-input label="Password" name="password" type="password" placeholder="Minimal 8 karakter" required autocomplete="new-password" show-toggle />
                    <x-input label="Konfirmasi password" name="password_confirmation" type="password" placeholder="Ulangi password" required autocomplete="new-password" show-toggle />
                    </div>
                    <div data-otp-panel class="hidden space-y-3 rounded-2xl border border-[#e7ebff] bg-[#f8faff] p-4">
                        <p class="text-sm font-semibold text-[#1f2544]">Verifikasi email</p><p class="text-sm text-[#5e647f]">Masukkan kode 6 digit yang kami kirim ke <span data-otp-email class="font-semibold"></span>.</p>
                        <label class="block text-sm font-medium">Kode OTP<input data-otp-input type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" class="mt-2 min-h-12 w-full rounded-xl border border-[#dfe7ff] bg-white px-4 text-center text-xl tracking-[.4em] text-[#1f2544]" placeholder="••••••"></label>
                        <button data-otp-resend type="button" class="text-sm font-semibold text-[#596eea]">Kirim ulang kode</button>
                    </div>

                    <button data-register-submit type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-[#687EFF] px-5 font-semibold text-white shadow-lg shadow-[#687EFF]/20 transition hover:bg-[#596eea]">Kirim kode verifikasi</button>
                </form>

                <p class="mt-6 text-center text-sm text-[#5e647f]">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="font-semibold text-[#1f2544] hover:text-[#687EFF]">Login</a>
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
