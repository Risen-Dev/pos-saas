import * as Turbo from "@hotwired/turbo";

window.Turbo = Turbo;
Turbo.config.drive.progressBarDelay = 180;

const activeClasses = (element) =>
    (element.dataset.navActiveClass || "bg-primary-50 text-primary-700")
        .split(/\s+/)
        .filter(Boolean);
const idleClasses = (element) =>
    (element.dataset.navIdleClass || "text-ink-700 hover:bg-surface-100")
        .split(/\s+/)
        .filter(Boolean);

function matchesRoute(route, patterns = "") {
    return patterns.split(",").some((pattern) => {
        const value = pattern.trim();
        return value.endsWith("*")
            ? route.startsWith(value.slice(0, -1))
            : route === value;
    });
}

function syncNavigation(route) {
    for (const element of document.querySelectorAll(
        "[data-nav-patterns], [data-workspace-route]",
    )) {
        const active = element.hasAttribute("data-workspace-route")
            ? element.dataset.workspaceRoute === route
            : matchesRoute(route, element.dataset.navPatterns);
        element.classList.remove(
            ...(active ? idleClasses(element) : activeClasses(element)),
        );
        element.classList.add(
            ...(active ? activeClasses(element) : idleClasses(element)),
        );
        if (element instanceof HTMLAnchorElement) {
            if (active) element.setAttribute("aria-current", "page");
            else element.removeAttribute("aria-current");
        }
    }

    for (const group of document.querySelectorAll(
        "[data-sidebar-group-patterns]",
    )) {
        const state = window.Alpine?.$data(group);
        if (state)
            state.open = matchesRoute(
                route,
                group.dataset.sidebarGroupPatterns,
            );
    }

    const activeWorkspace = document.querySelector(
        '[data-cashier-navigation] [aria-current="page"]',
    );
    if (activeWorkspace) {
        activeWorkspace.scrollIntoView({
            block: "nearest",
            inline: "nearest",
            behavior: window.matchMedia("(prefers-reduced-motion: reduce)")
                .matches
                ? "auto"
                : "smooth",
        });
    }
}

document.addEventListener("turbo:before-frame-render", (event) => {
    if (event.target.id !== "app-content") return;
    window.growposPageCleanup?.();
    window.dispatchEvent(new Event("growpos:before-content-change"));
});

document.addEventListener("turbo:frame-load", (event) => {
    const frame = event.target;
    if (!(frame instanceof HTMLElement) || frame.id !== "app-content") return;

    const context = frame.querySelector("[data-page-context]");
    if (context) {
        document.title = context.dataset.pageTitle || document.title;
        const shellTitle = document.querySelector("[data-shell-page-title]");
        if (shellTitle)
            shellTitle.textContent =
                context.dataset.pageTitle?.replace(/^GrowPOS - /, "") ||
                shellTitle.textContent;
        syncNavigation(
            context.dataset.workspaceRoute || context.dataset.routeName || "",
        );
    }

    const main = document.getElementById("main-content");
    if (main) {
        main.scrollTop = 0;
        const heading = frame.querySelector("h1");
        const focusTarget =
            heading || frame.querySelector("#page-content") || main;
        if (heading) heading.tabIndex = -1;
        focusTarget.focus({ preventScroll: true });
    }

    const shell = document.getElementById("app-shell");
    if (shell?.hasAttribute("x-data") && window.Alpine) {
        const state = window.Alpine.$data(shell);
        if (state && "sidebarOpen" in state) state.sidebarOpen = false;
    }
});

document.addEventListener("turbo:frame-missing", (event) => {
    if (event.target.id !== "app-content") return;
    event.preventDefault();
    event.detail.visit(event.detail.response.url);
});

// Form di dalam frame yang redirect (mis. retur tukar barang -> kasir) dipromosikan Turbo
// menjadi visit halaman tepat setelah frame dirender. Isi frame itu baru; membersihkannya
// di sini membuang dialog kasir dan membuat katalog kosong.
document.addEventListener("turbo:frame-render", (event) => {
    if (event.target.id !== "app-content") return;
    // Hanya kasir: halaman lain bergantung pada cleanup ini (mis. fokus error form).
    if (!event.target.querySelector('[x-data="growPos"]')) return;
    window.growposFramePromotion = true;
    setTimeout(() => (window.growposFramePromotion = false), 1000);
});
document.addEventListener("turbo:load", () => {
    window.growposFramePromotion = false;
});

document.addEventListener("turbo:before-visit", () => {
    if (window.growposFramePromotion) return;
    window.growposPageCleanup?.();
});

export { Turbo };
