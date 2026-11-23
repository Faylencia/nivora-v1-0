<footer class="public-site-footer" aria-label="Informasi dan navigasi Nivora">
    <div class="public-footer-inner">
        <div class="public-footer-brand">
            <a href="{{ route('home') }}" class="public-brand" aria-label="Nivora home">
                <span class="public-brand-mark" aria-hidden="true">N</span>
                <span class="public-brand-name">NIVORA</span>
            </a>
            <span class="public-footer-eyebrow">PLATFORM BISNIS LOKAL</span>
            <p class="public-footer-brand-heading">Mendorong bisnis lokal tumbuh dan dikenal lebih luas.</p>
            <span class="public-footer-note">Temukan toko, kenali produknya, dan dukung usaha lokal Indonesia melalui satu platform.</span>
            <a href="{{ route('register') }}" class="public-footer-join-link">Daftarkan bisnis <span aria-hidden="true">↗</span></a>
        </div>

        <nav class="public-footer-column" aria-label="Jelajahi Nivora">
            <h2>JELAJAHI</h2>
            <a href="{{ route('explore') }}">Explore bisnis</a>
            <a href="{{ route('home') }}#categories">Kategori produk</a>
            <a href="{{ route('home') }}#recommendations">Produk pilihan</a>
        </nav>

        <nav class="public-footer-column" aria-label="Tentang Nivora">
            <h2>TENTANG NIVORA</h2>
            <a href="{{ route('home') }}#about">Tentang kami</a>
            <a href="{{ route('register') }}">Untuk pelaku usaha</a>
        </nav>

        <nav class="public-footer-column" aria-label="Akun Nivora">
            <h2>AKUN</h2>
            <a href="{{ route('login') }}">Masuk</a>
            <a href="{{ route('register') }}">Daftar member</a>
        </nav>
    </div>

    <div class="public-footer-bottom">
        <p>© {{ now()->year }} Nivora. Hak cipta dilindungi.</p>
        <span class="public-footer-bottom-note">Dibangun untuk mendukung pertumbuhan bisnis lokal Indonesia.</span>
        <a href="{{ route('home') }}">Kembali ke beranda <span aria-hidden="true">↑</span></a>
    </div>
</footer>
