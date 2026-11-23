@extends('layouts.dashboard-shell', ['role' => 'member'])

@section('title', 'Daftar Toko - Nivora')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6" data-business-application>
        <x-page-header
            eyebrow="MEMBER / PENGAJUAN TOKO"
            title="Daftarkan toko Anda"
            description="Lengkapi informasi usaha dan alamat toko. Super Admin akan meninjau pengajuan ini sebelum akses Owner diberikan."
        />

        <div data-member-message class="hidden rounded-2xl border px-4 py-3 text-sm" role="status" aria-live="polite"></div>

        <section class="ni-panel flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6" aria-labelledby="application-status-title">
            <div>
                <h2 id="application-status-title" class="font-semibold">Status pengajuan</h2>
                <p class="mt-1 text-sm text-[#5e647f]">Pantau hasil peninjauan toko Anda di sini.</p>
            </div>
            <div data-application-status class="text-sm text-[#5e647f]" role="status" aria-live="polite">Memuat status…</div>
        </section>

        <form data-business-application-form class="ni-panel space-y-6 p-5 sm:p-6">
            <section class="space-y-4" aria-labelledby="business-info-title">
                <div>
                    <h2 id="business-info-title" class="font-semibold">Informasi usaha</h2>
                    <p class="mt-1 text-sm text-[#5e647f]">Gunakan nama dan kategori yang dikenal pelanggan.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label for="business-name" class="space-y-1.5 text-sm font-medium">Nama usaha <span class="text-rose-500">*</span>
                        <input id="business-name" name="business_name" required maxlength="150" autocomplete="organization" placeholder="Contoh: Kopi Senja" class="min-h-11 w-full rounded-xl border border-[#e7ebff] bg-white px-3 font-normal" />
                    </label>
                    <label for="business-type" class="space-y-1.5 text-sm font-medium">Jenis usaha <span class="text-rose-500">*</span>
                        <input id="business-type" name="business_type" required maxlength="100" placeholder="Contoh: Makanan dan minuman" class="min-h-11 w-full rounded-xl border border-[#e7ebff] bg-white px-3 font-normal" />
                    </label>
                    <label for="business-phone" class="space-y-1.5 text-sm font-medium">Nomor telepon toko <span class="font-normal text-[#7b8198]">(opsional)</span>
                        <input id="business-phone" name="phone" type="tel" maxlength="30" autocomplete="tel" placeholder="Contoh: 0812 3456 7890" class="min-h-11 w-full rounded-xl border border-[#e7ebff] bg-white px-3 font-normal" />
                    </label>
                </div>
            </section>

            <section class="space-y-4 border-t border-[#e7ebff] pt-5" aria-labelledby="location-info-title">
                <div>
                    <h2 id="location-info-title" class="font-semibold">Lokasi toko</h2>
                    <p class="mt-1 text-sm text-[#5e647f]">Masukkan alamat lengkap agar pelanggan dapat menemukan toko Anda.</p>
                </div>
                <label for="business-address" class="block space-y-1.5 text-sm font-medium">Alamat toko
                    <textarea id="business-address" name="address" rows="3" autocomplete="street-address" placeholder="Jalan, nomor, kelurahan, kecamatan, kota" class="w-full rounded-xl border border-[#e7ebff] bg-white px-3 py-2 font-normal"></textarea>
                </label>
            </section>

            <div class="border-t border-[#e7ebff] pt-5">
                <p class="mb-3 text-xs text-[#7b8198]">Kolom bertanda * wajib diisi. Pastikan informasi sudah benar sebelum dikirim.</p>
                <button type="submit" class="min-h-11 w-full rounded-xl bg-[#687EFF] px-4 text-sm font-semibold text-white transition hover:bg-[#536dfe] sm:w-auto sm:min-w-52">Kirim pengajuan</button>
            </div>
        </form>
    </div>
@endsection
