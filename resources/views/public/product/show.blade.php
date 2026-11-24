@extends('layouts.app')

@section('title', 'Detail '.$product->name.' - Nivora')

@section('content')
    @php
        $categoryName = $product->category?->name ?? 'Produk lokal';
        $categoryNames = $product->categories->pluck('name')->filter()->values();
        $imageDiskName = $product->image_disk ?: 'public';
        $imageDisk = \Illuminate\Support\Facades\Storage::disk($imageDiskName);
        $resolveProductImage = function (?string $path) use ($imageDisk, $imageDiskName): ?string {
            if (! $path) {
                return null;
            }
            if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://', '/'])) {
                return $path;
            }
            if ($imageDisk->exists($path)) {
                return 'data:'.($imageDisk->mimeType($path) ?: 'application/octet-stream').';base64,'.base64_encode($imageDisk->get($path));
            }

            return config('filesystems.disks.'.$imageDiskName.'.driver') === 'local'
                ? '/storage/'.ltrim($path, '/')
                : $imageDisk->url($path);
        };
        $productImages = collect($product->images ?: ($product->image ? [$product->image] : []))
            ->map(fn (string $path): ?string => $resolveProductImage($path))
            ->filter()
            ->unique()
            ->values();
        $productImage = $resolveProductImage($product->image) ?? $productImages->first();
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

    <section class="public-product-detail product-detail-v2" aria-labelledby="public-product-name">
        <nav class="product-detail-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Produk</a><span>/</span>
            <a href="{{ route('explore') }}">{{ $categoryNames->isNotEmpty() ? $categoryNames->join(', ') : $categoryName }}</a><span>/</span>
            <span aria-current="page">{{ $product->name }}</span>
        </nav>

        <article class="product-detail-v2-layout product-detail-combined-card">
            <div class="product-detail-v2-gallery product-detail-gallery-card" data-public-product-gallery>
                <div class="product-detail-v2-stage">
                    @if ($productImage)
                        <img data-public-gallery-main src="{{ $productImage }}" alt="Foto {{ $product->name }}" loading="eager" fetchpriority="high" decoding="async">
                    @else
                        <div class="product-detail-v2-fallback"><x-public-category-icon :name="$categoryName" :icon="$product->category?->icon" :icon-url="$product->category?->icon_url" /><span>Foto produk belum tersedia</span></div>
                    @endif
                    <span class="product-detail-v2-photo-tag">{{ $categoryName }}</span>
                </div>
                @if ($productImages->count() > 1)
                    <div class="product-detail-v2-thumbnails" aria-label="Foto produk">
                        @foreach ($productImages as $index => $imageUrl)
                            <button type="button" data-public-gallery-photo="{{ $imageUrl }}" aria-label="Lihat foto {{ $index + 1 }}" aria-pressed="{{ $imageUrl === $productImage ? 'true' : 'false' }}" class="product-detail-v2-thumbnail {{ $imageUrl === $productImage ? 'is-selected' : '' }}"><img src="{{ $imageUrl }}" alt=""></button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="product-detail-v2-information product-detail-info-card">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="public-product-state {{ $totalStock > 0 ? 'is-available' : 'is-empty' }}"><i></i>{{ $totalStock > 0 ? 'Tersedia' : 'Stok habis' }}</span>
                </div>
                <h1 id="public-product-name" class="product-detail-v2-title">{{ $product->name }}</h1>
                @if ($categoryNames->isNotEmpty())
                    <div class="mt-2 flex flex-wrap gap-2" aria-label="Kategori produk">
                        @foreach ($product->categories as $category)
                            <span class="rounded-full border border-[#dce5fb] bg-[#f1f5ff] px-3 py-1 text-xs font-medium text-[#5265d8]">{{ $category->name }}</span>
                        @endforeach
                    </div>
                @endif
                <div class="product-detail-rating" aria-label="Belum ada rating produk"><span aria-hidden="true">☆☆☆☆☆</span><small>Belum ada rating</small></div>
                <div class="product-detail-v2-sold"><strong>{{ number_format((int) ($product->completed_sold_quantity ?? 0), 0, ',', '.') }}</strong> terjual</div>
                @if (filled($product->description))
                    <p class="product-detail-v2-description">{{ $product->description }}</p>
                @endif

                <div class="product-detail-v2-price">
                    <strong>Rp{{ number_format((float) $product->selling_price, 0, ',', '.') }}</strong>
                    <span>/ {{ $product->unit ?: 'unit' }}</span>
                </div>

                <button type="button" data-cart-add data-product-id="{{ $product->id }}" data-product-name="{{ $product->name }}" data-product-price="{{ $product->selling_price }}" data-product-image="{{ $productImage ?? '' }}" @disabled($totalStock < 1) class="product-detail-v2-cart-button disabled:cursor-not-allowed disabled:opacity-50">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.2 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.5L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                    {{ $totalStock > 0 ? 'Tambah ke keranjang' : 'Stok sedang habis' }}
                </button>

                <section class="product-detail-v2-stock" aria-labelledby="public-product-stock-heading">
                    <div class="product-detail-v2-stock-heading"><h2 id="public-product-stock-heading">Ketersediaan toko</h2><span>{{ $stockByLocation->count() }} lokasi</span></div>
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

                <a href="{{ route('business.show', ['business' => $product->business_id]) }}" class="product-detail-v2-store">
                    <span><small>Dijual oleh</small><strong>{{ $product->business?->name ?? 'Toko lokal' }}</strong><em>{{ $product->business?->address ?: 'Lihat profil dan produk toko' }}</em></span>
                    <span aria-hidden="true">→</span>
                </a>
            </div>
        </article>
    </section>
@endsection
