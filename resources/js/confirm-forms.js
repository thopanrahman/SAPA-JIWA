/**
 * Pengelola konfirmasi pengiriman formulir berbasis atribut data-confirm
 * (menggantikan atribut inline onsubmit="return confirm(...)").
 */
export function initConfirmForms() {
    if (document.documentElement.dataset.sapaConfirmFormsBound === '1') {
        return;
    }

    document.documentElement.dataset.sapaConfirmFormsBound = '1';

    document.addEventListener('submit', (event) => {
        const form = event.target instanceof HTMLFormElement ? event.target : null;
        if (!form) {
            return;
        }

        const message = form.dataset.confirm;
        if (message && !window.confirm(message)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    });
}
