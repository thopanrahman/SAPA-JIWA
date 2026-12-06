/**
 * Hidrasi lebar bilah progres statis dari atribut `data-progress-width` melalui
 * CSSOM (`el.style.width`) sehingga tidak memerlukan atribut HTML `style="..."`
 * dan tetap kompatibel penuh dengan CSP `style-src 'self'`.
 */
export function initProgressBars() {
    const applyWidths = () => {
        document.querySelectorAll('[data-progress-width]').forEach((el) => {
            if (!(el instanceof HTMLElement)) {
                return;
            }
            const raw = Number(el.dataset.progressWidth);
            if (!Number.isFinite(raw)) {
                return;
            }
            const clamped = Math.max(0, Math.min(100, Math.round(raw)));
            el.style.width = `${clamped}%`;
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', applyWidths, { once: true });
    } else {
        applyWidths();
    }
}
