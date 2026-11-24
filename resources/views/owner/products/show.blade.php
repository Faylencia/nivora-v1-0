@extends('layouts.owner')

@section('title', 'Detail Produk - Nivora')

@section('content')
    <div class="product-crud-surface space-y-6" data-product-detail="{{ $product->id }}">
        <x-page-header eyebrow="OWNER / PRODUK" title="Detail produk" description="Kelola foto, harga, dan stok produk toko Anda.">
            <a href="{{ route('owner.products.index') }}" data-go-back class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-[#e7ebff] bg-white px-4 text-sm font-medium text-[#5e647f]"><span aria-hidden="true">←</span> Kembali ke produk</a>
            <a href="{{ route('owner.products.index', ['edit' => $product]) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-[#687EFF] px-4 text-sm font-semibold text-white">Edit produk</a>
        </x-page-header>
        <div data-entity-loading class="ni-panel p-8 text-center text-sm text-[#5e647f]">Memuat detail produk…</div>
        <div data-product-content class="hidden space-y-5">
            <section class="owner-product-detail-grid product-detail-combined-card">
                <div class="owner-product-gallery product-detail-gallery-card">
                    <div data-product-photo-frame class="owner-product-photo-frame">
                        <img data-product-photo alt="Foto produk" class="hidden">
                        <span data-product-photo-empty class="owner-product-photo-fallback"><svg data-product-category-icon viewBox="0 0 24 24" aria-hidden="true"><path d="m4 7 8-4 8 4v10l-8 4-8-4V7Z"/><path d="m4 7 8 4 8-4M12 11v10"/></svg><img data-product-category-icon-image alt="" class="hidden"></span>
                        <span data-product-photo-label class="owner-product-photo-badge">Foto produk</span>
                    </div>
                    <div data-product-photo-thumbnails class="owner-product-thumbnails"></div>
                </div>
                <div class="owner-product-information product-detail-info-card">
                    <div class="flex flex-wrap items-center gap-2">
                        <span data-product-status class="owner-product-status"></span>
                    </div>
                    <h1 data-product-name class="owner-product-title"></h1>
                    <div data-product-category-list class="flex flex-wrap gap-2" aria-label="Kategori produk"></div>
                    <div class="product-detail-rating" aria-label="Belum ada rating produk"><span aria-hidden="true">☆☆☆☆☆</span><small>Belum ada rating</small></div>
                    <div class="product-detail-v2-sold"><strong data-product-sold>0</strong> terjual</div>
                    <p data-product-description class="owner-product-description"></p>
                    <div class="owner-product-price"><span>Harga jual</span><strong data-product-selling-price>—</strong><small data-product-unit></small></div>
                    <button type="button" data-owner-cart-add data-cart-add class="product-detail-v2-cart-button">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.2 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.5L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                        Tambah ke keranjang
                    </button>
                    <dl class="owner-product-meta">
                        <div><dt>SKU</dt><dd data-product-sku>—</dd></div>
                        <div><dt>Barcode</dt><dd data-product-barcode>—</dd></div>
                    </dl>
                    <div class="owner-product-cost"><span>Harga modal</span><strong data-product-purchase-price>—</strong></div>
                </div>
            </section>
            <section class="ni-panel p-5 sm:p-7"><h2 class="font-semibold text-[#1f2544]">Stok toko</h2><div data-product-inventories class="mt-4 space-y-2"></div></section>
        </div>
    </div>
@endsection
