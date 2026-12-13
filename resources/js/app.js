import Alpine from '@alpinejs/csp';
import {
    appShell,
    bkShell,
    publicShell,
    studentShell,
} from './alpine/layouts';
import {
    initOnboardingTriggers,
    onboardingGuide,
} from './alpine/onboarding';
import {
    complaintPrivacyNotice,
    dismissible,
    passwordToggle,
    pesanUntukJiwaPage,
    photoPreview,
    profileModals,
    studentComplaintForm,
    submitState,
    togglePanel,
} from './alpine/shared-ui';
import { chatRoom } from './chat';
import { initConfirmForms } from './confirm-forms';
import { initDialogs } from './dialogs';
import './echo';
import { initImageFallbacks } from './image-fallbacks';
import { initPrintActions } from './print-actions';
import { initProgressBars } from './progress-bars';

initDialogs();
initConfirmForms();
initImageFallbacks();
initPrintActions();
initProgressBars();
initOnboardingTriggers();

// Layout shells
Alpine.data('studentShell', studentShell);
Alpine.data('publicShell', publicShell);
Alpine.data('bkShell', bkShell);
Alpine.data('appShell', appShell);

// Realtime & komunikasi
Alpine.data('chatRoom', chatRoom);

// Komponen UI bersama & Siswa/Publik
Alpine.data('submitState', submitState);
Alpine.data('passwordToggle', passwordToggle);
Alpine.data('dismissible', dismissible);
Alpine.data('togglePanel', togglePanel);
Alpine.data('profileModals', profileModals);
Alpine.data('photoPreview', photoPreview);
Alpine.data('studentComplaintForm', studentComplaintForm);
Alpine.data('complaintPrivacyNotice', complaintPrivacyNotice);
Alpine.data('pesanUntukJiwaPage', pesanUntukJiwaPage);
Alpine.data('onboardingGuide', onboardingGuide);

window.Alpine = Alpine;

Alpine.start();
