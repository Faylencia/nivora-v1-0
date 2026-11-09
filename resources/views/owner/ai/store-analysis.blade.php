@extends('layouts.owner')

@section('title', 'AI Rekomendasi Toko - NIVORA')

@section('content')
    <div class="mx-auto max-w-7xl space-y-7" data-store-visualizer data-endpoint="{{ url('/api/v1/ai/store-analysis') }}">
        <div class="relative overflow-hidden rounded-[30px] bg-[#1f2544] px-6 py-8 text-white shadow-[0_24px_60px_rgba(31,37,68,.18)] sm:px-9 sm:py-10">
            <div class="absolute -right-12 -top-24 h-72 w-72 rounded-full bg-[#687EFF]/30 blur-3xl"></div><div class="absolute bottom-0 right-1/4 h-36 w-36 rounded-full bg-[#98E4FF]/20 blur-3xl"></div>
            <div class="relative max-w-2xl"><span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-semibold tracking-wide text-[#c7d6ff]"><i class="bx bx-sparkles text-base"></i> AI DESIGN STUDIO</span><h1 class="mt-5 text-3xl font-semibold tracking-tight sm:text-4xl">Buka potensi terbaik<br class="hidden sm:block"> toko Anda.</h1><p class="mt-3 max-w-xl text-sm leading-6 text-white/70 sm:text-base">Dapatkan inspirasi penataan rak dan pencahayaan yang dirancang mengikuti karakter ruang dan usaha Anda.</p></div>
            <div class="relative mt-7 flex flex-wrap gap-2 text-xs font-medium text-white/75"><span class="rounded-full border border-white/15 bg-white/10 px-3 py-2"><i class="bx bx-shield-quarter mr-1 text-[#98E4FF]"></i>Struktur ruang terjaga</span><span class="rounded-full border border-white/15 bg-white/10 px-3 py-2"><i class="bx bx-camera mr-1 text-[#98E4FF]"></i>Sudut pandang dipertahankan</span><span class="rounded-full border border-white/15 bg-white/10 px-3 py-2"><i class="bx bx-store mr-1 text-[#98E4FF]"></i>Disesuaikan jenis usaha</span></div>
        </div>

        <div data-visualizer-message class="hidden rounded-2xl border px-4 py-3 text-sm" role="status" aria-live="polite"></div>

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1.1fr)_minmax(350px,.9fr)]">
            <section class="soft-card overflow-hidden p-5 sm:rounded-[30px] sm:p-7">
                <div class="flex items-start justify-between gap-4">
                    <div><p class="text-xs font-semibold uppercase tracking-[.18em] text-[#687EFF]">01 · Foto toko</p><h2 class="mt-2 text-xl font-semibold">Mulai dari ruang Anda</h2><p class="mt-1 text-sm text-[#5e647f]">Gunakan foto terang dengan tampilan ruang seluas mungkin.</p></div>
                    <span class="rounded-full bg-[#f0f3ff] px-3 py-1 text-xs font-semibold text-[#596eea]">JPG · PNG · WEBP</span>
                </div>

                <label data-upload-label class="mt-6 flex min-h-60 cursor-pointer flex-col items-center justify-center rounded-[24px] border-2 border-dashed border-[#cfd6f0] bg-[#f8faff] px-6 py-8 text-center transition hover:border-[#687EFF] hover:bg-[#f3f6ff]">
                    <input data-image-input class="sr-only" type="file" accept="image/jpeg,image/png,image/webp">
                    <span data-upload-icon class="mb-4 grid h-14 w-14 place-items-center rounded-2xl bg-white text-2xl text-[#687EFF] shadow-sm"><i class="bx bx-cloud-upload"></i></span>
                    <span data-upload-title class="font-semibold text-[#1f2544]">Tarik foto ke sini atau pilih file</span>
                    <span class="mt-2 text-sm text-[#7b8299]">Maksimal 10 MB. Foto hanya digunakan untuk rekomendasi ini.</span>
                </label>

                <div data-preview-wrap class="mt-4 hidden overflow-hidden rounded-[24px] border border-[#e7ebff] bg-[#f7f9ff]">
                    <div class="flex items-center justify-between border-b border-[#e7ebff] px-4 py-3"><div><p class="text-sm font-semibold">Foto original</p><p data-image-name class="text-xs text-[#7b8299]"></p></div><button data-remove-image type="button" class="rounded-lg px-3 py-2 text-sm font-medium text-[#687EFF] hover:bg-white">Ganti foto</button></div>
                    <img data-original-preview alt="Preview foto toko yang diunggah" class="max-h-[390px] w-full object-contain">
                </div>

                <div class="mt-7 grid gap-5 sm:grid-cols-2">
                    <fieldset><legend class="mb-2 text-sm font-semibold">Jenis rekomendasi</legend><div class="grid grid-cols-1 gap-2">
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-[#e7ebff] p-3 text-sm has-[:checked]:border-[#687EFF] has-[:checked]:bg-[#f6f7ff]"><input type="radio" name="recommendation_type" value="rak" checked class="accent-[#687EFF]"> Rekomendasi Rak</label>
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-[#e7ebff] p-3 text-sm has-[:checked]:border-[#687EFF] has-[:checked]:bg-[#f6f7ff]"><input type="radio" name="recommendation_type" value="pencahayaan" class="accent-[#687EFF]"> Rekomendasi Pencahayaan</label>
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-[#e7ebff] p-3 text-sm has-[:checked]:border-[#687EFF] has-[:checked]:bg-[#f6f7ff]"><input type="radio" name="recommendation_type" value="rak_pencahayaan" class="accent-[#687EFF]"> Rak + Pencahayaan</label>
                    </div></fieldset>
                    <div class="space-y-5">
                        <label class="block text-sm font-semibold">Gaya desain<select data-style class="mt-2 w-full rounded-xl border border-[#e7ebff] bg-white px-3 py-3 text-sm font-normal outline-none focus:border-[#687EFF]"><option>Minimalist</option><option>Modern</option><option>Industrial</option><option>Scandinavian</option><option>Modern UMKM</option><option>You Decide</option></select></label>
                        <label class="block text-sm font-semibold">Jenis usaha<select data-business-type class="mt-2 w-full rounded-xl border border-[#e7ebff] bg-white px-3 py-3 text-sm font-normal outline-none focus:border-[#687EFF]"><option>Minimarket</option><option>Toko Kelontong</option><option>Fashion</option><option>Kosmetik</option><option>Elektronik</option><option>Cafe</option><option>Lainnya</option></select></label>
                    </div>
                </div>

                <div data-error class="mt-5 hidden rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700" role="alert"><p data-error-text>Rekomendasi belum berhasil dibuat.</p><button data-try-again type="button" class="mt-2 font-semibold underline">Try Again</button></div>
                <button data-generate type="button" disabled class="mt-6 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#687EFF] px-5 font-semibold text-white shadow-[0_10px_24px_rgba(104,126,255,.24)] transition hover:bg-[#596eea] disabled:cursor-not-allowed disabled:opacity-45"><i class="bx bx-sparkles text-xl"></i><span>Generate Recommendation</span></button>
            </section>

            <section class="space-y-5">
                <div data-loading class="soft-card hidden p-8 text-center" aria-live="polite"><div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-[#eef0ff] text-2xl text-[#687EFF]"><i class="bx bx-loader-alt animate-spin"></i></div><p class="mt-4 font-semibold">AI sedang menganalisis toko...</p><p data-loading-stage class="mt-1 text-sm text-[#7b8299]">Memeriksa ruang dan area potensial</p><div class="mx-auto mt-5 h-1.5 max-w-xs overflow-hidden rounded-full bg-[#e9edff]"><div data-progress class="h-full w-1/3 rounded-full bg-[#687EFF] transition-all duration-700"></div></div></div>
                <div data-empty-result class="soft-card flex min-h-52 flex-col items-center justify-center p-8 text-center"><div class="grid h-14 w-14 place-items-center rounded-2xl bg-[#eef6ff] text-2xl text-[#687EFF]"><i class="bx bx-image-add"></i></div><h2 class="mt-4 font-semibold">Hasil rekomendasi Anda</h2><p class="mt-1 max-w-sm text-sm leading-6 text-[#7b8299]">Setelah proses terhubung ke provider AI, simulasi dan detail rekomendasi akan tampil di sini.</p></div>
                <div data-result class="hidden space-y-5">
                    <div class="soft-card overflow-hidden p-5"><div class="flex items-start justify-between gap-3"><div><p class="text-xs font-semibold uppercase tracking-[.18em] text-[#687EFF]">02 · Perbandingan</p><h2 class="mt-1 text-lg font-semibold">Sebelum & rekomendasi</h2></div><button data-download type="button" class="hidden rounded-xl border border-[#e7ebff] px-3 py-2 text-sm font-semibold text-[#1f2544] hover:bg-[#f7f9ff]"><i class="bx bx-download mr-1"></i> Download</button></div><div class="mt-4 grid gap-3 sm:grid-cols-2"><figure><figcaption class="mb-2 text-xs font-semibold text-[#5e647f]">FOTO ORIGINAL</figcaption><img data-result-original alt="Foto original toko" class="h-52 w-full rounded-xl bg-[#f3f5fa] object-cover"></figure><figure><figcaption class="mb-2 text-xs font-semibold text-[#5e647f]">HASIL AI</figcaption><img data-result-image alt="Simulasi desain toko dari AI" class="hidden h-52 w-full rounded-xl bg-[#f3f5fa] object-cover"><div data-result-placeholder class="flex h-52 items-center justify-center rounded-xl bg-[#f7f9ff] px-5 text-center text-sm text-[#7b8299]">Provider belum menghasilkan gambar simulasi.</div></figure></div><div class="mt-4 flex flex-wrap gap-2"><button data-generate-again type="button" class="rounded-xl bg-[#687EFF] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#596eea]">Generate Again</button><button data-save type="button" class="rounded-xl border border-[#dfe4f5] px-4 py-2.5 text-sm font-semibold hover:bg-[#f7f9ff]">Save Recommendation</button><button data-reset type="button" class="rounded-xl border border-[#dfe4f5] px-4 py-2.5 text-sm font-semibold hover:bg-[#f7f9ff]">Reset</button></div></div>
                    <div data-recommendation-details class="soft-card p-5"><p class="text-xs font-semibold uppercase tracking-[.18em] text-[#687EFF]">03 · Catatan rekomendasi</p><h3 class="mt-1 font-semibold">Insight untuk toko Anda</h3><div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl bg-[#f7f9ff] p-4"><p class="text-xs font-medium text-[#7b8299]">Jenis rak yang disarankan</p><p data-detail-rack class="mt-1 text-sm font-semibold">Menunggu analisis AI</p></div><div class="rounded-xl bg-[#f7f9ff] p-4"><p class="text-xs font-medium text-[#7b8299]">Posisi rak</p><p data-detail-position class="mt-1 text-sm font-semibold">Menunggu analisis AI</p></div><div class="rounded-xl bg-[#f7f9ff] p-4"><p class="text-xs font-medium text-[#7b8299]">Area pencahayaan</p><p data-detail-area class="mt-1 text-sm font-semibold">Menunggu analisis AI</p></div><div class="rounded-xl bg-[#f7f9ff] p-4"><p class="text-xs font-medium text-[#7b8299]">Jenis & temperatur lampu</p><p data-detail-light class="mt-1 text-sm font-semibold">Menunggu analisis AI</p></div><div class="rounded-xl bg-[#f7f9ff] p-4 sm:col-span-2"><p class="text-xs font-medium text-[#7b8299]">Alasan rekomendasi</p><p data-detail-reason class="mt-1 text-sm leading-6">Analisis visual terperinci akan muncul setelah provider AI dikonfigurasi.</p></div>
                    </div></div>
                </div>
            </section>
        </div>
    </div>
@endsection
