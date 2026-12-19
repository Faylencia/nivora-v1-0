import { bootAuthForms, moveMemberPublicBrand } from './auth-forms';
import { bootLivePages } from './live-pages';
import { bootPos } from './pos';
import { bootProducts, openPhotoLightbox } from './products';
import { bootPromotions } from './promotions';
import { bootCashierPromos } from './cashier-promos';
import { bootMemberPages } from './member';
import { bootStoreAdvisor } from './store-advisor';
import { getSession, guardDashboardRole } from './nivora-api';

function initializeProgressiveImageLoading() {
    document.querySelectorAll('[data-category-icon-image]').forEach((image) => {
        const showFallback = () => {
            image.classList.add('hidden');
            image.nextElementSibling?.classList.remove('hidden');
        };

        image.addEventListener('error', showFallback, { once: true });
        if (image.complete && image.naturalWidth === 0) {
            showFallback();
        }
    });

    const deferredImageQueue = [];
    const activeDeferredImages = new Set();
    const maxConcurrentDeferredImages = 2;
    let loadNextDeferredImages = () => {};

    const finishDeferredImage = (image, source, state) => {
        if (!activeDeferredImages.has(image) || image.dataset.nivoraImageSource !== source) {
            return;
        }

        image.classList.remove('nivora-image-loading');
        image.classList.toggle('nivora-image-loaded', state === 'loaded');
        image.classList.toggle('nivora-image-failed', state === 'failed');
        image.closest('.public-product-card')?.classList.remove('is-media-loading');
        activeDeferredImages.delete(image);
        window.setTimeout(loadNextDeferredImages, 120);
    };

    const startDeferredImage = (image) => {
        const source = image.dataset.progressiveSrc;
        if (!source || image.dataset.nivoraProgressiveStarted === 'true') {
            return;
        }

        image.dataset.nivoraProgressiveStarted = 'true';
        image.dataset.nivoraImageSource = source;
        image.loading = 'eager';
        image.fetchPriority = 'low';
        image.decoding = 'async';
        image.classList.add('nivora-image-loading');
        activeDeferredImages.add(image);

        image.addEventListener('load', () => {
            const decoded = typeof image.decode === 'function' ? image.decode() : Promise.resolve();
            Promise.resolve(decoded).catch(() => {}).finally(() => finishDeferredImage(image, source, 'loaded'));
        }, { once: true });
        image.addEventListener('error', () => finishDeferredImage(image, source, 'failed'), { once: true });
        image.src = source;

        if (image.complete) {
            finishDeferredImage(image, source, image.naturalWidth > 0 ? 'loaded' : 'failed');
        }
    };

    loadNextDeferredImages = () => {
        while (activeDeferredImages.size < maxConcurrentDeferredImages && deferredImageQueue.length > 0) {
            startDeferredImage(deferredImageQueue.shift());
        }
    };

    const deferredImageObserver = 'IntersectionObserver' in window
        ? new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                deferredImageObserver.unobserve(entry.target);
                deferredImageQueue.push(entry.target);
            });
            loadNextDeferredImages();
        }, { rootMargin: '420px 0px', threshold: 0.01 })
        : null;

    const queueDeferredImage = (image) => {
        if (image.dataset.nivoraProgressiveQueued === 'true') {
            return;
        }

        image.dataset.nivoraProgressiveQueued = 'true';
        image.closest('.public-product-card')?.classList.add('is-media-loading');
        image.classList.add('nivora-image-loading');

        if (deferredImageObserver) {
            deferredImageObserver.observe(image);
            return;
        }

        deferredImageQueue.push(image);
        loadNextDeferredImages();
    };

    const prepareImage = (image) => {
        if (image.dataset.progressiveSrc) {
            queueDeferredImage(image);
            return;
        }

        const source = image.currentSrc || image.getAttribute('src') || image.getAttribute('srcset');
        if (!source || image.dataset.nivoraImageSource === source) {
            return;
        }

        image.dataset.nivoraImageSource = source;
        if (!image.hasAttribute('loading') && image.getAttribute('fetchpriority') !== 'high') {
            image.loading = 'lazy';
        }
        image.decoding = 'async';
        if (!image.hasAttribute('fetchpriority') && image.loading === 'lazy') {
            image.fetchPriority = 'low';
        }

        const skeletonCard = image.closest('.public-product-card');
        skeletonCard?.classList.add('is-media-loading');
        image.classList.add('nivora-image-loading');
        image.classList.remove('nivora-image-loaded', 'nivora-image-failed');

        const settle = (state) => {
            if (image.dataset.nivoraImageSource !== source) {
                return;
            }

            image.classList.remove('nivora-image-loading');
            image.classList.toggle('nivora-image-loaded', state === 'loaded');
            image.classList.toggle('nivora-image-failed', state === 'failed');
            skeletonCard?.classList.remove('is-media-loading');
        };

        const markLoaded = () => {
            const decoded = typeof image.decode === 'function' ? image.decode() : Promise.resolve();
            Promise.resolve(decoded).catch(() => {}).finally(() => settle('loaded'));
        };

        image.addEventListener('load', markLoaded, { once: true });
        image.addEventListener('error', () => settle('failed'), { once: true });

        if (image.complete) {
            if (image.naturalWidth > 0) {
                markLoaded();
            } else {
                settle('failed');
            }
        }
    };

    const prepareImages = (node) => {
        if (node instanceof HTMLImageElement) {
            prepareImage(node);
        }
        node.querySelectorAll?.('img').forEach(prepareImage);
    };

    prepareImages(document);

    const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            if (mutation.type === 'attributes' && mutation.target instanceof HTMLImageElement) {
                prepareImage(mutation.target);
                return;
            }

            mutation.addedNodes.forEach(prepareImages);
        });
    });

    observer.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['src', 'srcset'],
        childList: true,
        subtree: true,
    });
}

function initializeThemePreference() {
    const root = document.documentElement;
    const options = document.querySelectorAll('[data-theme-option]');
    const systemPreference = window.matchMedia('(prefers-color-scheme: dark)');
    let preference = root.dataset.themePreference || 'light';

    const applyPreference = (nextPreference, persist = true) => {
        preference = nextPreference;
        const isDark = preference === 'system' ? systemPreference.matches : preference === 'dark';
        root.dataset.theme = isDark ? 'dark' : 'light';
        root.dataset.themePreference = preference;

        if (persist) {
            try {
                window.localStorage.setItem('nivora.theme', preference);
            } catch {
                // The selected theme still applies for this page when storage is unavailable.
            }
        }

        options.forEach((option) => {
            const selected = option.dataset.themeOption === preference;
            option.setAttribute('aria-pressed', String(selected));
            option.classList.toggle('is-selected', selected);
        });

        const description = document.querySelector('[data-theme-description]');
        if (description) {
            description.textContent = preference === 'system'
                ? `Mengikuti tampilan perangkat (${isDark ? 'gelap' : 'terang'}).`
                : `Tampilan ${isDark ? 'gelap' : 'terang'} aktif di situs ini.`;
        }
    };

    options.forEach((option) => {
        option.addEventListener('click', () => applyPreference(option.dataset.themeOption));
    });

    systemPreference.addEventListener('change', () => {
        if (preference === 'system') {
            applyPreference('system', false);
        }
    });

    applyPreference(preference, false);
}

function initializePublicAnimations() {
    if (!document.body.hasAttribute('data-public-layout')
        || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const animatedElements = document.querySelectorAll('[data-public-animate], .public-product-animate');
    if (!animatedElements.length || !('IntersectionObserver' in window)) {
        return;
    }

    document.documentElement.classList.add('public-motion-ready');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -36px 0px' });

    animatedElements.forEach((element) => observer.observe(element));
}

function initializePublicHeroCarousel() {
    const carousel = document.querySelector('[data-public-hero-carousel]');
    const image = carousel?.querySelector('[data-public-hero-image]');

    if (!carousel || !image) {
        return;
    }

    const imageSources = (carousel.dataset.heroImages || '').split('|').filter(Boolean);
    const imageLabels = (carousel.dataset.heroLabels || '').split('|');

    if (imageSources.length < 2) {
        return;
    }

    imageSources.slice(1).forEach((source) => {
        const preloadImage = new Image();
        preloadImage.src = source;
    });

    const label = carousel.querySelector('[data-public-hero-label]');
    const indicators = document.createElement('div');
    indicators.className = 'public-hero-indicators';
    indicators.setAttribute('aria-label', 'Pilih foto banner');
    indicators.setAttribute('role', 'group');
    let activeIndex = 0;
    let timer = null;

    const showSlide = (index) => {
        activeIndex = index;
        image.classList.add('is-switching');
        indicators.querySelectorAll('button').forEach((indicator, indicatorIndex) => {
            indicator.classList.toggle('is-active', indicatorIndex === activeIndex);
            indicator.setAttribute('aria-pressed', String(indicatorIndex === activeIndex));
        });

        window.setTimeout(() => {
            image.alt = imageLabels[activeIndex] || 'Pilihan produk bisnis lokal';

            if (label) {
                label.textContent = imageLabels[activeIndex] || 'Pilihan lokal';
            }

            image.src = imageSources[activeIndex];
            Promise.resolve()
                .then(() => (typeof image.decode === 'function' ? image.decode() : undefined))
                .catch(() => {})
                .finally(() => image.classList.remove('is-switching'));
        }, 260);
    };

    imageSources.forEach((source, index) => {
        const indicator = document.createElement('button');
        indicator.type = 'button';
        indicator.className = `public-hero-indicator${index === 0 ? ' is-active' : ''}`;
        indicator.setAttribute('aria-label', `Tampilkan foto ${imageLabels[index] || `pilihan ${index + 1}`}`);
        indicator.setAttribute('aria-pressed', String(index === 0));
        indicator.addEventListener('click', () => showSlide(index));
        indicators.append(indicator);
    });
    carousel.append(indicators);

    const advanceSlide = () => showSlide((activeIndex + 1) % imageSources.length);

    const startCarousel = () => {
        if (!timer) {
            timer = window.setInterval(advanceSlide, 3000);
        }
    };

    const stopCarousel = () => {
        window.clearInterval(timer);
        timer = null;
    };

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopCarousel();
        } else {
            startCarousel();
        }
    });

    startCarousel();
}

function initializePublicCart() {
    const storageKey = 'nivora.cart';
    const drawer = document.querySelector('[data-cart-drawer]');
    const overlay = document.querySelector('[data-cart-overlay]');
    const triggers = Array.from(document.querySelectorAll('[data-cart-trigger]'));
    const itemsContainer = drawer?.querySelector('[data-cart-items]');
    const emptyState = drawer?.querySelector('[data-cart-empty]');
    const footer = drawer?.querySelector('[data-cart-footer]');
    const subtotalElement = drawer?.querySelector('[data-cart-subtotal]');
    const countLine = drawer?.querySelector('[data-cart-count-line]');

    const formatRupiah = (value) => `Rp${new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(Number(value) || 0)))}`;
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    })[character]);

    const readCart = () => {
        try {
            const storedCart = JSON.parse(window.localStorage.getItem(storageKey) || '[]');
            if (!Array.isArray(storedCart)) {
                return [];
            }

            return storedCart
                .map((item) => ({
                    id: Number(item.id),
                    name: String(item.name || 'Produk'),
                    price: Math.max(0, Number(item.price) || 0),
                    image: typeof item.image === 'string' ? item.image : '',
                    url: typeof item.url === 'string' ? item.url : '',
                    quantity: Math.min(99, Math.max(1, Number.parseInt(item.quantity, 10) || 1)),
                }))
                .filter((item) => item.id > 0);
        } catch {
            return [];
        }
    };

    let cart = readCart();
    let lastFocusedElement = null;

    const persistCart = () => {
        try {
            window.localStorage.setItem(storageKey, JSON.stringify(cart));
        } catch {
            // The cart still works for this page when browser storage is unavailable.
        }
    };

    const totalQuantity = () => cart.reduce((total, item) => total + item.quantity, 0);
    const cartSubtotal = () => cart.reduce((total, item) => total + item.price * item.quantity, 0);

    const showNotice = (message) => {
        let notice = document.querySelector('[data-cart-notice]');
        if (!notice) {
            notice = document.createElement('div');
            notice.dataset.cartNotice = '';
            notice.setAttribute('role', 'status');
            notice.setAttribute('aria-live', 'polite');
            notice.className = 'public-cart-notice';
            document.body.append(notice);
        }

        notice.textContent = message;
        notice.classList.add('is-visible');
        window.clearTimeout(notice.hideTimer);
        notice.hideTimer = window.setTimeout(() => notice.classList.remove('is-visible'), 2400);
    };

    const renderCart = () => {
        const quantity = totalQuantity();

        document.querySelectorAll('[data-cart-count]').forEach((badge) => {
            badge.textContent = String(quantity);
            badge.hidden = quantity === 0;
        });

        if (countLine) {
            countLine.textContent = quantity > 0
                ? `${quantity} produk siap ditinjau`
                : 'Belum ada produk';
        }

        if (!drawer || !itemsContainer || !emptyState || !footer) {
            return;
        }

        const isEmpty = cart.length === 0;
        emptyState.hidden = !isEmpty;
        itemsContainer.hidden = isEmpty;
        footer.hidden = isEmpty;

        if (subtotalElement) {
            subtotalElement.textContent = formatRupiah(cartSubtotal());
        }

        if (isEmpty) {
            itemsContainer.innerHTML = '';
            return;
        }

        itemsContainer.innerHTML = cart.map((item) => {
            const productUrl = item.url || `/product/${item.id}`;
            const imageMarkup = item.image
                ? `<img src="${escapeHtml(item.image)}" alt="" loading="lazy" decoding="async">`
                : `<span class="public-cart-item-placeholder" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Zm0 0v9m8-4.5-8 4.5-8-4.5"/></svg></span>`;

            return `
                <article class="public-cart-item" data-cart-item="${item.id}">
                    <a href="${escapeHtml(productUrl)}" class="public-cart-item-media" aria-label="Lihat ${escapeHtml(item.name)}">${imageMarkup}</a>
                    <div class="public-cart-item-content">
                        <div class="public-cart-item-top">
                            <div class="public-cart-item-copy">
                                <h3><a href="${escapeHtml(productUrl)}">${escapeHtml(item.name)}</a></h3>
                                <p>${formatRupiah(item.price)} / produk</p>
                            </div>
                            <button type="button" data-cart-remove="${item.id}" class="public-cart-item-remove" aria-label="Hapus ${escapeHtml(item.name)} dari keranjang" title="Hapus produk">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m-8 0 1 13h8l1-13M10 11v6m4-6v6"/></svg>
                            </button>
                        </div>
                        <div class="public-cart-item-bottom">
                            <div class="public-cart-quantity" role="group" aria-label="Jumlah ${escapeHtml(item.name)}">
                                <button type="button" data-cart-decrease="${item.id}" aria-label="Kurangi jumlah ${escapeHtml(item.name)}" ${item.quantity <= 1 ? 'disabled' : ''}>−</button>
                                <span aria-live="polite">${item.quantity}</span>
                                <button type="button" data-cart-increase="${item.id}" aria-label="Tambah jumlah ${escapeHtml(item.name)}" ${item.quantity >= 99 ? 'disabled' : ''}>+</button>
                            </div>
                            <strong class="public-cart-item-total">${formatRupiah(item.price * item.quantity)}</strong>
                        </div>
                    </div>
                </article>
            `;
        }).join('');
    };

    const bumpCartBadges = () => {
        document.querySelectorAll('[data-cart-count]').forEach((badge) => {
            if (badge.hidden) {
                return;
            }

            badge.classList.remove('is-bumping');
            void badge.offsetWidth;
            badge.classList.add('is-bumping');
            window.clearTimeout(badge.bumpTimer);
            badge.bumpTimer = window.setTimeout(() => badge.classList.remove('is-bumping'), 420);
        });
    };

    const isCartOpen = () => Boolean(drawer?.classList.contains('is-open'));

    const openCart = () => {
        if (!drawer || !overlay) {
            return;
        }

        lastFocusedElement = document.activeElement;
        drawer.classList.add('is-open');
        drawer.removeAttribute('inert');
        drawer.setAttribute('aria-hidden', 'false');
        overlay.classList.add('is-open');
        document.documentElement.classList.add('public-cart-is-open');
        triggers.forEach((trigger) => trigger.setAttribute('aria-expanded', 'true'));

        const mobileMenu = document.querySelector('[data-mobile-menu]');
        mobileMenu?.classList.add('hidden');
        document.querySelector('[data-mobile-nav-toggle]')?.setAttribute('aria-expanded', 'false');

        window.setTimeout(() => drawer.querySelector('[data-cart-close]')?.focus(), 120);
    };

    const closeCart = (restoreFocus = true) => {
        if (!drawer || !overlay) {
            return;
        }

        drawer.classList.remove('is-open');
        drawer.setAttribute('inert', '');
        drawer.setAttribute('aria-hidden', 'true');
        overlay.classList.remove('is-open');
        document.documentElement.classList.remove('public-cart-is-open');
        triggers.forEach((trigger) => trigger.setAttribute('aria-expanded', 'false'));

        if (restoreFocus && lastFocusedElement instanceof HTMLElement) {
            lastFocusedElement.focus({ preventScroll: true });
        }
    };

    const updateItemQuantity = (productId, nextQuantity) => {
        const item = cart.find((cartItem) => cartItem.id === productId);
        if (!item) {
            return;
        }

        item.quantity = Math.min(99, Math.max(1, nextQuantity));
        persistCart();
        renderCart();
    };

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-cart-add]');
        if (!button) {
            return;
        }

        const productId = Number(button.dataset.productId);
        if (!productId) {
            return;
        }

        const productName = button.dataset.productName || 'Produk';
        const existingProduct = cart.find((item) => item.id === productId);
        if (existingProduct) {
            existingProduct.name = productName;
            existingProduct.price = Math.max(0, Number(button.dataset.productPrice) || 0);
            existingProduct.image = button.dataset.productImage || existingProduct.image;
            existingProduct.quantity = Math.min(99, Number(existingProduct.quantity || 1) + 1);
        } else {
            cart.push({
                id: productId,
                name: productName,
                price: Math.max(0, Number(button.dataset.productPrice) || 0),
                image: button.dataset.productImage || '',
                url: button.dataset.productUrl || `/product/${productId}`,
                quantity: 1,
            });
        }

        persistCart();
        renderCart();
        bumpCartBadges();
        showNotice(`${productName} ditambahkan ke keranjang`);
    });

    triggers.forEach((trigger) => {
        trigger.addEventListener('click', openCart);
    });

    document.querySelectorAll('[data-cart-close], [data-cart-continue]').forEach((closeButton) => {
        closeButton.addEventListener('click', () => closeCart());
    });

    overlay?.addEventListener('click', () => closeCart());

    drawer?.addEventListener('click', (event) => {
        const increaseButton = event.target.closest('[data-cart-increase]');
        if (increaseButton) {
            const productId = Number(increaseButton.dataset.cartIncrease);
            const item = cart.find((cartItem) => cartItem.id === productId);
            if (item) {
                updateItemQuantity(productId, item.quantity + 1);
            }
            return;
        }

        const decreaseButton = event.target.closest('[data-cart-decrease]');
        if (decreaseButton) {
            const productId = Number(decreaseButton.dataset.cartDecrease);
            const item = cart.find((cartItem) => cartItem.id === productId);
            if (item) {
                updateItemQuantity(productId, item.quantity - 1);
            }
            return;
        }

        const removeButton = event.target.closest('[data-cart-remove]');
        if (removeButton) {
            const productId = Number(removeButton.dataset.cartRemove);
            cart = cart.filter((item) => item.id !== productId);
            persistCart();
            renderCart();
            return;
        }

        if (event.target.closest('[data-cart-clear]')) {
            cart = [];
            persistCart();
            renderCart();
            showNotice('Keranjang dikosongkan');
        }
    });

    drawer?.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') {
            return;
        }

        const focusableElements = Array.from(drawer.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'))
            .filter((element) => element.offsetParent !== null);

        if (focusableElements.length === 0) {
            return;
        }

        const firstElement = focusableElements[0];
        const lastElement = focusableElements[focusableElements.length - 1];
        if (event.shiftKey && document.activeElement === firstElement) {
            event.preventDefault();
            lastElement.focus();
        } else if (!event.shiftKey && document.activeElement === lastElement) {
            event.preventDefault();
            firstElement.focus();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isCartOpen()) {
            closeCart();
        }
    });

    window.addEventListener('storage', (event) => {
        if (event.key === storageKey) {
            cart = readCart();
            renderCart();
        }
    });

    renderCart();
}

function initializeProductPhotoGalleries() {
    document.querySelectorAll('[data-public-product-gallery]').forEach((gallery) => {
        const mainPhoto = gallery.querySelector('[data-public-gallery-main]');
        gallery.addEventListener('click', (event) => {
            const thumbnail = event.target.closest('[data-public-gallery-photo]');
            if (!thumbnail || !mainPhoto) {
                return;
            }

            mainPhoto.src = thumbnail.dataset.publicGalleryPhoto;
            mainPhoto.classList.remove('hidden');
            gallery.querySelectorAll('[data-public-gallery-photo]').forEach((button) => {
                const isSelected = button === thumbnail;
                button.classList.toggle('is-selected', isSelected);
                button.setAttribute('aria-pressed', String(isSelected));
            });
        });
    });
}

function initializeProductDetailPhotoPreview() {
    const detailRoots = document.querySelectorAll('[data-public-product-gallery], [data-product-detail]');
    detailRoots.forEach((root) => {
        const mainPhoto = root.querySelector('[data-public-gallery-main], [data-product-photo]');
        if (!mainPhoto) {
            return;
        }

        mainPhoto.tabIndex = 0;
        mainPhoto.classList.add('is-zoomable');
        mainPhoto.setAttribute('role', 'button');
        mainPhoto.setAttribute('aria-label', `Perbesar ${mainPhoto.alt || 'foto produk'}`);

        const showPhoto = () => {
            const source = mainPhoto.currentSrc || mainPhoto.src;
            if (source && !mainPhoto.classList.contains('hidden')) {
                const photos = Array.from(root.querySelectorAll('[data-public-gallery-photo], [data-product-photo-choice]'))
                    .map((thumbnail) => ({
                        source: thumbnail.dataset.publicGalleryPhoto || thumbnail.querySelector('img')?.currentSrc || thumbnail.querySelector('img')?.src,
                        label: mainPhoto.alt || 'Foto produk',
                    }))
                    .filter((photo) => photo.source);
                openPhotoLightbox(source, mainPhoto.alt || 'Foto produk', photos);
            }
        };

        mainPhoto.addEventListener('click', showPhoto);
        mainPhoto.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                showPhoto();
            }
        });
    });
}

function initializeCategoryProductCarousels() {
    document.querySelectorAll('[data-product-carousel].is-scrollable').forEach((carousel) => {
        let startX = 0;
        let startScrollLeft = 0;
        let isDragging = false;
        let hasDragged = false;

        carousel.addEventListener('pointerdown', (event) => {
            if (event.pointerType !== 'mouse' || event.button !== 0) {
                return;
            }

            startX = event.clientX;
            startScrollLeft = carousel.scrollLeft;
            isDragging = true;
            hasDragged = false;
            carousel.classList.add('is-dragging');
        });

        window.addEventListener('pointermove', (event) => {
            if (!isDragging) {
                return;
            }

            const distance = event.clientX - startX;
            if (Math.abs(distance) > 4) {
                hasDragged = true;
                event.preventDefault();
                carousel.scrollLeft = startScrollLeft - distance;
            }
        }, { passive: false });

        window.addEventListener('pointerup', () => {
            if (!isDragging) {
                return;
            }

            isDragging = false;
            carousel.classList.remove('is-dragging');
            window.setTimeout(() => {
                hasDragged = false;
            }, 0);
        });

        carousel.addEventListener('click', (event) => {
            if (!hasDragged) {
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();
            hasDragged = false;
        }, true);
    });
}

function initializePublicNavigation() {
    const header = document.querySelector('.public-site-header');
    if (!header) {
        return;
    }

    const updateScrollState = () => {
        header.classList.toggle('is-scrolled', window.scrollY > 12);
    };

    window.addEventListener('scroll', updateScrollState, { passive: true });
    updateScrollState();
}

document.addEventListener('DOMContentLoaded', () => {
    initializeProgressiveImageLoading();
    initializeThemePreference();
    initializePublicAnimations();
    initializePublicHeroCarousel();
    initializePublicNavigation();

    if (!guardDashboardRole()) {
        return;
    }

    const mobileToggle = document.querySelector('[data-mobile-nav-toggle]');
    const mobileMenu = document.querySelector('[data-mobile-menu]');
    const mobileClose = document.querySelector('[data-mobile-close]');
    const sidebarToggles = document.querySelectorAll('[data-sidebar-toggle]');
    const dashboardSidebarNavigation = document.querySelector('[data-dashboard-sidebar-navigation]');
    const dashboardSidebarScrollKey = 'nivora.dashboard-sidebar-scroll';
    let savedDashboardSidebarScrollPosition = 0;
    if (dashboardSidebarNavigation) {
        try {
            savedDashboardSidebarScrollPosition = Number(window.sessionStorage.getItem(dashboardSidebarScrollKey) || 0);
        } catch {
            // The sidebar still works if browser storage is unavailable.
        }

        dashboardSidebarNavigation.addEventListener('click', (event) => {
            if (!event.target.closest('a')) {
                return;
            }

            try {
                window.sessionStorage.setItem(dashboardSidebarScrollKey, String(dashboardSidebarNavigation.scrollTop));
                const roleMenuLink = event.target.closest('[data-dashboard-sidebar-role]');
                if (roleMenuLink) {
                    window.localStorage.setItem('nivora.public-sidebar-role', roleMenuLink.dataset.dashboardSidebarRole);
                }
            } catch {
                // Navigation still works if browser storage is unavailable.
            }
        });
    }
    const sidebarSession = getSession();
    const sidebarRoles = sidebarSession?.user?.roles?.map((role) => role.name) || [];
    let savedPublicSidebarRole = null;
    try {
        savedPublicSidebarRole = window.localStorage.getItem('nivora.public-sidebar-role');
    } catch {
        savedPublicSidebarRole = null;
    }
    const hasMemberAndOwnerSidebar = sidebarRoles.includes('member') && sidebarRoles.includes('owner');
    const activePublicSidebarIndex = hasMemberAndOwnerSidebar
        ? 0
        : savedPublicSidebarRole === 'member' && sidebarRoles.includes('member') ? 0 : sidebarRoles.includes('owner') ? 1 : 0;
    let memberPublicSidebar = document.querySelectorAll('[data-member-public-sidebar]')[activePublicSidebarIndex];
    let sidebarDrawer = memberPublicSidebar?.querySelector('[data-sidebar-drawer]') || document.querySelector('[data-sidebar-drawer]');
    let sidebarOverlay = memberPublicSidebar?.querySelector('[data-sidebar-overlay]') || document.querySelector('[data-sidebar-overlay]');
    const publicContent = document.querySelector('[data-public-content]');
    let memberBrandSlot = memberPublicSidebar?.querySelector('[data-member-brand-slot]');
    const publicBrandSlot = document.querySelector('[data-public-brand-slot]');
    const cashierSidebarToggles = document.querySelectorAll('[data-cashier-sidebar-toggle]');
    const isCashierDashboard = document.body.dataset.roleDashboard === 'cashier';
    const isOwnerMemberDashboard = ['owner', 'member'].includes(document.body.dataset.roleDashboard);
    const dashboardSidebarContent = document.querySelector('[data-dashboard-content]');
    let dashboardSidebarIsClosed = false;
    if (isOwnerMemberDashboard) {
        try {
            dashboardSidebarIsClosed = window.localStorage.getItem('nivora.dashboard-sidebar-closed') === 'true';
        } catch {
            dashboardSidebarIsClosed = false;
        }

        document.documentElement.classList.toggle('dashboard-sidebar-closed', dashboardSidebarIsClosed);
        sidebarDrawer?.classList.toggle('-translate-x-full', dashboardSidebarIsClosed);
        dashboardSidebarContent?.classList.toggle('lg:pl-72', !dashboardSidebarIsClosed);
        sidebarToggles.forEach((toggle) => {
            toggle.setAttribute('aria-expanded', String(!dashboardSidebarIsClosed));
            toggle.setAttribute('aria-label', dashboardSidebarIsClosed ? 'Buka sidebar' : 'Tutup sidebar');
            toggle.title = dashboardSidebarIsClosed ? 'Buka sidebar' : 'Tutup sidebar';
        });
    }
    let sidebarTransitionToken = 0;
    let memberSidebarIsClosing = false;

    document.querySelectorAll('[data-public-sidebar-role]').forEach((sidebarLink) => {
        sidebarLink.addEventListener('click', () => {
            try {
                window.localStorage.setItem('nivora.public-sidebar-role', sidebarLink.dataset.publicSidebarRole);
            } catch {
                // Navigation still works when the browser blocks local storage.
            }
        });
    });

    document.querySelectorAll('[data-public-sidebar-switch]').forEach((switchLink) => {
        switchLink.addEventListener('click', async (event) => {
            event.preventDefault();
            const nextIndex = switchLink.dataset.publicSidebarSwitch === 'owner' ? 1 : 0;
            const nextSidebar = document.querySelectorAll('[data-member-public-sidebar]')[nextIndex];

            try {
                window.localStorage.setItem('nivora.public-sidebar-role', nextIndex === 1 ? 'owner' : 'member');
            } catch {
                // Sidebar switching still works for this page when storage is unavailable.
            }

            if (!nextSidebar || nextSidebar === memberPublicSidebar) {
                return;
            }

            const currentSidebar = memberPublicSidebar;
            const sidebarIsOpen = !document.documentElement.classList.contains('member-public-sidebar-closed');
            const nextDrawer = nextSidebar.querySelector('[data-sidebar-drawer]');
            const nextBrandSlot = nextSidebar.querySelector('[data-member-brand-slot]');
            nextSidebar.classList.remove('hidden');
            nextSidebar.classList.add('member-public-sidebar-enabled');
            nextDrawer?.classList.toggle('-translate-x-full', !sidebarIsOpen);

            if (sidebarIsOpen && currentSidebar?.querySelector('[data-member-brand-slot] [data-public-brand]') && nextBrandSlot) {
                await moveMemberPublicBrand(nextBrandSlot);
            }

            currentSidebar?.classList.remove('member-public-sidebar-enabled');
            currentSidebar?.classList.add('hidden');
            memberPublicSidebar = nextSidebar;
            sidebarDrawer = nextDrawer;
            sidebarOverlay = nextSidebar.querySelector('[data-sidebar-overlay]');
            memberBrandSlot = nextBrandSlot;
            document.querySelectorAll('[data-public-sidebar-choice]').forEach((choice) => {
                const isSelected = choice.dataset.publicSidebarChoice === switchLink.dataset.publicSidebarSwitch;
                choice.classList.toggle('border-[#98E4FF]', isSelected);
                choice.classList.toggle('bg-[#dfe7ff]', isSelected);
                choice.classList.toggle('text-[#1f2544]', isSelected);
                choice.classList.toggle('border-white/15', !isSelected);
                choice.classList.toggle('text-[#dfe7ff]', !isSelected);
                choice.setAttribute('aria-current', isSelected ? 'page' : 'false');
            });
        });
    });

    if (cashierSidebarToggles.length > 0 && isCashierDashboard) {
        let sidebarClosed = false;
        try {
            sidebarClosed = window.localStorage.getItem('nivora.cashier-sidebar-closed') === 'true';
        } catch {
            sidebarClosed = false;
        }

        const applyCashierSidebarState = (closed, persist = true) => {
            document.documentElement.classList.toggle('cashier-sidebar-closed', closed);
            cashierSidebarToggles.forEach((toggle) => {
                toggle.setAttribute('aria-expanded', String(!closed));
                toggle.setAttribute('aria-label', closed ? 'Buka sidebar kasir' : 'Tutup sidebar kasir');
                toggle.title = closed ? 'Buka sidebar' : 'Tutup sidebar';
            });

            if (persist) {
                try {
                    window.localStorage.setItem('nivora.cashier-sidebar-closed', String(closed));
                } catch {
                    // The layout still updates for the current page when storage is unavailable.
                }
            }
        };

        applyCashierSidebarState(sidebarClosed, false);
        cashierSidebarToggles.forEach((toggle) => {
            toggle.addEventListener('click', () => {
                applyCashierSidebarState(!document.documentElement.classList.contains('cashier-sidebar-closed'));
            });
        });
    }

    const closeMobileMenu = () => {
        if (mobileMenu) mobileMenu.classList.add('hidden');
        mobileToggle?.setAttribute('aria-expanded', 'false');
    };

    if (mobileToggle && mobileMenu) {
        mobileToggle.addEventListener('click', () => {
            const isOpen = !mobileMenu.classList.contains('hidden');
            mobileMenu.classList.toggle('hidden', isOpen);
            mobileToggle.setAttribute('aria-expanded', String(!isOpen));
        });

        mobileMenu.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeMobileMenu));
        document.addEventListener('click', (event) => {
            if (!event.target.closest('.public-site-header')) {
                closeMobileMenu();
                document.querySelectorAll('.public-theme-menu[open]').forEach((menu) => menu.removeAttribute('open'));
            }
        });
    }

    if (mobileClose) {
        mobileClose.addEventListener('click', closeMobileMenu);
    }

    const closeSidebar = async () => {
        const isMemberPublicSidebar = memberPublicSidebar?.classList.contains('member-public-sidebar-enabled');

        if (memberSidebarIsClosing) {
            return;
        }

        if (isMemberPublicSidebar && memberBrandSlot?.querySelector('[data-public-brand]') && publicBrandSlot) {
            memberSidebarIsClosing = true;
            sidebarTransitionToken++;
            await moveMemberPublicBrand(publicBrandSlot);
            memberSidebarIsClosing = false;
        }

        if (sidebarDrawer) sidebarDrawer.classList.add('-translate-x-full');
        if (sidebarOverlay && !isMemberPublicSidebar) sidebarOverlay.classList.add('hidden');
        sidebarToggles.forEach((toggle) => {
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Buka sidebar');
            toggle.title = 'Buka sidebar';
        });
        document.querySelector('[data-member-sidebar-trigger]')?.setAttribute('aria-label', 'Buka sidebar');
        document.querySelector('[data-member-sidebar-trigger]')?.setAttribute('title', 'Buka sidebar');

        if (memberPublicSidebar?.classList.contains('member-public-sidebar-enabled')) {
            document.documentElement.classList.add('member-public-sidebar-closed');
            document.documentElement.classList.remove('member-public-sidebar-open');
            publicContent?.classList.remove('lg:pl-72');
            try {
                window.localStorage.setItem('nivora.public-sidebar-open', 'false');
            } catch {
                // The sidebar still closes for this page when storage is unavailable.
            }
        } else if (isOwnerMemberDashboard) {
            document.documentElement.classList.add('dashboard-sidebar-closed');
            dashboardSidebarContent?.classList.remove('lg:pl-72');
            try {
                window.localStorage.setItem('nivora.dashboard-sidebar-closed', 'true');
            } catch {
                // The sidebar still closes for this page when storage is unavailable.
            }
        }
    };

    const openSidebar = () => {
        const isMemberPublicSidebar = memberPublicSidebar?.classList.contains('member-public-sidebar-enabled');

        if (memberSidebarIsClosing) {
            return;
        }

        if (sidebarDrawer) sidebarDrawer.classList.remove('-translate-x-full');
        if (sidebarOverlay && !isMemberPublicSidebar) sidebarOverlay.classList.remove('hidden');
        sidebarToggles.forEach((toggle) => {
            toggle.setAttribute('aria-expanded', 'true');
            toggle.setAttribute('aria-label', 'Tutup sidebar');
            toggle.title = 'Tutup sidebar';
        });
        document.querySelector('[data-member-sidebar-trigger]')?.setAttribute('aria-label', 'Tutup sidebar');
        document.querySelector('[data-member-sidebar-trigger]')?.setAttribute('title', 'Tutup sidebar');

        if (memberPublicSidebar?.classList.contains('member-public-sidebar-enabled')) {
            document.documentElement.classList.remove('member-public-sidebar-closed');
            document.documentElement.classList.add('member-public-sidebar-open');
            publicContent?.classList.add('lg:pl-72');
            try {
                window.localStorage.setItem('nivora.public-sidebar-open', 'true');
            } catch {
                // The sidebar still opens for this page when storage is unavailable.
            }
            const transitionToken = ++sidebarTransitionToken;

            window.setTimeout(() => {
                if (transitionToken === sidebarTransitionToken && !document.documentElement.classList.contains('member-public-sidebar-closed')) {
                    moveMemberPublicBrand(memberBrandSlot);
                }
            }, 80);
        } else if (isOwnerMemberDashboard) {
            document.documentElement.classList.remove('dashboard-sidebar-closed');
            dashboardSidebarContent?.classList.add('lg:pl-72');
            try {
                window.localStorage.setItem('nivora.dashboard-sidebar-closed', 'false');
            } catch {
                // The sidebar still opens for this page when storage is unavailable.
            }
        }
    };

    if (sidebarToggles.length > 0 && sidebarDrawer) {
        sidebarToggles.forEach((toggle) => {
            toggle.addEventListener('click', () => {
                const isMemberPublicSidebar = memberPublicSidebar?.classList.contains('member-public-sidebar-enabled');
                const isOpen = isMemberPublicSidebar
                    ? !document.documentElement.classList.contains('member-public-sidebar-closed')
                    : !sidebarDrawer.classList.contains('-translate-x-full');
                if (isOpen) {
                    closeSidebar();
                } else {
                    openSidebar();
                }
            });
        });
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', closeSidebar);
    }

    document.querySelectorAll('[data-open-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const modal = document.getElementById(trigger.dataset.openModal);
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const modal = document.getElementById(trigger.dataset.closeModal);
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeMobileMenu();
            closeSidebar();
        }
    });

    document.addEventListener('click', (event) => {
        const backLink = event.target.closest('[data-go-back]');
        if (!backLink || window.history.length < 2 || !document.referrer) {
            return;
        }

        try {
            if (new URL(document.referrer).origin === window.location.origin) {
                event.preventDefault();
                window.history.back();
            }
        } catch {
            return;
        }
    });

    bootAuthForms();
    if (dashboardSidebarNavigation) {
        requestAnimationFrame(() => {
            dashboardSidebarNavigation.scrollTop = savedDashboardSidebarScrollPosition;
        });
    }
    bootLivePages();
    bootProducts();
    bootPromotions();
    bootCashierPromos();
    bootPos();
    bootMemberPages();
    bootStoreAdvisor();
    initializePublicCart();
    initializeProductPhotoGalleries();
    initializeProductDetailPhotoPreview();
    initializeCategoryProductCarousels();
});
