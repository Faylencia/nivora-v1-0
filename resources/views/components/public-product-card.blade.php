@props(['product'])

@php
    $productImage = $product->image
        ? (\Illuminate\Support\Str::startsWith($product->image, ['http://', 'https://', '/'])
            ? $product->image
            : (config('filesystems.disks.'.$product->image_disk.'.driver', 'local') === 'local'
                ? '/storage/'.ltrim($product->image, '/')
                : \Illuminate\Support\Facades\Storage::disk($product->image_disk ?: 'public')->url($product->image)))
        : null;
@endphp

<article @class(['public-product-card public-product-animate group overflow-hidden rounded-[22px] border border-[#e7ebff] bg-white shadow-[0_12px_32px_rgba(31,37,68,.045)] transition duration-300 hover:-translate-y-1 hover:border-[#c5d0ff] hover:shadow-[0_20px_42px_rgba(31,37,68,.1)]', 'is-media-loading' => $productImage])>
    <div class="public-product-photo-frame relative aspect-square overflow-hidden">
        <a href="{{ route('product.show', ['product' => $product->id]) }}" class="public-product-photo-stage relative block h-full overflow-hidden rounded-[22px]" aria-label="Lihat {{ $product->name }}">
            @if ($productImage)
                <img data-progressive-src="{{ $productImage }}" alt="Foto {{ $product->name }}" loading="lazy" fetchpriority="low" decoding="async" class="nivora-image-loading h-full w-full object-cover p-0 transition duration-500 group-hover:scale-[1.025]" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden')">
                <div class="public-product-placeholder hidden h-full w-full items-center justify-center text-[#687EFF]"><x-public-category-icon :name="$product->category?->name ?? 'Produk lokal'" :icon="$product->category?->icon" :icon-url="$product->category?->icon_url" /></div>
            @else
                <div class="public-product-placeholder flex h-full w-full items-center justify-center text-[#687EFF]"><x-public-category-icon :name="$product->category?->name ?? 'Produk lokal'" :icon="$product->category?->icon" :icon-url="$product->category?->icon_url" /></div>
            @endif
        </a>
    </div>
    <div class="public-product-card-body p-4">
        <a href="{{ route('product.show', ['product' => $product->id]) }}" class="block min-w-0" aria-label="Detail {{ $product->name }}">
            <h3 class="truncate text-sm font-semibold text-[#20284a] transition group-hover:text-[#536dfe]">{{ $product->name }}</h3>
            <p class="public-product-description mt-1 line-clamp-2 min-h-9 text-xs text-[#7b8299]">{{ $product->description ?: ($product->business?->name ?? 'Produk pilihan dari bisnis lokal.') }}</p>
        </a>
        <div class="public-product-proof-row" aria-label="Informasi rating dan penjualan">
            <span class="public-product-rating" aria-label="Belum ada rating">
                <span aria-hidden="true">☆☆☆☆☆</span>
                <small>Belum ada rating</small>
            </span>
            <span class="public-product-sold">
                <strong>{{ number_format((int) ($product->completed_sold_quantity ?? 0), 0, ',', '.') }}</strong> terjual
            </span>
        </div>
        <div class="mt-3 flex items-center justify-between gap-2">
            <strong class="truncate text-sm font-bold text-[#25345d]">Rp{{ number_format((float) $product->selling_price, 0, ',', '.') }}</strong>
            <button type="button" data-cart-add data-product-id="{{ $product->id }}" data-product-name="{{ $product->name }}" data-product-price="{{ $product->selling_price }}" data-product-image="{{ $productImage ?? '' }}" aria-label="Masukkan {{ $product->name }} ke keranjang" class="public-product-cart-button inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#f20d2d] text-white shadow-sm transition hover:bg-[#d90021] focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-red-200">
                <svg viewBox="0 0 24 24" class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.5L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
            </button>
        </div>
        <span class="public-product-card-watermark" aria-hidden="true">N</span>
    </div>
</article>
