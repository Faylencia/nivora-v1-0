@extends('layouts.app')

@section('title', 'Detail '.$product->name.' - Nivora')

@section('content')
    @php
        $productImage = null;
        if ($product->image) {
            if (\Illuminate\Support\Str::startsWith($product->image, ['http://', 'https://'])) {
                $productImage = $product->image;
            } elseif (\Illuminate\Support\Str::startsWith($product->image, '/')) {
                $productImage = $product->image;
            } else {
                $imageDisk = \Illuminate\Support\Facades\Storage::disk($product->image_disk ?: 'public');
                if ($imageDisk->exists($product->image)) {
                    $productImage = 'data:'.($imageDisk->mimeType($product->image) ?: 'application/octet-stream').';base64,'.base64_encode($imageDisk->get($product->image));
                }
            }
        }
        $categoryName = $product->category?->name ?? 'Produk lokal';
        $stockByLocation = $product->inventories
            ->filter(fn ($inventory) => $inventory->outlet?->status === 'active')
            ->map(fn ($inventory): array => [
                'name' => $inventory->outlet?->locationName() ?? 'Toko',
                'address' => $inventory->outlet?->address,
                'stock' => max(0, (int) $inventory->stock - (int) $inventory->reserved_stock),
            ])
            ->values();
        $totalStock = $stockByLocation->sum('stock');
    @endphp

    <section class="public-product-detail" aria-labelledby="public-product-name">
        <a href="{{ route('explore') }}" class="public-detail-back"><span aria-hidden="true">←</span> Kembali ke Explore</a>

        <article class="public-product-detail-card mt-5 overflow-hidden rounded-[28px] border bg-white">
            <div class="grid md:grid-cols-[minmax(0,1.02fr)_minmax(0,.98fr)]">
                <div class="public-product-detail-photo">
                    @if ($productImage)
                        <img src="{{ $productImage }}" alt="Foto {{ $product->name }}" loading="eager" fetchpriority="high" decoding="async" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden')">
                        <div class="public-product-photo-fallback hidden"><x-public-category-icon :name="$categoryName" :icon="$product->category?->icon" :icon-url="$product->category?->icon_url" /><strong>{{ $categoryName }}</strong><small>Foto produk tidak dapat dimuat</small></div>
                    @else
                        <div class="public-product-photo-fallback"><x-public-category-icon :name="$categoryName" :icon="$product->category?->icon" :icon-url="$product->category?->icon_url" /><strong>{{ $categoryName }}</strong><small>Foto produk belum tersedia</small></div>
                    @endif
                    <span class="public-photo-label">{{ $productImage ? 'Foto produk' : 'Ikon kategori' }}</span>
                </div>

                <div class="flex min-w-0 flex-col p-5 sm:p-7 lg:p-9">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="public-product-category">{{ $categoryName }}</span>
                        <span class="public-product-state {{ $totalStock > 0 ? 'is-available' : 'is-empty' }}"><i></i>{{ $totalStock > 0 ? 'Tersedia' : 'Stok habis' }}</span>
                    </div>
                    <h1 id="public-product-name" class="mt-4 text-3xl font-semibold leading-tight tracking-tight text-[#1f2544] sm:text-4xl">{{ $product->name }}</h1>
                    <p class="mt-3 text-sm leading-6 text-[#68728e]">{{ $product->description ?: 'Produk pilihan dari bisnis lokal.' }}</p>

                    <div class="public-product-price-block mt-6">
                        <span>Harga produk</span>
                        <strong>Rp{{ number_format((float) $product->selling_price, 0, ',', '.') }}</strong>
                        <small>per {{ $product->unit ?: 'unit' }}</small>
                    </div>

                    <section class="mt-7" aria-labelledby="public-product-stock-heading">
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <h2 id="public-product-stock-heading" class="text-sm font-semibold text-[#283052]">Ketersediaan produk</h2>
                            <span class="text-xs text-[#7b8299]">{{ $stockByLocation->count() }} lokasi</span>
                        </div>
                        @if ($stockByLocation->isNotEmpty())
                            <div class="public-stock-list">
                                @foreach ($stockByLocation as $location)
                                    <div class="public-stock-row">
                                        <span class="public-stock-pin" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2"/></svg></span>
                                        <span class="public-stock-location"><strong>{{ $location['name'] }}</strong><small>{{ $location['address'] ?: 'Alamat belum tersedia' }}</small></span>
                                        <span class="public-stock-availability {{ $location['stock'] > 0 ? 'is-available' : 'is-empty' }}"><i></i>{{ number_format($location['stock'], 0, ',', '.') }} tersedia</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="public-stock-empty">Stok belum tersedia.</p>
                        @endif
                    </section>

                    <a href="{{ route('business.show', ['business' => $product->business_id]) }}" class="public-product-store-link mt-6">
                        <span class="public-store-link-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 4l9 6.5M5 9.5V20h14V9.5M9 20v-6h6v6"/></svg></span>
                        <span><small>Dijual oleh</small><strong>{{ $product->business?->name ?? 'Toko lokal' }}</strong><em>{{ $product->business?->address ?: 'Lihat profil dan produk toko' }}</em></span>
                        <span class="public-store-link-arrow" aria-hidden="true">→</span>
                    </a>
                </div>
            </div>
        </article>
    </section>
@endsection
