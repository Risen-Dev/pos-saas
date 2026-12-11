// Kerangka loading saat pindah halaman lewat Turbo frame. Muncul hanya jika halaman
// baru butuh lebih dari ~150 md, jadi navigasi cepat tidak berkedip.
const SHOW_AFTER_MS = 150;
let timer = null;

const bar = (classes) => `<span class="growpos-skeleton ${classes}"></span>`;

function skeletonMarkup(url) {
    const path = new URL(url, window.location.href).pathname;
    const isForm =
        /\/(create|edit)$/.test(path) || /settings|profile/.test(path);

    const header = `
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-3">${bar("h-3 w-28")}${bar("h-8 w-64 rounded-lg")}${bar("h-3 w-80 max-w-full")}</div>
            ${bar("h-11 w-40 rounded-xl")}
        </div>`;

    if (isForm) {
        return `${header}
        <div class="mt-8 space-y-5 rounded-2xl bg-white p-6 ring-1 ring-pos-border">
            ${Array.from({ length: 4 }, () => `<div class="space-y-2">${bar("h-3 w-32")}${bar("h-11 w-full rounded-xl")}</div>`).join("")}
            ${bar("h-11 w-44 rounded-xl")}
        </div>`;
    }

    const cards = Array.from(
        { length: 4 },
        () =>
            `<div class="space-y-3 rounded-2xl bg-white p-5 ring-1 ring-pos-border">${bar("h-3 w-24")}${bar("h-7 w-32 rounded-lg")}${bar("h-3 w-20")}</div>`,
    ).join("");
    const rows = Array.from(
        { length: 6 },
        () =>
            `<div class="flex items-center gap-4 border-b border-pos-border px-5 py-4 last:border-0">${bar("h-9 w-9 rounded-full")}<div class="flex-1 space-y-2">${bar("h-3 w-2/5")}${bar("h-3 w-1/4")}</div>${bar("h-3 w-20")}</div>`,
    ).join("");

    return `${header}
        <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">${cards}</div>
        <div class="mt-6 overflow-hidden rounded-2xl bg-white ring-1 ring-pos-border">${rows}</div>`;
}

function show(frame, url) {
    clearTimeout(timer);
    timer = setTimeout(() => {
        if (!frame.hasAttribute("busy")) return;
        frame.querySelector("[data-page-skeleton]")?.remove();
        const skeleton = document.createElement("div");
        skeleton.dataset.pageSkeleton = "";
        skeleton.setAttribute("aria-hidden", "true");
        skeleton.className =
            "growpos-page-skeleton absolute inset-x-0 top-0 z-10 mx-auto max-w-desktop px-4 py-6 md:px-6 lg:px-8";
        skeleton.innerHTML = skeletonMarkup(url);
        frame.setAttribute("data-skeleton", "");
        frame.append(skeleton);
    }, SHOW_AFTER_MS);
}

function hide(frame) {
    clearTimeout(timer);
    frame.removeAttribute("data-skeleton");
    frame.querySelector("[data-page-skeleton]")?.remove();
}

document.addEventListener("turbo:before-fetch-request", (event) => {
    const frame = event.target;
    if (!(frame instanceof HTMLElement) || frame.id !== "app-content") return;
    const url = event.detail.url?.href || window.location.href;
    // Layar kasir dimuat tanpa kerangka supaya alur jualan tetap terasa instan.
    if (new URL(url).pathname.startsWith("/pos")) return;
    show(frame, url);
});

for (const name of [
    "turbo:before-frame-render",
    "turbo:frame-load",
    "turbo:fetch-request-error",
    "turbo:frame-missing",
]) {
    document.addEventListener(name, (event) => {
        if (event.target?.id === "app-content") hide(event.target);
    });
}
