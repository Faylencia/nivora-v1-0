let leafletApiPromise;

export function loadLeafletApi() {
    if (window.L?.map) {
        return Promise.resolve(window.L);
    }

    if (!leafletApiPromise) {
        const stylesheetPromise = new Promise((resolve, reject) => {
            const stylesheet = document.createElement('link');
            stylesheet.rel = 'stylesheet';
            stylesheet.href = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css';
            stylesheet.integrity = 'sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=';
            stylesheet.crossOrigin = 'anonymous';
            stylesheet.onload = resolve;
            stylesheet.onerror = () => reject(new Error('Style peta gagal dimuat. Periksa koneksi internet.'));
            document.head.append(stylesheet);
        });
        const scriptPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js';
            script.integrity = 'sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=';
            script.crossOrigin = 'anonymous';
            script.async = true;
            script.onload = resolve;
            script.onerror = () => reject(new Error('Library peta gagal dimuat. Periksa koneksi internet.'));
            document.head.append(script);
        });

        leafletApiPromise = Promise.all([stylesheetPromise, scriptPromise]).then(() => {
            if (!window.L?.map) {
                throw new Error('Peta gagal disiapkan. Muat ulang halaman dan coba kembali.');
            }

            return window.L;
        });
    }

    return leafletApiPromise;
}
