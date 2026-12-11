/*
 * GrowPOS service worker: membuat layar kasir tetap terbuka saat perangkat offline.
 *
 * - Aset build Vite (/build/...) disimpan saat install dan disajikan cache-first.
 * - Halaman kasir (/pos) network-first; salinan terakhir dipakai hanya saat offline.
 * - Salinan halaman kasir dihapus saat logout atau sesi berakhir agar data toko tidak
 *   tertinggal untuk pengguna lain di perangkat yang sama.
 */
const VERSION = "v1";
const ASSET_CACHE = `growpos-assets-${VERSION}`;
const SHELL_CACHE = `growpos-shell-${VERSION}`;
const SHELL_PATHS = ["/pos"];
const STATIC_FILES = [
    "/favicon.ico",
    "/favicon-32x32.png",
    "/favicon-16x16.png",
    "/apple-touch-icon.png",
    "/site.webmanifest",
];

async function precacheBuild() {
    const cache = await caches.open(ASSET_CACHE);
    await cache.addAll(STATIC_FILES).catch(() => {});
    try {
        const response = await fetch("/build/manifest.json", { cache: "no-store" });
        if (!response.ok) return;
        const manifest = await response.json();
        const files = new Set();
        for (const entry of Object.values(manifest)) {
            if (entry.file) files.add(`/build/${entry.file}`);
            for (const css of entry.css || []) files.add(`/build/${css}`);
        }
        await cache.addAll([...files]);
    } catch {
        // Precache best-effort; aset tetap disimpan saat pertama kali dimuat.
    }
}

self.addEventListener("install", (event) => {
    event.waitUntil(precacheBuild().then(() => self.skipWaiting()));
});

self.addEventListener("activate", (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key.startsWith("growpos-") && ![ASSET_CACHE, SHELL_CACHE].includes(key))
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener("message", (event) => {
    if (event.data && event.data.type === "growpos:clear-shell") {
        event.waitUntil(caches.delete(SHELL_CACHE));
    }
});

const isShellRequest = (request, url) =>
    request.method === "GET" &&
    url.origin === self.location.origin &&
    SHELL_PATHS.includes(url.pathname) &&
    (request.mode === "navigate" || (request.headers.get("Accept") || "").includes("text/html"));

const isAssetRequest = (request, url) =>
    request.method === "GET" &&
    ((url.origin === self.location.origin && (url.pathname.startsWith("/build/") || STATIC_FILES.includes(url.pathname))) ||
        url.hostname === "fonts.googleapis.com" ||
        url.hostname === "fonts.gstatic.com");

async function shellNetworkFirst(request, url) {
    const cache = await caches.open(SHELL_CACHE);
    try {
        const response = await fetch(request);
        const landedOnShell = SHELL_PATHS.includes(new URL(response.url || url.href).pathname);
        if (response.ok && !response.redirected && landedOnShell) {
            await cache.put(url.pathname, response.clone());
        } else if (
            response.redirected ||
            response.type === "opaqueredirect" ||
            [401, 403, 419].includes(response.status)
        ) {
            // Sesi berakhir atau pengguna diarahkan ke login: jangan simpan halaman lama.
            await cache.delete(url.pathname);
        }
        return response;
    } catch (error) {
        const cached = await cache.match(url.pathname);
        if (cached) return cached;
        throw error;
    }
}

async function assetCacheFirst(request) {
    const cache = await caches.open(ASSET_CACHE);
    const cached = await cache.match(request);
    if (cached) return cached;
    const response = await fetch(request);
    if (response.ok || response.type === "opaque") {
        await cache.put(request, response.clone());
    }
    return response;
}

self.addEventListener("fetch", (event) => {
    const { request } = event;
    const url = new URL(request.url);
    if (isShellRequest(request, url)) {
        event.respondWith(shellNetworkFirst(request, url));
    } else if (isAssetRequest(request, url)) {
        event.respondWith(assetCacheFirst(request));
    }
});
