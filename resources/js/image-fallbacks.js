/**
 * Pengelola fallback gambar deklaratif berbasis atribut data-img-fallback-*
 * (menggantikan seluruh atribut inline onerror="..." agar kompatibel dengan
 * CSP script-src tanpa 'unsafe-inline').
 */
const FALLBACK_SELECTOR = [
    'img[data-img-fallback-src]',
    'img[data-img-fallback-sibling]',
    'img[data-img-fallback-hide]',
    'img[data-img-fallback-parent-class]',
    'img[data-img-fallback-parent-text]',
].join(', ');

function applyImageFallback(img) {
    if (!(img instanceof HTMLImageElement)) {
        return;
    }

    // 1. Coba URL gambar pengganti terlebih dahulu (hanya sekali agar tidak loop).
    const fallbackSrc = img.dataset.imgFallbackSrc;
    if (fallbackSrc && img.dataset.imgFallbackSrcApplied !== '1') {
        img.dataset.imgFallbackSrcApplied = '1';
        img.src = fallbackSrc;
        return;
    }

    if (img.dataset.imgFallbackDone === '1') {
        return;
    }
    img.dataset.imgFallbackDone = '1';

    // 2. Tambahkan kelas pada parent (dan ganti teks bila diminta, mis. inisial avatar).
    const parentClass = img.dataset.imgFallbackParentClass;
    const parentText = img.dataset.imgFallbackParentText;
    if (img.parentElement && parentClass) {
        parentClass
            .split(/\s+/)
            .filter(Boolean)
            .forEach((cls) => img.parentElement.classList.add(cls));
    }

    if (img.parentElement && parentText) {
        img.parentElement.textContent = parentText;
        return;
    }

    // 3. Tampilkan elemen saudara fallback (SVG / blok teks / inisial).
    const siblingDisplay = img.dataset.imgFallbackSibling;
    if (siblingDisplay) {
        img.style.display = 'none';
        if (img.nextElementSibling instanceof HTMLElement) {
            img.nextElementSibling.classList.remove('sapa-initially-hidden', 'hidden');
            img.nextElementSibling.style.display = siblingDisplay;
        }
        return;
    }

    // 4. Sembunyikan gambar itu sendiri atau wadah induknya.
    const hideMode = img.dataset.imgFallbackHide;
    if (hideMode === 'parent' && img.parentElement) {
        img.parentElement.style.display = 'none';
        return;
    }

    if (hideMode === 'self' || parentClass) {
        img.style.display = 'none';
    }
}

export function initImageFallbacks() {
    if (document.documentElement.dataset.sapaImgFallbacksBound === '1') {
        return;
    }

    document.documentElement.dataset.sapaImgFallbacksBound = '1';

    // Event 'error' pada <img> tidak bubble, sehingga dipasang pada fase capture.
    document.addEventListener(
        'error',
        (event) => {
            const target = event.target;
            if (target instanceof HTMLImageElement && target.matches(FALLBACK_SELECTOR)) {
                applyImageFallback(target);
            }
        },
        true,
    );

    // Tangani gambar yang mungkin sudah gagal dimuat sebelum modul ES dieksekusi.
    const checkFailedImages = () => {
        document.querySelectorAll(FALLBACK_SELECTOR).forEach((img) => {
            if (img instanceof HTMLImageElement && img.complete && img.naturalWidth === 0) {
                applyImageFallback(img);
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', checkFailedImages, { once: true });
    } else {
        checkFailedImages();
    }
}
