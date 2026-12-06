/**
 * Pengelola tombol cetak halaman berbasis atribut data-print-page
 * (menggantikan atribut inline onclick="window.print()").
 */
export function initPrintActions() {
    if (document.documentElement.dataset.sapaPrintActionsBound === '1') {
        return;
    }

    document.documentElement.dataset.sapaPrintActionsBound = '1';

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        if (!target) {
            return;
        }

        if (target.closest('[data-print-page]')) {
            window.print();
        }
    });
}
