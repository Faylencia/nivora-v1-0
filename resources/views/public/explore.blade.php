@extends('layouts.app')

@section('title', 'Explore Bisnis Lokal - Nivora')

@section('content')
    <section class="public-directory" aria-labelledby="explore-title">
        <header class="public-directory-hero">
            <div class="public-directory-copy">
                <p class="ni-section-label">EXPLORE NIVORA</p>
                <h1 id="explore-title">Temukan UMKM favoritmu.</h1>
                <p class="public-directory-intro">Jelajahi profil bisnis lokal, lihat pilihan produknya, dan temukan toko yang ingin kamu kenal lebih dekat.</p>
                <div class="public-directory-highlights">
                    <span><strong>{{ number_format($businesses->total(), 0, ',', '.') }}</strong> bisnis aktif</span>
                    <a href="{{ route('home') }}#categories">Lihat kategori <span aria-hidden="true">↗</span></a>
                </div>
            </div>

            <form action="{{ route('explore') }}" method="GET" class="public-directory-search" role="search">
                <label for="business-search" class="sr-only">Cari bisnis lokal</label>
                <x-public-icon name="search" class="public-directory-search-icon" />
                <input id="business-search" name="search" type="search" value="{{ request('search') }}" placeholder="Cari nama toko, kategori, atau lokasi" />
                <input type="hidden" name="radius" value="{{ $radiusMeters }}" />
                @if ($selectedCategory !== '')
                    <input type="hidden" name="category" value="{{ $selectedCategory }}" />
                @endif
                @if (request()->filled('search'))
                    <a href="{{ route('explore') }}" class="public-search-clear" aria-label="Hapus pencarian">×</a>
                @endif
                <button type="submit">Cari <span aria-hidden="true">→</span></button>
            </form>
        </header>

        <section class="public-nearby-panel" data-nearby-explorer data-user-latitude="{{ $userLatitude ?? '' }}" data-user-longitude="{{ $userLongitude ?? '' }}" data-radius-meters="{{ $radiusMeters }}" aria-labelledby="nearby-title">
            <div class="public-nearby-heading" data-public-animate>
                <div class="public-nearby-copy">
                    <p class="ni-section-label">SEKITAR LOKASI ANDA</p>
                    <h2 id="nearby-title">Temukan toko di dekatmu.</h2>
                    <p>Peta menampilkan toko yang sudah memiliki titik lokasi. Aktifkan lokasi Anda untuk menghitung jarak dan menyaring radius.</p>
                </div>

                <form action="{{ route('explore.location') }}" method="POST" data-nearby-filter-form data-explore-url="{{ route('explore') }}" class="public-nearby-controls">
                    @csrf
                    @if (request()->filled('search'))
                        <input type="hidden" name="search" value="{{ request('search') }}" />
                    @endif
                    <input type="hidden" name="latitude" value="{{ $userLatitude ?? '' }}" />
                    <input type="hidden" name="longitude" value="{{ $userLongitude ?? '' }}" />
                    <label for="nearby-radius">Radius</label>
                    <select id="nearby-radius" name="radius" aria-label="Pilih radius toko terdekat">
                        @foreach ([100 => '100 m', 500 => '500 m', 1000 => '1 km', 5000 => '5 km'] as $radiusOption => $radiusLabel)
                            <option value="{{ $radiusOption }}" @selected($radiusMeters === $radiusOption)>{{ $radiusLabel }}</option>
                        @endforeach
                    </select>
                    <label for="nearby-category">Cari jenis toko</label>
                    <input id="nearby-category" class="public-nearby-category-input" name="category" type="search" value="{{ $selectedCategory }}" placeholder="Contoh: Cafe" list="nearby-store-categories" data-nearby-category aria-label="Cari jenis toko di sekitar" />
                    <datalist id="nearby-store-categories">
                        @foreach ($storeCategories as $storeCategory)
                            <option value="{{ $storeCategory }}"></option>
                        @endforeach
                    </datalist>
                    <button type="button" data-nearby-locate class="public-nearby-locate">
                        <x-public-icon name="map-pin" />
                        Gunakan lokasi saya
                    </button>
                    @if ($hasUserLocation)
                        <button type="submit" formaction="{{ route('explore.location.clear') }}" formmethod="post" class="public-nearby-clear">Hapus lokasi</button>
                    @endif
                </form>
            </div>

            <p data-nearby-message class="public-nearby-message" role="status" aria-live="polite">
                @if ($hasUserLocation)
                    Menampilkan toko dalam radius {{ $radiusMeters < 1000 ? $radiusMeters.' m' : number_format($radiusMeters / 1000, 0, ',', '.').' km' }} dari lokasi Anda.
                @else
                    Izinkan akses lokasi untuk melihat jarak dan menyaring toko terdekat.
                @endif
            </p>
            <div id="nearby-map" data-nearby-map class="public-nearby-map" aria-label="Peta lokasi toko terdekat"></div>
            <script type="application/json" data-nearby-map-points>@json($nearbyMapPoints)</script>
            <div class="public-nearby-map-legend">
                <span><i class="public-nearby-legend-store"></i> Lokasi toko</span>
                @if ($hasUserLocation)
                    <span><i class="public-nearby-legend-user"></i> Lokasi Anda</span>
                    <span>Lingkaran menunjukkan radius pencarian</span>
                @endif
                <span>Peta © OpenStreetMap</span>
            </div>
        </section>

        <div class="public-directory-results">
            <div class="public-directory-results-heading" data-public-animate>
                <div>
                    <p class="ni-section-label">BISNIS LOKAL</p>
                    <h2>{{ request()->filled('search') ? 'Hasil pencarian' : 'Jelajahi toko' }}</h2>
                </div>
                <span class="public-results-count">
                    {{ number_format($businesses->total(), 0, ',', '.') }} hasil
                    @if ($selectedCategory !== '')
                        · {{ $selectedCategory }}
                    @endif
                    @if ($hasUserLocation)
                        · radius {{ $radiusMeters < 1000 ? $radiusMeters.' m' : number_format($radiusMeters / 1000, 0, ',', '.').' km' }}
                    @endif
                </span>
            </div>

            @if ($businesses->isEmpty())
                <div class="public-empty-state">
                    <span class="public-empty-icon" aria-hidden="true"><x-public-icon name="search-alt-2" /></span>
                    <h2>{{ $hasUserLocation ? 'Belum ada toko dalam radius ini.' : (request()->filled('search') ? 'Belum ada bisnis yang cocok.' : 'Belum ada bisnis untuk ditampilkan.') }}</h2>
                    <p>{{ $hasUserLocation ? 'Coba perluas radius pencarian atau pilih lokasi lainnya.' : (request()->filled('search') ? 'Coba kata pencarian yang lebih umum atau periksa ejaannya.' : 'Bisnis lokal akan muncul di sini setelah tersedia.') }}</p>
                    @if (request()->filled('search'))
                        <a href="{{ route('explore') }}" class="public-secondary-button">Hapus pencarian</a>
                    @endif
                </div>
            @else
                <div class="public-business-grid">
                    @foreach ($businesses as $business)
                        @php($businessLogo = $business->logo ? (\Illuminate\Support\Str::startsWith($business->logo, ['http://', 'https://', '/']) ? $business->logo : '/storage/'.ltrim($business->logo, '/')) : null)
                        <article class="public-business-card" data-public-animate data-explore-business-id="{{ $business->id }}">
                            <div class="public-business-cover">
                                <span class="public-cover-orbit public-cover-orbit-one" aria-hidden="true"></span>
                                <span class="public-cover-orbit public-cover-orbit-two" aria-hidden="true"></span>
                                <span class="public-business-type">{{ $business->business_type ?: 'Bisnis lokal' }}</span>
                                <span class="public-business-logo-frame">
                                    @if ($businessLogo)
                                        <img src="{{ $businessLogo }}" alt="Logo {{ $business->name }}" loading="lazy" onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden')">
                                        <x-public-icon name="store-alt" class="hidden" />
                                    @else
                                        <x-public-icon name="store-alt" />
                                    @endif
                                </span>
                            </div>
                            <div class="public-business-body">
                                <div class="public-business-title-row">
                                    <div class="min-w-0">
                                        <h2><a href="{{ route('business.show', ['business' => $business->id]) }}">{{ $business->name }}</a></h2>
                                        <p class="public-business-location"><x-public-icon name="map-pin" /><span>{{ $business->address ?: 'Alamat belum dicantumkan' }}</span></p>
                                        @if ($business->latitude !== null && $business->longitude !== null)
                                            <a href="#nearby-map" class="public-business-distance" data-nearby-focus="{{ $business->id }}">
                                                <x-public-icon name="map-pin" />
                                                @if ($hasUserLocation && isset($business->distance_meters))
                                                    <strong>{{ $business->distance_meters < 1000 ? number_format($business->distance_meters, 0, ',', '.').' m' : number_format($business->distance_meters / 1000, 1, ',', '.').' km' }}</strong> dari Anda
                                                @else
                                                    Lihat lokasi toko di peta
                                                @endif
                                            </a>
                                        @endif
                                    </div>
                                    <span class="public-business-arrow" aria-hidden="true">↗</span>
                                </div>
                                <div class="public-business-card-footer">
                                    <span><i aria-hidden="true"></i>{{ number_format($business->active_products_count, 0, ',', '.') }} produk aktif</span>
                                    <a href="{{ route('business.show', ['business' => $business->id]) }}">Lihat bisnis <span aria-hidden="true">→</span></a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="public-directory-pagination">{{ $businesses->links() }}</div>
            @endif
        </div>
    </section>
@endsection
