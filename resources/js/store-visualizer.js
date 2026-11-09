import { apiRequest, getSession } from './nivora-api';

const storageKey = 'nivora.store-visualizer.saved';

function responseData(payload) {
    return payload?.data?.data ?? payload?.data ?? payload;
}

export function bootStoreVisualizer() {
    const root = document.querySelector('[data-store-visualizer]');
    if (!root) return;

    const input = root.querySelector('[data-image-input]');
    const generateButton = root.querySelector('[data-generate]');
    const message = root.querySelector('[data-visualizer-message]');
    const errorBox = root.querySelector('[data-error]');
    const previewWrap = root.querySelector('[data-preview-wrap]');
    const emptyResult = root.querySelector('[data-empty-result]');
    const result = root.querySelector('[data-result]');
    const loading = root.querySelector('[data-loading]');
    let selectedFile = null;
    let previewUrl = null;
    let lastResult = null;
    let stages = [];

    const setMessage = (text, tone = 'info') => {
        message.textContent = text;
        message.className = `rounded-2xl border px-4 py-3 text-sm ${tone === 'error' ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-[#dce4ff] bg-[#f5f7ff] text-[#4d5b9a]'}`;
    };
    const clearError = () => errorBox.classList.add('hidden');
    const syncButton = () => { generateButton.disabled = !selectedFile || Boolean(lastResult?.busy); };

    function chooseFile(file) {
        clearError();
        if (!file) return;
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 10 * 1024 * 1024) {
            errorBox.querySelector('[data-error-text]').textContent = 'Pilih foto JPG, PNG, atau WEBP dengan ukuran maksimal 10 MB.';
            errorBox.classList.remove('hidden');
            return;
        }
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        selectedFile = file;
        previewUrl = URL.createObjectURL(file);
        root.querySelector('[data-original-preview]').src = previewUrl;
        root.querySelector('[data-image-name]').textContent = file.name;
        previewWrap.classList.remove('hidden');
        root.querySelector('[data-upload-label]').classList.add('hidden');
        syncButton();
    }

    input.addEventListener('change', () => chooseFile(input.files?.[0]));
    root.querySelector('[data-remove-image]').addEventListener('click', () => {
        selectedFile = null;
        input.value = '';
        previewWrap.classList.add('hidden');
        root.querySelector('[data-upload-label]').classList.remove('hidden');
        syncButton();
    });
    const upload = root.querySelector('[data-upload-label]');
    upload.addEventListener('dragover', (event) => { event.preventDefault(); upload.classList.add('border-[#687EFF]', 'bg-[#f3f6ff]'); });
    upload.addEventListener('dragleave', () => upload.classList.remove('border-[#687EFF]', 'bg-[#f3f6ff]'));
    upload.addEventListener('drop', (event) => { event.preventDefault(); upload.classList.remove('border-[#687EFF]', 'bg-[#f3f6ff]'); chooseFile(event.dataTransfer.files?.[0]); });

    async function generate() {
        if (!selectedFile || lastResult?.busy) return;
        clearError();
        message.classList.add('hidden');
        emptyResult.classList.add('hidden');
        result.classList.add('hidden');
        loading.classList.remove('hidden');
        lastResult = { busy: true };
        syncButton();
        const stagesText = ['AI sedang menganalisis toko...', 'AI sedang membuat rekomendasi...', 'Hampir selesai...'];
        let stage = 0;
        const stageTimer = window.setInterval(() => {
            stage = (stage + 1) % stagesText.length;
            root.querySelector('[data-loading] p.font-semibold').textContent = stagesText[stage];
            root.querySelector('[data-loading-stage]').textContent = ['Memeriksa ruang dan area potensial', 'Menyusun rekomendasi sesuai pilihan Anda', 'Menyiapkan hasil untuk ditampilkan'][stage];
            root.querySelector('[data-progress]').className = `h-full rounded-full bg-[#687EFF] transition-all duration-700 ${stage === 0 ? 'w-1/3' : stage === 1 ? 'w-2/3' : 'w-full'}`;
        }, 2200);

        try {
            const session = getSession();
            if (!session?.token || !session.businessId) throw new Error('Sesi owner atau toko aktif tidak ditemukan. Silakan masuk kembali.');
            const body = new FormData();
            body.append('business_id', String(session.businessId));
            body.append('image', selectedFile);
            body.append('recommendation_type', root.querySelector('[name="recommendation_type"]:checked').value);
            body.append('style', root.querySelector('[data-style]').value);
            body.append('business_type', root.querySelector('[data-business-type]').value);
            const response = responseData(await apiRequest('/ai/store-analysis', { method: 'POST', body }));
            const analysis = typeof response.analysis_result === 'string' ? JSON.parse(response.analysis_result) : response.analysis_result;
            lastResult = { ...response, analysis };
            showResult(lastResult);
            if (analysis?.status === 'pending') {
                setMessage('Foto berhasil diunggah. Provider analisis visual belum dikonfigurasi, sehingga simulasi dan insight AI belum tersedia.', 'info');
            }
        } catch (error) {
            lastResult = null;
            errorBox.querySelector('[data-error-text]').textContent = error.message || 'Rekomendasi belum berhasil dibuat. Silakan coba lagi.';
            errorBox.classList.remove('hidden');
            emptyResult.classList.remove('hidden');
        } finally {
            window.clearInterval(stageTimer);
            loading.classList.add('hidden');
            root.querySelector('[data-loading] p.font-semibold').textContent = stagesText[0];
            syncButton();
        }
    }

    function showResult(value) {
        result.classList.remove('hidden');
        emptyResult.classList.add('hidden');
        const original = root.querySelector('[data-result-original]');
        original.src = previewUrl;
        const generated = value.generated_image_url || value.analysis?.generated_image_url;
        const generatedImage = root.querySelector('[data-result-image]');
        if (generated) {
            generatedImage.src = generated;
            generatedImage.classList.remove('hidden');
            root.querySelector('[data-result-placeholder]').classList.add('hidden');
            root.querySelector('[data-download]').classList.remove('hidden');
        } else {
            generatedImage.classList.add('hidden');
            root.querySelector('[data-result-placeholder]').classList.remove('hidden');
            root.querySelector('[data-download]').classList.add('hidden');
        }
        const details = value.analysis?.recommendations || value.recommendations || {};
        root.querySelector('[data-detail-rack]').textContent = details.rack_type || 'Menunggu analisis AI';
        root.querySelector('[data-detail-position]').textContent = details.rack_position || 'Menunggu analisis AI';
        root.querySelector('[data-detail-area]').textContent = details.lighting_area || 'Menunggu analisis AI';
        root.querySelector('[data-detail-light]').textContent = [details.lighting_type, details.color_temperature].filter(Boolean).join(' · ') || 'Menunggu analisis AI';
        root.querySelector('[data-detail-reason]').textContent = details.reason || 'Analisis visual terperinci akan muncul setelah provider AI dikonfigurasi.';
    }

    generateButton.addEventListener('click', generate);
    root.querySelector('[data-try-again]').addEventListener('click', generate);
    root.querySelector('[data-generate-again]').addEventListener('click', generate);
    root.querySelector('[data-save]').addEventListener('click', () => {
        if (!lastResult || lastResult.busy) return;
        try {
            const saved = JSON.parse(window.localStorage.getItem(storageKey) || '[]');
            saved.unshift({ id: lastResult.id, created_at: lastResult.created_at, image_url: lastResult.image_url, generated_image_url: lastResult.generated_image_url || null });
            window.localStorage.setItem(storageKey, JSON.stringify(saved.slice(0, 30)));
            setMessage('Rekomendasi disimpan di perangkat ini. Riwayat lintas perangkat memerlukan dukungan backend.', 'info');
        } catch {
            setMessage('Penyimpanan lokal tidak tersedia di browser ini.', 'error');
        }
    });
    root.querySelector('[data-download]').addEventListener('click', () => {
        const link = document.createElement('a');
        link.href = lastResult?.generated_image_url || lastResult?.analysis?.generated_image_url || '';
        link.download = 'nivora-rekomendasi-toko.png';
        link.target = '_blank';
        link.rel = 'noopener';
        link.click();
    });
    root.querySelector('[data-reset]').addEventListener('click', () => {
        lastResult = null;
        selectedFile = null;
        input.value = '';
        previewWrap.classList.add('hidden');
        root.querySelector('[data-upload-label]').classList.remove('hidden');
        result.classList.add('hidden');
        emptyResult.classList.remove('hidden');
        message.classList.add('hidden');
        clearError();
        syncButton();
    });
}
