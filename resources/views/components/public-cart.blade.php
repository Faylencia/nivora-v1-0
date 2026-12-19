<div data-public-cart>
    <button type="button" data-cart-trigger class="public-cart-fab" aria-controls="public-cart-drawer" aria-expanded="false" aria-label="Buka keranjang belanja" title="Keranjang belanja">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.5L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
        <span class="public-cart-badge" data-cart-count hidden>0</span>
    </button>

    <div class="public-cart-overlay" data-cart-overlay></div>

    <aside id="public-cart-drawer" class="public-cart-drawer" data-cart-drawer role="dialog" aria-modal="true" aria-labelledby="public-cart-title" aria-hidden="true" inert>
        <header class="public-cart-header">
            <div class="public-cart-heading">
                <span class="public-cart-heading-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.5L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                </span>
                <div>
                    <p class="ni-section-label">KERANJANG BELANJA</p>
                    <h2 id="public-cart-title">Produk pilihanmu</h2>
                    <p class="public-cart-count-line" data-cart-count-line>Belum ada produk</p>
                </div>
            </div>
            <button type="button" data-cart-close class="public-cart-close" aria-label="Tutup keranjang" title="Tutup keranjang">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </header>

        <div class="public-cart-body" data-cart-body>
            <div class="public-cart-empty" data-cart-empty>
                <span class="public-cart-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.5L21 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                </span>
                <h3>Keranjangmu masih kosong</h3>
                <p>Tambahkan produk lokal favoritmu agar mudah ditemukan dan dipesan nanti.</p>
                <a href="{{ route('explore') }}" class="public-cart-empty-link">Jelajahi produk <span aria-hidden="true">→</span></a>
            </div>
            <div class="public-cart-items" data-cart-items hidden></div>
        </div>

        <footer class="public-cart-footer" data-cart-footer hidden>
            <div class="public-cart-total-row">
                <span>Total belanja</span>
                <strong data-cart-subtotal>Rp0</strong>
            </div>
            <p class="public-cart-footnote">Total akhir dan ketersediaan produk akan dikonfirmasi oleh toko saat transaksi.</p>
            <div class="public-cart-footer-actions">
                <button type="button" data-cart-clear class="public-cart-clear-button">Kosongkan</button>
                <button type="button" data-cart-continue class="public-cart-continue-button">Lanjut belanja</button>
            </div>
        </footer>
    </aside>
</div>
