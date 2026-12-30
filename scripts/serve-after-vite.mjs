import { spawn } from 'node:child_process';
import { existsSync, unlinkSync } from 'node:fs';
import { join } from 'node:path';

const url = process.env.VITE_CSS_URL || 'http://localhost:5173/resources/css/app.css';
const timeoutMs = Number(process.env.VITE_WAIT_TIMEOUT_MS || 90000);
const intervalMs = 400;
const start = Date.now();
const hotFile = join(process.cwd(), 'public', 'hot');

function cleanupHotIfViteDead() {
    try {
        if (!existsSync(hotFile)) return;
        const controller = new AbortController();
        const t = setTimeout(() => controller.abort(), 500);
        fetch(url, { cache: 'no-store', signal: controller.signal })
            .then(() => clearTimeout(t))
            .catch(() => {
                try {
                    unlinkSync(hotFile);
                    console.log('[serve-after-vite] Removed stale public/hot (Vite not reachable).');
                } catch {
                    // ignore
                }
            });
    } catch {
        // ignore
    }
}

async function cssReady() {
    try {
        const res = await fetch(url, { cache: 'no-store' });
        if (res.ok) {
            const body = await res.text();
            return body.includes('tailwindcss') || body.includes('--tw-') || body.length > 1000;
        }
    } catch {
        // vite not up yet
    }
    return false;
}

let ready = false;
while (!(ready = await cssReady())) {
    if (Date.now() - start > timeoutMs) {
        console.error(`[serve-after-vite] Vite CSS not ready after ${timeoutMs}ms (${url}). Starting php artisan serve anyway.`);
        break;
    }
    await new Promise((r) => setTimeout(r, intervalMs));
}
if (ready) {
    console.log(`[serve-after-vite] Vite CSS ready in ${Date.now() - start}ms — starting php artisan serve.`);
}

const child = spawn('php', ['artisan', 'serve'], {
    stdio: 'inherit',
    shell: true,
    cwd: process.cwd(),
});

const forward = (sig) => {
    if (child.exitCode === null) child.kill(sig);
};
process.on('SIGINT', () => forward('SIGINT'));
process.on('SIGTERM', () => forward('SIGTERM'));

child.on('exit', (code) => {
    setTimeout(cleanupHotIfViteDead, 1500);
    setTimeout(() => process.exit(code ?? 0), 2500);
});
