/**
 * Load test sederhana untuk lingkungan pengembangan.
 *
 * Catatan: `php artisan serve` berjalan satu proses. Hasilnya BUKAN angka
 * produksi; gunakan k6/Artillery di server staging (Nginx + PHP-FPM) untuk
 * validasi target 200 pengguna.
 *
 * Contoh:
 *   node tools/loadtest.mjs 200 20
 */

const baseUrl = process.env.BASE_URL ?? 'http://127.0.0.1:8000';
const totalRequests = Number(process.argv[2] ?? 200);
const concurrency = Number(process.argv[3] ?? 20);
const email = process.env.LOAD_EMAIL ?? 'bk.satu@sapa-jiwa.test';
const password = process.env.LOAD_PASSWORD ?? 'DemoPassword!2026';

function mergeCookies(jar, setCookies) {
    for (const raw of setCookies) {
        const pair = raw.split(';')[0];
        const [name, value] = pair.split('=');
        jar.set(name, value);
    }
}

async function login() {
    const jar = new Map();

    let response = await fetch(`${baseUrl}/login`);
    mergeCookies(jar, response.headers.getSetCookie());
    const html = await response.text();
    const token = html.match(/name="_token" value="([^"]+)"/)?.[1];
    if (!token) throw new Error('Token CSRF tidak ditemukan di halaman login.');

    response = await fetch(`${baseUrl}/login`, {
        method: 'POST',
        redirect: 'manual',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            Cookie: [...jar].map(([k, v]) => `${k}=${v}`).join('; '),
        },
        body: new URLSearchParams({ _token: token, email, password }),
    });
    mergeCookies(jar, response.headers.getSetCookie());

    return [...jar].map(([k, v]) => `${k}=${v}`).join('; ');
}

function percentile(values, p) {
    const sorted = [...values].sort((a, b) => a - b);
    const index = Math.min(sorted.length - 1, Math.ceil((p / 100) * sorted.length) - 1);
    return sorted[index];
}

async function main() {
    const cookie = await login();
    const paths = ['/counselor', '/counselor/keluhan', '/counselor/percakapan'];
    const latencies = [];
    const statuses = new Map();
    let issued = 0;

    const started = performance.now();

    async function worker() {
        while (issued < totalRequests) {
            issued++;
            const path = paths[issued % paths.length];
            const t0 = performance.now();
            try {
                const res = await fetch(baseUrl + path, { headers: { Cookie: cookie }, redirect: 'manual' });
                statuses.set(res.status, (statuses.get(res.status) ?? 0) + 1);
                await res.arrayBuffer();
            } catch {
                statuses.set('error', (statuses.get('error') ?? 0) + 1);
            }
            latencies.push(performance.now() - t0);
        }
    }

    await Promise.all(Array.from({ length: concurrency }, worker));

    const elapsed = (performance.now() - started) / 1000;
    const failures = [...statuses.entries()].filter(([code]) => code !== 200).reduce((sum, [, n]) => sum + n, 0);

    console.log(`base=${baseUrl} requests=${latencies.length} concurrency=${concurrency} duration=${elapsed.toFixed(1)}s`);
    console.log(`rps=${(latencies.length / elapsed).toFixed(1)}`);
    console.log(`p50=${percentile(latencies, 50).toFixed(0)}ms p95=${percentile(latencies, 95).toFixed(0)}ms max=${Math.max(...latencies).toFixed(0)}ms`);
    console.log(`status=${JSON.stringify(Object.fromEntries(statuses))} failures=${failures}`);
}

main().catch((error) => {
    console.error(error);
    process.exit(1);
});
