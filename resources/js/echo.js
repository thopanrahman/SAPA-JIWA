import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

// Di produksi (mis. Render) WebSocket diproksikan same-origin melalui Nginx,
// sehingga host/port/skema dapat mengikuti halaman yang sedang dibuka.
// Nilai VITE_REVERB_* tetap dipakai lebih dulu agar mode pengembangan lokal
// (Vite di :5173, Reverb di :8080) tidak berubah.
const scheme = import.meta.env.VITE_REVERB_SCHEME || window.location.protocol.replace(':', '');
const secure = scheme === 'https';
const configuredPort = Number(import.meta.env.VITE_REVERB_PORT || 0);
const port = configuredPort > 0 ? configuredPort : (secure ? 443 : 80);

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
    wsPort: secure ? 80 : port,
    wssPort: secure ? (configuredPort || 443) : port,
    forceTLS: secure,
    enabledTransports: ['ws', 'wss'],
});
