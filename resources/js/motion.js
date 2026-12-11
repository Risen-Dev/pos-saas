import { gsap } from "gsap";

const EASE = "power3.out";

export const reducedMotion = () =>
    Boolean(window.matchMedia?.("(prefers-reduced-motion: reduce)").matches);

let splashDone = Promise.resolve();

const HIDDEN_PROPS = "opacity,visibility,transform";

// Batas aman: apa pun yang terjadi, konten tidak boleh tetap tersembunyi.
function revealSoon(targets, ms = 2200) {
    const timer = setTimeout(() => {
        gsap.killTweensOf(targets);
        gsap.set(targets, { clearProps: HIDDEN_PROPS });
    }, ms);
    return () => clearTimeout(timer);
}

// Kartu yang ditandai data-motion-stagger muncul bergantian.
// Di dalam aplikasi langsung dianimasikan saat halaman tampil; di landing saat masuk layar.
export function initPageMotion(root = document) {
    if (reducedMotion()) return () => {};

    const groups = root.querySelectorAll("[data-motion-stagger]");
    if (!groups.length) return () => {};

    const main =
        root instanceof Element
            ? root.closest("#main-content")
            : document.querySelector("#main-content");
    const insideApp = Boolean(
        main && getComputedStyle(main).overflowY !== "visible",
    );

    if (insideApp || typeof window.IntersectionObserver !== "function") {
        const items = [...groups].flatMap((group) =>
            [...group.children].filter(
                (item) => !item.hasAttribute("data-motion-ignore"),
            ),
        );
        gsap.set(items, { autoAlpha: 0, y: 18 });
        const cancelSafety = revealSoon(items);
        splashDone.then(() =>
            gsap.to(items, {
                autoAlpha: 1,
                y: 0,
                duration: 0.6,
                ease: EASE,
                delay: 0.1,
                stagger: 0.06,
                clearProps: HIDDEN_PROPS,
            }),
        );
        return () => {
            cancelSafety();
            gsap.killTweensOf(items);
            gsap.set(items, { clearProps: HIDDEN_PROPS });
        };
    }

    // Landing: animasi saat bagian masuk layar (scroll dokumen).
    const items = [];
    const observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (!entry.isIntersecting) continue;
                const item = entry.target;
                observer.unobserve(item);
                splashDone.then(() =>
                    gsap.to(item, {
                        autoAlpha: 1,
                        y: 0,
                        duration: 0.7,
                        ease: EASE,
                        delay: Number(item.dataset.motionIndex || 0) * 0.07,
                        clearProps: HIDDEN_PROPS,
                    }),
                );
            }
        },
        { threshold: 0.08, rootMargin: "0px 0px -24px 0px" },
    );

    for (const group of groups) {
        [...group.children]
            .filter((item) => !item.hasAttribute("data-motion-ignore"))
            .forEach((item, index) => {
                item.dataset.motionIndex = String(Math.min(index, 5));
                items.push(item);
                observer.observe(item);
            });
    }
    gsap.set(items, { autoAlpha: 0, y: 22 });

    return () => {
        observer.disconnect();
        gsap.killTweensOf(items);
        gsap.set(items, { clearProps: HIDDEN_PROPS });
    };
}

// Sebelum Turbo menyimpan salinan halaman, kembalikan semua elemen ke kondisi terlihat
// supaya salinan yang dipulihkan nanti tidak membawa elemen tersembunyi.
export function resetMotion(root = document) {
    const hidden = root.querySelectorAll(
        "[data-motion-stagger] > *, .growpos-enter, [data-hero-enter], [data-hero-preview], [data-hero-float], [data-page-context] *[style*='opacity'], [data-page-context] *[style*='visibility']",
    );
    gsap.killTweensOf(hidden);
    gsap.set(hidden, { clearProps: HIDDEN_PROPS });
}

function enterContainer(page) {
    let node = [...page.children].find(
        (element) =>
            element.children.length &&
            !element.matches(
                "script, template, [hidden], #form-error-summary, [data-page-skeleton]",
            ) &&
            getComputedStyle(element).position !== "fixed",
    );
    // Turun selama hanya ada satu pembungkus, lalu pakai anak-anaknya sebagai blok.
    while (node && node.children.length === 1) node = node.firstElementChild;
    return node;
}

const visibleBlock = (element) => {
    if (element.matches("script, template, [x-cloak], [hidden]")) return false;
    const style = getComputedStyle(element);
    return style.display !== "none" && style.position !== "fixed";
};

// Blok utama halaman (header, kartu ringkasan, tabel) muncul bergantian setiap ganti halaman.
// Layar kasir dilewati supaya alur jualan tetap instan.
export function initPageEnter(root = document) {
    if (reducedMotion()) return () => {};
    const page =
        root instanceof Element && root.matches("[data-page-context]")
            ? root
            : root.querySelector?.("[data-page-context]");
    if (!page || page.querySelector('[x-data="growPos"]')) return () => {};

    const container = enterContainer(page);
    if (!container) return () => {};

    const blocks = [...container.children]
        .filter(visibleBlock)
        .filter((block) => !block.hasAttribute("data-motion-stagger"))
        .slice(0, 12);
    const grid = container.querySelector(
        ":scope > .grid, :scope > * > .grid, :scope > * > * > .grid",
    );
    const cards =
        grid && !grid.hasAttribute("data-motion-stagger")
            ? [...grid.children].filter(visibleBlock).slice(0, 10)
            : [];
    const targets = blocks.filter((block) => block !== grid);

    gsap.set([...targets, ...cards], { autoAlpha: 0, y: 16 });
    const cancelSafety = revealSoon([...targets, ...cards]);
    let timeline;
    splashDone.then(() => {
        timeline = gsap.timeline({ defaults: { ease: EASE, duration: 0.55 } });
        timeline.to(targets, {
            autoAlpha: 1,
            y: 0,
            stagger: 0.06,
            clearProps: "opacity,visibility,transform",
        });
        if (cards.length) {
            timeline.to(
                cards,
                {
                    autoAlpha: 1,
                    y: 0,
                    stagger: 0.05,
                    clearProps: "opacity,visibility,transform",
                },
                0.08,
            );
        }
    });

    return () => {
        cancelSafety();
        timeline?.progress(1).kill();
        gsap.set([...targets, ...cards], {
            clearProps: "opacity,visibility,transform",
        });
    };
}

// Hero landing: judul, teks, tombol, lalu preview kasir masuk berurutan.
export function initHeroMotion() {
    const items = gsap.utils.toArray("[data-hero-enter]");
    if (!items.length) return;
    if (reducedMotion()) {
        gsap.set(items, { autoAlpha: 1 });
        return;
    }
    const preview = document.querySelector("[data-hero-preview]");
    const floating = gsap.utils.toArray("[data-hero-float]");
    splashDone.then(() => {
        const timeline = gsap.timeline({ defaults: { ease: EASE } });
        timeline
            .fromTo(
                items,
                { autoAlpha: 0, y: 28 },
                { autoAlpha: 1, y: 0, duration: 0.8, stagger: 0.09 },
            )
            .fromTo(
                preview,
                { autoAlpha: 0, y: 40, rotate: 1.5 },
                {
                    autoAlpha: 1,
                    y: 0,
                    rotate: 0,
                    duration: 1,
                    ease: "expo.out",
                },
                0.2,
            )
            .fromTo(
                floating,
                { autoAlpha: 0, scale: 0.85, y: 12 },
                {
                    autoAlpha: 1,
                    scale: 1,
                    y: 0,
                    duration: 0.6,
                    stagger: 0.15,
                    ease: "back.out(1.7)",
                },
                0.65,
            );
        floating.forEach((element, index) =>
            gsap.to(element, {
                y: index ? 8 : -8,
                duration: 2.6 + index * 0.4,
                ease: "sine.inOut",
                repeat: -1,
                yoyo: true,
                delay: 1.4,
            }),
        );
    });
}

// Splash muncul sekali per sesi browser lalu menghilang setelah halaman siap.
export function initSplash() {
    const splash = document.getElementById("growpos-splash");
    if (!splash) return splashDone;
    if (document.documentElement.classList.contains("growpos-splash-seen")) {
        splash.remove();
        return splashDone;
    }

    splashDone = new Promise((resolve) => {
        const hide = () => {
            const wait = Math.max(0, 750 - performance.now()) / 1000;
            gsap.timeline({
                delay: wait,
                onComplete: () => {
                    document.documentElement.classList.add(
                        "growpos-splash-seen",
                    );
                    splash.remove();
                },
            })
                .to(splash, {
                    autoAlpha: 0,
                    scale: 1.04,
                    duration: 0.45,
                    ease: "power2.inOut",
                })
                .call(resolve, [], 0.2);
        };
        if (document.readyState === "complete") hide();
        else window.addEventListener("load", hide, { once: true });
    });
    return splashDone;
}
