import Alpine from "alpinejs";
import { initDialogs } from "./dialogs.js";
import connectionStatus from "./connection-status.js";
import { initRupiahInputs } from "./currency-input.js";
import { onDomReady } from "./dom-ready.js";
import {
    initHeroMotion,
    initPageEnter,
    initPageMotion,
    initSplash,
    resetMotion,
} from "./motion.js";
import "./skeleton.js";
import toastStack from "./notifications.js";
import floorPlan from "./floor-plan.js";
import "./navigation.js";

window.Alpine = Alpine;
Alpine.data("connectionStatus", connectionStatus);
Alpine.data("toastStack", toastStack);
Alpine.data("floorPlan", floorPlan);
let growPosRegistered = false;

async function registerGrowPos() {
    if (growPosRegistered) return;

    const { default: growPos } = await import("./grow-pos.js");
    Alpine.data("growPos", growPos);
    growPosRegistered = true;
}

async function startAlpine() {
    if (document.querySelector('[x-data="growPos"]')) {
        await registerGrowPos();
    }

    Alpine.start();
}

onDomReady(startAlpine);

document.addEventListener("turbo:before-render", (event) => {
    const nextBody = event.detail.newBody;
    if (
        growPosRegistered ||
        !(
            nextBody.matches('[x-data="growPos"]') ||
            nextBody.querySelector('[x-data="growPos"]')
        )
    ) {
        return;
    }

    event.preventDefault();
    registerGrowPos()
        .catch((error) => console.error("GrowPOS kasir gagal dimuat.", error))
        .finally(() => event.detail.resume());
});

document.addEventListener("turbo:before-frame-render", (event) => {
    const frame = event.target;
    const nextFrame = event.detail.newFrame;
    if (
        frame.id !== "app-content" ||
        growPosRegistered ||
        !nextFrame.querySelector('[x-data="growPos"]')
    ) {
        return;
    }

    event.preventDefault();
    registerGrowPos()
        .catch((error) => console.error("GrowPOS kasir gagal dimuat.", error))
        .finally(() => event.detail.resume());
});

// Alpine serializes x-for output into Turbo snapshots. Tear down the POS tree
// before snapshotting so restored catalog cards are not rendered twice.
document.addEventListener("turbo:before-cache", () => {
    // Visit hasil promosi frame membawa isi yang baru dirender: jangan dihancurkan.
    if (window.growposFramePromotion) return;
    resetMotion();
    const pos = document.querySelector('[x-data="growPos"]');
    if (pos) window.Alpine?.destroyTree(pos);
});

// Safari/Chrome may restore a page from the back-forward cache. Reloading a
// restored page forces Laravel auth/tenant middleware to validate the session.
window.addEventListener("pageshow", (event) => {
    // Saat offline reload akan gagal; biarkan halaman yang dipulihkan tetap terbuka.
    if (event.persisted && navigator.onLine) {
        window.location.reload();
    }
});

// Service worker menjaga layar kasir tetap bisa dibuka ulang saat offline.
if ("serviceWorker" in navigator && window.isSecureContext) {
    window.addEventListener("load", () => {
        navigator.serviceWorker.register("/sw.js").catch(() => {});
    });
}

// Hapus salinan offline layar kasir saat keluar agar tidak terbaca pengguna lain.
document.addEventListener("submit", (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (
        !new URL(form.action, window.location.href).pathname.endsWith("/logout")
    )
        return;
    navigator.serviceWorker?.controller?.postMessage({
        type: "growpos:clear-shell",
    });
    window.caches?.delete("growpos-shell-v1").catch(() => {});
});

const pageCleanups = (window.growposPageCleanups ??= []);
let chartLoadVersion = 0;

window.registerGrowposPageCleanup = (cleanup) => {
    if (typeof cleanup === "function") pageCleanups.push(cleanup);
};

window.growposPageCleanup = () => {
    for (const cleanup of pageCleanups.splice(0).reverse()) {
        try {
            cleanup();
        } catch (error) {
            console.error("GrowPOS page cleanup failed:", error);
        }
    }
};

function initializePage(root) {
    const dialogCleanup = initDialogs(root);
    const motionCleanup = initPageMotion(root);
    const enterCleanup = initPageEnter(root);
    const currencyCleanup = initRupiahInputs(root);
    let firstInvalid = null;
    for (const error of root.querySelectorAll("[data-field-error]")) {
        const field = error.dataset.fieldError;
        const control = [
            ...root.querySelectorAll("input,select,textarea"),
        ].find((element) => element.name === field);
        if (control) {
            control.id ||= "field-" + field.replaceAll(".", "-");
            control.setAttribute("aria-invalid", "true");
            const inlineError = [
                ...root.querySelectorAll("[data-inline-error]"),
            ].find((message) => message.dataset.inlineError === field);
            const message =
                inlineError?.textContent?.trim() || error.textContent.trim();
            let fieldMessage = inlineError;
            if (!fieldMessage) {
                fieldMessage = document.createElement("span");
                fieldMessage.id = control.id + "-error";
                fieldMessage.dataset.inlineError = field;
                fieldMessage.className =
                    "block mt-1 text-sm text-semantic-danger";
                fieldMessage.textContent = message;
                control.insertAdjacentElement("afterend", fieldMessage);
            }
            control.setAttribute("aria-describedby", fieldMessage.id);
            error.replaceChildren();
            const link = document.createElement("a");
            link.href = "#" + control.id;
            link.className = "font-medium app-inline-link";
            link.textContent = message;
            error.append(link);
            firstInvalid ||= control;
        }
    }
    if (firstInvalid && root.querySelector("#form-error-summary")) {
        requestAnimationFrame(() =>
            firstInvalid.focus({ preventScroll: false }),
        );
    }
    pageCleanups.push(
        dialogCleanup,
        motionCleanup,
        enterCleanup,
        currencyCleanup,
    );

    const trendChart = root.querySelector("#trendChart");
    const paymentChart = root.querySelector("#paymentChart");
    if (trendChart && paymentChart) {
        const version = ++chartLoadVersion;
        const readJson = (id) => {
            try {
                return JSON.parse(root.querySelector(id)?.textContent || "{}");
            } catch {
                return {};
            }
        };
        (async () => {
            try {
                const { default: Chart } = await import("chart.js/auto");
                if (version !== chartLoadVersion || !trendChart.isConnected)
                    return;
                // Chart.js sizes itself from its own ResizeObserver callback,
                // which on a warm (cached) import can fire too late or not at
                // all right after a Turbo frame swap, leaving the canvas at
                // its default 300x150. Resize explicitly from a rect we
                // measure ourselves, which always forces a synchronous
                // layout, instead of trusting that callback to land in time.
                const sizeOf = (canvas) =>
                    canvas
                        .closest("[data-chart-state]")
                        ?.getBoundingClientRect();
                const trend = readJson("#trendChart-data");
                const payment = readJson("#paymentChart-data");
                const charts = [
                    new Chart(trendChart.getContext("2d"), {
                        type: "bar",
                        data: {
                            labels: trend.labels?.length
                                ? trend.labels
                                : ["Tidak Ada Data"],
                            datasets: [
                                {
                                    label: "Omzet (Rp)",
                                    data: trend.values?.length
                                        ? trend.values
                                        : [0],
                                    backgroundColor: "rgba(22, 128, 95, 0.15)",
                                    borderColor: "#16805F",
                                    borderWidth: 2,
                                    borderRadius: 6,
                                    barPercentage: 0.55,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    grid: { color: "#E2E8F0" },
                                    ticks: {
                                        callback: (value) =>
                                            "Rp " +
                                            new Intl.NumberFormat(
                                                "id-ID",
                                            ).format(value),
                                        font: { family: "Geist", size: 10 },
                                    },
                                },
                                x: {
                                    grid: { display: false },
                                    ticks: {
                                        font: { family: "Geist", size: 11 },
                                    },
                                },
                            },
                        },
                    }),
                    new Chart(paymentChart.getContext("2d"), {
                        type: "doughnut",
                        data: {
                            labels: payment.labels?.length
                                ? payment.labels
                                : ["Belum Ada Transaksi"],
                            datasets: [
                                {
                                    data: payment.values?.length
                                        ? payment.values
                                        : [1],
                                    backgroundColor: payment.values?.length
                                        ? ["#16805F", "#F0932B"]
                                        : ["#E2E8F0"],
                                    borderWidth: 3,
                                    borderColor: "#FFFFFF",
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: "bottom",
                                    labels: {
                                        font: {
                                            family: "Geist",
                                            size: 11,
                                            weight: "600",
                                        },
                                        boxWidth: 10,
                                    },
                                },
                            },
                            cutout: "70%",
                        },
                    }),
                ];
                charts.forEach((chart) => {
                    const rect = sizeOf(chart.canvas);
                    if (rect?.width && rect?.height)
                        chart.resize(rect.width, rect.height);
                });
                pageCleanups.push(() =>
                    charts.forEach((chart) => chart.destroy()),
                );
                root.querySelectorAll("[data-chart-state]").forEach((state) => {
                    state.setAttribute("aria-busy", "false");
                    state.querySelector("[data-chart-skeleton]").hidden = true;
                });
            } catch {
                if (version !== chartLoadVersion || !trendChart.isConnected)
                    return;
                // The numeric report remains available when the optional chart fails.
                root.querySelectorAll("[data-chart-state]").forEach((state) => {
                    state.setAttribute("aria-busy", "false");
                    state.querySelector("[data-chart-skeleton]").hidden = true;
                    const error = state.querySelector("[data-chart-error]");
                    if (error) error.hidden = false;
                });
            }
        })();
    }
}

onDomReady(() => {
    initSplash();
    initHeroMotion();
    initializePage(document.getElementById("app-content") || document);
});

document.addEventListener("turbo:frame-load", (event) => {
    if (event.target.id === "app-content") initializePage(event.target);
});
