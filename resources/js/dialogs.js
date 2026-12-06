/**
 * Pengelola modal <dialog> deklaratif berbasis atribut data-dialog-target dan
 * data-dialog-close (menggantikan blok <script> inline pada halaman publik).
 */
export function initDialogs() {
    if (document.documentElement.dataset.sapaDialogsBound === '1') {
        return;
    }

    document.documentElement.dataset.sapaDialogsBound = '1';

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        if (!target) {
            return;
        }

        const trigger = target.closest('[data-dialog-target]');
        if (trigger instanceof HTMLElement && trigger.dataset.dialogTarget) {
            const dialog = document.getElementById(trigger.dataset.dialogTarget);
            if (dialog && typeof dialog.showModal === 'function' && !dialog.open) {
                dialog.showModal();
            }
            return;
        }

        const closeButton = target.closest('dialog [data-dialog-close]');
        if (closeButton) {
            const dialog = closeButton.closest('dialog');
            if (dialog && typeof dialog.close === 'function' && dialog.open) {
                dialog.close();
            }
        }
    });
}
