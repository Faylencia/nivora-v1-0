import { apiMessage, apiRequest, escapeHtml, formatRupiah, pagedItems, requireSession } from './nivora-api';

let photoLightbox;
let photoLightboxItems = [];
let photoLightboxIndex = 0;

export function openPhotoLightbox(source, label, photos = []) {
    if (!photoLightbox) {
        photoLightbox = document.createElement('div');
        photoLightbox.className = 'fixed inset-0 z-[200] hidden items-center justify-center bg-[#101633]/85 p-4 backdrop-blur-sm';
        photoLightbox.setAttribute('role', 'dialog');
        photoLightbox.setAttribute('aria-modal', 'true');
        photoLightbox.setAttribute('aria-label', 'Pratinjau foto produk');
        photoLightbox.innerHTML = '<button type="button" data-photo-lightbox-close class="absolute right-4 top-4 z-10 flex h-11 w-11 items-center justify-center rounded-full bg-white/15 text-3xl leading-none text-white transition hover:bg-white/25" aria-label="Tutup pratinjau">×</button><button type="button" data-photo-lightbox-previous class="photo-lightbox-navigation photo-lightbox-previous" aria-label="Foto sebelumnya">‹</button><img data-photo-lightbox-image alt="Foto produk ukuran besar" draggable="false" class="max-h-[88vh] max-w-[92vw] rounded-2xl object-contain shadow-2xl"><button type="button" data-photo-lightbox-next class="photo-lightbox-navigation photo-lightbox-next" aria-label="Foto berikutnya">›</button><div class="photo-lightbox-caption"><p data-photo-lightbox-label></p><small data-photo-lightbox-count></small></div>';
        document.body.append(photoLightbox);

        const close = () => {
            photoLightbox.classList.add('hidden');
            photoLightbox.classList.remove('flex');
            photoLightbox.querySelector('[data-photo-lightbox-image]').removeAttribute('src');
        };

        const showIndex = (index) => {
            if (!photoLightboxItems.length) {
                return;
            }

            photoLightboxIndex = (index + photoLightboxItems.length) % photoLightboxItems.length;
            const item = photoLightboxItems[photoLightboxIndex];
            photoLightbox.querySelector('[data-photo-lightbox-image]').src = item.source;
            photoLightbox.querySelector('[data-photo-lightbox-label]').textContent = item.label;
            photoLightbox.querySelector('[data-photo-lightbox-count]').textContent = `${photoLightboxIndex + 1} / ${photoLightboxItems.length}`;
        };

        photoLightbox.addEventListener('click', (event) => {
            if (event.target.closest('[data-photo-lightbox-previous]')) {
                showIndex(photoLightboxIndex - 1);
                return;
            }
            if (event.target.closest('[data-photo-lightbox-next]')) {
                showIndex(photoLightboxIndex + 1);
                return;
            }
            if (event.target === photoLightbox || event.target.closest('[data-photo-lightbox-close]')) {
                close();
            }
        });

        let pointerStartX = null;
        const previewImage = photoLightbox.querySelector('[data-photo-lightbox-image]');
        previewImage.addEventListener('pointerdown', (event) => {
            pointerStartX = event.clientX;
        });
        previewImage.addEventListener('pointerup', (event) => {
            if (pointerStartX === null) {
                return;
            }

            const swipeDistance = event.clientX - pointerStartX;
            pointerStartX = null;
            if (Math.abs(swipeDistance) >= 48) {
                showIndex(photoLightboxIndex + (swipeDistance < 0 ? 1 : -1));
            }
        });
        previewImage.addEventListener('pointercancel', () => {
            pointerStartX = null;
        });

        document.addEventListener('keydown', (event) => {
            if (photoLightbox.classList.contains('hidden')) {
                return;
            }
            if (event.key === 'Escape') {
                close();
            } else if (event.key === 'ArrowLeft') {
                showIndex(photoLightboxIndex - 1);
            } else if (event.key === 'ArrowRight') {
                showIndex(photoLightboxIndex + 1);
            }
        });
    }

    const normalizeSource = (value) => {
        try {
            return new URL(value, document.baseURI).href;
        } catch {
            return value;
        }
    };
    photoLightboxItems = (photos.length ? photos : [{ source, label }])
        .filter((photo) => photo?.source)
        .map((photo) => ({ source: photo.source, label: photo.label || label }));
    if (photoLightboxItems.length === 0) {
        photoLightboxItems = [{ source, label }];
    }
    const selectedIndex = photoLightboxItems.findIndex((photo) => normalizeSource(photo.source) === normalizeSource(source));
    photoLightboxIndex = selectedIndex >= 0 ? selectedIndex : 0;
    const showSelectedPhoto = photoLightboxItems[photoLightboxIndex];
    const previewImage = photoLightbox.querySelector('[data-photo-lightbox-image]');
    previewImage.src = showSelectedPhoto.source;
    photoLightbox.querySelector('[data-photo-lightbox-label]').textContent = showSelectedPhoto.label;
    photoLightbox.querySelector('[data-photo-lightbox-count]').textContent = `${photoLightboxIndex + 1} / ${photoLightboxItems.length}`;
    const hasMultiplePhotos = photoLightboxItems.length > 1;
    photoLightbox.querySelector('[data-photo-lightbox-previous]').hidden = !hasMultiplePhotos;
    photoLightbox.querySelector('[data-photo-lightbox-next]').hidden = !hasMultiplePhotos;
    photoLightbox.classList.remove('hidden');
    photoLightbox.classList.add('flex');
    photoLightbox.querySelector('[data-photo-lightbox-close]').focus();
}

export function bindPhotoDropzone(root, initialPhoto = null, initialPhotos = []) {
    const input = root.querySelector('[data-product-photo]');
    const preview = root.querySelector('[data-photo-preview]');
    const previewList = root.querySelector('[data-photo-preview-list]');
    const empty = root.querySelector('[data-photo-empty]');
    const changeHint = root.querySelector('[data-photo-change]');
    const removePhoto = root.querySelector('[data-remove-product-photo]');

    if (!input || !preview || !empty) {
        return { showPhoto: () => {} };
    }

    let objectUrls = [];
    let selectedFiles = [];
    let savedPhotos = [...initialPhotos];
    const clearObjectUrls = () => {
        objectUrls.forEach((url) => URL.revokeObjectURL(url));
        objectUrls = [];
    };

    const renderPhotoList = () => {
        if (!previewList) {
            return;
        }

        previewList.replaceChildren();
        const photos = [
            ...savedPhotos.map((url) => ({ url, label: 'Foto tersimpan' })),
            ...selectedFiles.map((file) => {
                const url = URL.createObjectURL(file);
                objectUrls.push(url);
                return { url, label: file.name };
            }),
        ];
        previewList.classList.toggle('hidden', photos.length === 0);
        previewList.classList.toggle('flex', photos.length > 0);
        preview.classList.toggle('hidden', photos.length > 1);
        empty.classList.toggle('hidden', photos.length > 0);
        changeHint?.classList.toggle('hidden', photos.length === 0);
        if (photos.length > 0) {
            const count = document.createElement('p');
            count.className = 'w-full text-xs font-semibold text-[#59617d]';
            count.textContent = `Preview ${photos.length} foto`;
            previewList.append(count);
        }
        photos.forEach(({ url, label }) => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'pointer-events-auto relative h-16 w-16 shrink-0 cursor-zoom-in overflow-hidden rounded-lg border border-[#e4e8f4] bg-white transition hover:scale-105 hover:ring-2 hover:ring-[#687EFF]';
            item.setAttribute('aria-label', `Perbesar ${label}`);
            item.dataset.photoPreviewSource = url;
            item.dataset.photoPreviewLabel = label;
            const image = document.createElement('img');
            image.src = url;
            image.alt = '';
            image.className = 'h-full w-full object-cover';
            const caption = document.createElement('span');
            caption.className = 'absolute inset-x-0 bottom-0 truncate bg-[#1f2544]/75 px-1 py-0.5 text-[9px] text-white';
            caption.textContent = label;
            item.title = label;
            item.append(image, caption);
            previewList.append(item);
        });
    };

    previewList?.addEventListener('click', (event) => {
        const item = event.target.closest('[data-photo-preview-source]');
        if (item) {
            openPhotoLightbox(item.dataset.photoPreviewSource, item.dataset.photoPreviewLabel || 'Foto produk');
        }
    });

    const showPhoto = (source) => {
        preview.classList.toggle('hidden', !source);
        empty.classList.toggle('hidden', Boolean(source));
        changeHint?.classList.toggle('hidden', !source);
        if (source) {
            preview.src = source;
        } else {
            preview.removeAttribute('src');
        }
    };

    const updateFromFiles = (files, append = false) => {
        clearObjectUrls();
        if (removePhoto?.checked) {
            savedPhotos = [...initialPhotos];
        }
        const candidates = [...(append ? selectedFiles : []), ...files.filter((file) => file.type.startsWith('image/'))];
        selectedFiles = candidates
            .filter((file, index, collection) => collection.findIndex((candidate) => (
                candidate.name === file.name && candidate.size === file.size && candidate.lastModified === file.lastModified
            )) === index)
            .slice(0, 5);
        const transfer = new DataTransfer();
        selectedFiles.forEach((file) => transfer.items.add(file));
        input.files = transfer.files;
        const firstFile = selectedFiles[0];
        const firstPreview = firstFile ? URL.createObjectURL(firstFile) : initialPhoto;
        if (firstFile) {
            objectUrls.push(firstPreview);
        }
        showPhoto(firstPreview);
        renderPhotoList();
        if (removePhoto) {
            removePhoto.checked = false;
        }
    };

    input.addEventListener('change', () => updateFromFiles(Array.from(input.files || []), true));
    root.addEventListener('dragover', (event) => {
        event.preventDefault();
        root.classList.add('border-[#536dfe]', 'bg-[#eef1ff]');
    });
    root.addEventListener('dragleave', (event) => {
        if (!root.contains(event.relatedTarget)) {
            root.classList.remove('border-[#536dfe]', 'bg-[#eef1ff]');
        }
    });
    root.addEventListener('drop', (event) => {
        event.preventDefault();
        root.classList.remove('border-[#536dfe]', 'bg-[#eef1ff]');
        const files = Array.from(event.dataTransfer?.files || []).filter((file) => file.type.startsWith('image/')).slice(0, 5);
        if (files.length === 0) {
            return;
        }

        updateFromFiles(files, true);
    });

    showPhoto(initialPhoto);
    renderPhotoList();

    return {
        showPhoto(source) {
            selectedFiles = [];
            clearObjectUrls();
            savedPhotos = source ? [...initialPhotos] : [];
            renderPhotoList();
            showPhoto(source);
        },
    };
}

function initializeProductList(root) {
    if (!requireSession()) {
        return;
    }

    const elements = {
        alert: root.querySelector('[data-products-message]'),
        empty: root.querySelector('[data-products-empty]'),
        loading: root.querySelector('[data-products-loading]'),
        outlet: root.querySelector('[data-products-outlet]'),
        search: root.querySelector('[data-products-search]'),
        table: root.querySelector('[data-products-table]'),
        tableWrap: root.querySelector('[data-products-table-wrap]'),
        count: root.querySelector('[data-products-count]'),
        footer: root.querySelector('[data-products-footer]'),
        footerCount: root.querySelector('[data-products-footer-count]'),
    };
    const state = { products: [], outlets: [], inventory: [] };

    const showAlert = (message, isError = false) => {
        elements.alert.textContent = message;
        elements.alert.className = `rounded-2xl border px-4 py-3 text-sm ${isError ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'}`;
    };

    const renderProducts = () => {
        const query = elements.search.value.trim().toLocaleLowerCase('id-ID');
        const products = state.products.filter((product) => {
            return `${product.name} ${product.sku} ${product.barcode || ''}`.toLocaleLowerCase('id-ID').includes(query);
        });

        elements.loading.classList.add('hidden');
        elements.count.textContent = `${state.products.length} produk`;
        elements.tableWrap.classList.toggle('hidden', products.length === 0);
        elements.empty.classList.toggle('hidden', products.length !== 0);
        elements.footer.classList.toggle('hidden', products.length === 0);
        elements.footerCount.textContent = `Menampilkan ${products.length} dari ${state.products.length} produk`;
        const emptyTitle = root.querySelector('[data-products-empty-title]');
        const emptyDescription = root.querySelector('[data-products-empty-description]');
        if (emptyTitle && emptyDescription) {
            emptyTitle.textContent = state.products.length ? 'Produk tidak ditemukan' : 'Produk belum tersedia';
            emptyDescription.textContent = state.products.length
                ? 'Coba ubah kata pencarian atau pilih lokasi toko yang lain.'
                : 'Mulai katalog bisnis Anda dengan menambahkan produk dan stok awal.';
        }
        elements.empty.querySelector('a')?.classList.toggle('hidden', state.products.length > 0);
        elements.table.innerHTML = products.map((product) => {
            const inventory = state.inventory.find((item) => Number(item.product_id) === Number(product.id));
            const stock = Number(inventory?.available_stock || 0);
            const badge = !product.is_active
                ? '<span class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600"><span class="status-dot h-2 w-2 rounded-full bg-slate-400"></span>Nonaktif</span>'
                : stock <= Number(inventory?.minimum_stock || 0)
                    ? '<span class="inline-flex items-center gap-2 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700"><span class="status-dot h-2 w-2 rounded-full bg-amber-400"></span>Stok rendah</span>'
                    : '<span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700"><span class="status-dot h-2 w-2 rounded-full bg-emerald-500"></span>Aktif</span>';

            const photoMarkup = product.image_url
                ? `<img data-product-list-photo src="${escapeHtml(product.image_url)}" alt="Foto ${escapeHtml(product.name)}" loading="lazy" class="h-11 w-11 shrink-0 rounded-xl border border-[#e8ecfb] bg-[#eef1ff] object-cover">`
                : '<span class="product-photo-placeholder flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-[#e8ecfb] bg-[#eef1ff] text-[#536dfe]" aria-label="Foto default produk"><svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m4 7 8-4 8 4v10l-8 4-8-4V7Z"/><path d="m4 7 8 4 8-4M12 11v10"/></svg></span>';

            return `<tr class="transition hover:bg-[#fafbff]">
                <td class="px-6 py-4"><div class="flex items-center gap-3">${photoMarkup}<span class="min-w-0"><span class="block truncate text-sm font-semibold text-[#283052]">${escapeHtml(product.name)}</span><span class="mt-0.5 block max-w-[260px] truncate text-xs text-[#8a91a9]">${escapeHtml(product.description || 'Tidak ada deskripsi')}</span></span></div></td>
                <td class="px-4 py-4 text-sm font-medium text-[#58617f]">${escapeHtml(product.sku)}</td>
                <td class="px-4 py-4 text-sm text-[#66708d]">${escapeHtml(product.categories?.map((category) => category.name).join(', ') || product.category?.name || '—')}</td>
                <td class="px-4 py-4 text-sm font-semibold text-[#283052]">${formatRupiah(product.selling_price)}</td>
                <td class="px-4 py-4 text-sm font-medium text-[#58617f]">${stock} ${escapeHtml(product.unit || '')}</td>
                <td class="px-4 py-4">${badge}</td>
                <td class="px-6 py-4 text-right"><div class="flex justify-end gap-2"><a href="/owner/products/${encodeURIComponent(product.id)}" class="inline-flex items-center gap-1.5 rounded-xl border border-[#e3e8f6] bg-white px-3 py-2 text-xs font-semibold text-[#58617f] shadow-sm transition hover:-translate-y-0.5 hover:border-[#b8c4ff] hover:bg-[#f7f8ff] hover:text-[#536dfe]"><svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>Detail</a><button type="button" data-product-edit-modal="${product.id}" class="inline-flex items-center gap-1.5 rounded-xl border border-[#e3e8f6] bg-white px-3 py-2 text-xs font-semibold text-[#58617f] shadow-sm transition hover:-translate-y-0.5 hover:border-[#b8c4ff] hover:bg-[#f7f8ff] hover:text-[#536dfe]"><svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m14 5 5 5M4 20l4.5-1 11-11a2.1 2.1 0 0 0-3-3l-11 11L4 20Z"/></svg>Edit</button>${product.is_active ? `<button type="button" data-product-deactivate="${product.id}" class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-white px-3 py-2 text-xs font-semibold text-rose-600 transition hover:-translate-y-0.5 hover:border-rose-300 hover:bg-rose-50"><svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>Nonaktifkan</button>` : ''}</div></td>
            </tr>`;
        }).join('');
        elements.table.querySelectorAll('[data-product-list-photo]').forEach((photo) => {
            photo.addEventListener('error', () => {
                photo.outerHTML = '<span class="product-photo-placeholder flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-[#e8ecfb] bg-[#eef1ff] text-[#536dfe]" aria-label="Foto produk tidak tersedia"><svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m4 7 8-4 8 4v10l-8 4-8-4V7Z"/><path d="m4 7 8 4 8-4M12 11v10"/></svg></span>';
            }, { once: true });
        });
    };

    const loadInventory = async () => {
        const businessId = elements.outlet.value;
        if (!businessId) {
            state.inventory = [];
            renderProducts();
            return;
        }

        const response = await apiRequest(`/inventory?limit=100&business_id=${encodeURIComponent(businessId)}`);
        state.inventory = pagedItems(response);
        renderProducts();
    };

    const loadData = async () => {
        try {
            const [productsResponse, outletsResponse] = await Promise.all([
                apiRequest('/products?limit=100'),
                apiRequest('/outlets?limit=100'),
            ]);
            state.products = pagedItems(productsResponse);
            state.outlets = pagedItems(outletsResponse).filter((outlet) => outlet.status === 'active');
            elements.outlet.innerHTML = state.outlets.map((outlet) => `<option value="${outlet.id}">${escapeHtml(outlet.name)}</option>`).join('');

            if (state.outlets.length === 0) {
                elements.outlet.innerHTML = '<option value="">Belum ada outlet</option>';
            }

            await loadInventory();
        } catch (error) {
            elements.loading.textContent = apiMessage(error);
            showAlert(apiMessage(error), true);
        }
    };

    elements.search.addEventListener('input', renderProducts);
    elements.outlet.addEventListener('change', () => loadInventory().catch((error) => showAlert(apiMessage(error), true)));
    elements.table.addEventListener('click', async (event) => {
        const editButton = event.target.closest('[data-product-edit-modal]');
        if (editButton) {
            document.dispatchEvent(new CustomEvent('nivora:product-edit-modal-open', { detail: { productId: editButton.dataset.productEditModal } }));
            return;
        }

        const button = event.target.closest('[data-product-deactivate]');
        if (!button || !window.confirm('Nonaktifkan produk ini? Produk tetap tersimpan untuk riwayat transaksi.')) {
            return;
        }

        try {
            const response = await apiRequest(`/products/${button.dataset.productDeactivate}`, { method: 'DELETE' });
            showAlert(response.message || 'Produk berhasil dinonaktifkan.');
            await loadData();
        } catch (error) {
            showAlert(apiMessage(error), true);
        }
    });

    document.addEventListener('nivora:products-refresh', (event) => {
        loadData().then(() => {
            if (event.detail?.message) {
                showAlert(event.detail.message);
            }
        }).catch((error) => showAlert(apiMessage(error), true));
    });

    loadData();

    if (root.dataset.editOnLoad) {
        document.dispatchEvent(new CustomEvent('nivora:product-edit-modal-open', { detail: { productId: root.dataset.editOnLoad } }));
    }
}

function initializeProductCreate(root) {
    if (!requireSession()) {
        return;
    }

    const form = root.querySelector('[data-product-form]');
    const categorySelect = root.querySelector('[data-product-category]');
    const primaryCategoryInput = root.querySelector('[data-primary-product-category]');
    const outletSelect = root.querySelector('[data-product-outlet]');
    const state = { outlets: [] };
    const photoDropzone = root.querySelector('[data-photo-dropzone]');
    const photoPreview = bindPhotoDropzone(photoDropzone);

    if (root.hasAttribute('data-product-modal')) {
        const close = () => {
            root.classList.add('hidden');
            root.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
            form.reset();
            form.querySelector('[data-product-photo]').value = '';
            photoPreview.showPhoto(null);
            root.querySelector('[data-product-message]')?.classList.add('hidden');
        };

        document.querySelectorAll('[data-open-product-create]').forEach((button) => {
            button.addEventListener('click', () => {
                root.classList.remove('hidden');
                root.classList.add('flex');
                root.querySelector('.overflow-y-auto')?.scrollTo({ top: 0 });
                document.body.classList.add('overflow-hidden');
                root.querySelector('[data-product-message]')?.classList.add('hidden');
            });
        });
        root.querySelectorAll('[data-close-product-modal]').forEach((button) => button.addEventListener('click', close));
        root.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                close();
            }
        });
    }

    const showMessage = (message, isError = false) => {
        const box = root.querySelector('[data-product-message]');
        box.textContent = message;
        box.className = `rounded-2xl border px-4 py-3 text-sm ${isError ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'}`;
    };

    const loadDependencies = async () => {
        try {
            const [categoriesResponse, outletsResponse] = await Promise.all([
                apiRequest('/categories'),
                apiRequest('/outlets?limit=100'),
            ]);
            const categories = categoriesResponse?.data || [];
            state.outlets = pagedItems(outletsResponse).filter((outlet) => outlet.status === 'active');
            categorySelect.innerHTML = categories.length
                ? categories.map((category) => `<label class="flex cursor-pointer items-center gap-3 rounded-lg border border-[#e8ecf7] bg-white px-3 py-2.5 text-sm font-medium text-[#303858] transition hover:border-[#b8c5ff] hover:bg-[#f7f8ff]"><input type="checkbox" name="category_ids[]" value="${Number(category.id)}" class="h-4 w-4 rounded border-[#cbd3e8] text-[#536dfe] focus:ring-[#536dfe]/20"><span>${escapeHtml(category.name)}</span></label>`).join('')
                : '<p class="text-sm text-[#8a91a9]">Belum ada kategori dari Super Admin.</p>';

            categorySelect.addEventListener('change', () => {
                primaryCategoryInput.value = categorySelect.querySelector('input[name="category_ids[]"]:checked')?.value || '';
            });

            if (categories.length === 0) {
                showMessage('Belum ada kategori produk. Hubungi Super Admin untuk menambahkan kategori terlebih dahulu.', true);
            }
            outletSelect.innerHTML = state.outlets.map((outlet) => `<option value="${outlet.id}">${escapeHtml(outlet.name)}</option>`).join('');

            if (state.outlets.length === 0) {
                outletSelect.innerHTML = '<option value="">Belum ada outlet untuk bisnis ini</option>';
                showMessage('Akun ini belum memiliki outlet aktif. Tambahkan outlet sebelum membuat produk.', true);
            }
        } catch (error) {
            showMessage(apiMessage(error), true);
        }
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!categorySelect.querySelector('input[name="category_ids[]"]:checked')) {
            showMessage('Pilih setidaknya satu kategori untuk produk ini.', true);
            categorySelect.querySelector('input[name="category_ids[]"]')?.focus();
            return;
        }
        const submitButton = form.querySelector('[type="submit"]');
        submitButton.disabled = true;
        const originalLabel = submitButton.innerHTML;
        submitButton.innerHTML = '<span class="inline-flex items-center gap-2"><span class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>Menyimpan…</span>';

        try {
            await apiRequest('/products', {
                method: 'POST',
                body: new FormData(form),
            });

            if (root.hasAttribute('data-product-modal')) {
                root.classList.add('hidden');
                root.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
                form.reset();
                form.querySelector('[data-product-photo]').value = '';
                photoPreview.showPhoto(null);
                root.querySelector('[data-product-message]')?.classList.add('hidden');
                document.dispatchEvent(new CustomEvent('nivora:products-refresh', { detail: { message: 'Produk berhasil ditambahkan.' } }));
            } else {
                window.location.assign('/owner/products');
            }
        } catch (error) {
            showMessage(apiMessage(error), true);
        } finally {
            if (document.contains(submitButton)) {
                submitButton.disabled = false;
                submitButton.innerHTML = originalLabel;
            }
        }
    });

    loadDependencies();
}

export function bootProducts() {
    document.querySelectorAll('[data-products-root]').forEach(initializeProductList);
    document.querySelectorAll('[data-product-create-root]').forEach(initializeProductCreate);
}
