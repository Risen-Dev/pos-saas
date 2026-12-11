const focusableSelector =
    'button:not([disabled]),a[href],input:not([type="hidden"]):not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex="0"]';
const dialogAnimations = new WeakMap();

function resolveDialog(target) {
    return typeof target === "string"
        ? document.getElementById(target)
        : target;
}

function motionIsReduced() {
    return window.matchMedia?.("(prefers-reduced-motion: reduce)").matches;
}

function animateDialog(target, opening) {
    const dialog = resolveDialog(target);
    if (!(dialog instanceof HTMLElement)) return;

    const previous = dialogAnimations.get(dialog);
    previous?.forEach((animation) => animation.cancel());
    if (opening) {
        if (!dialog.classList.contains("hidden")) return;
        dialog.classList.remove("hidden");
    } else if (dialog.classList.contains("hidden")) {
        return;
    }

    if (motionIsReduced() || typeof dialog.animate !== "function") {
        if (!opening) dialog.classList.add("hidden");
        return;
    }

    const panel = dialog.firstElementChild;
    const duration = opening ? 180 : 150;
    const easing = opening ? "cubic-bezier(0.2, 0.7, 0.2, 1)" : "ease-in";
    const animations = [
        dialog.animate(
            opening
                ? [{ opacity: 0 }, { opacity: 1 }]
                : [{ opacity: 1 }, { opacity: 0 }],
            { duration, easing, fill: "both" },
        ),
    ];
    if (panel instanceof HTMLElement) {
        animations.push(
            panel.animate(
                opening
                    ? [
                          {
                              opacity: 0,
                              transform: "translateY(6px) scale(.98)",
                          },
                          { opacity: 1, transform: "translateY(0) scale(1)" },
                      ]
                    : [
                          { opacity: 1, transform: "translateY(0) scale(1)" },
                          {
                              opacity: 0,
                              transform: "translateY(4px) scale(.985)",
                          },
                      ],
                { duration, easing, fill: "both" },
            ),
        );
    }
    dialogAnimations.set(dialog, animations);

    if (!opening) {
        Promise.allSettled(
            animations.map((animation) => animation.finished),
        ).then(() => {
            if (dialogAnimations.get(dialog) !== animations) return;
            dialog.classList.add("hidden");
            animations.forEach((animation) => animation.cancel());
            dialogAnimations.delete(dialog);
        });
    }
}

window.openGrowposDialog = (target) => animateDialog(target, true);
window.closeGrowposDialog = (target) => animateDialog(target, false);
window.openGrowposDeleteDialog = (trigger, target) => {
    const dialog = resolveDialog(target);
    const form = dialog?.querySelector("[data-dialog-delete-form]");
    const name = dialog?.querySelector("[data-dialog-delete-name]");
    const action = trigger?.dataset.deleteUrl;
    if (!dialog || !form || !action) return;

    form.action = action;
    if (name) name.textContent = trigger.dataset.deleteName || "";
    window.openGrowposDialog(dialog);
};

export function initDialogs(root = document) {
    const dialogs = [...root.querySelectorAll("[data-dialog]")];
    const portalTargets = [
        ...root.querySelectorAll("[data-dialog], [data-dialog-portal]"),
    ];
    const portaled = [];
    let portalFrame = 0;
    let portalAttempts = 0;
    // Pindahkan dialog ke <body> hanya setelah komponen Alpine induknya hidup.
    // Kalau dipindah lebih dulu (mis. growPos masih di-import secara async),
    // dialog kehilangan scope induk dan x-show="modal" tidak pernah tampil.
    const portalWhenReady = (elements) => {
        const waiting = [];
        for (const element of elements) {
            if (!element.isConnected || element.parentElement === document.body)
                continue;

            const host = element.parentElement?.closest("[x-data]");
            if (host && !host._x_dataStack && portalAttempts < 120) {
                waiting.push(element);
                continue;
            }

            const releaseScope = window.Alpine?.addScopeToNode(
                element,
                {},
                element,
            );
            document.body.append(element);
            element.dataset.dialogPortalized = "true";
            portaled.push({ element, releaseScope });
        }

        if (waiting.length) {
            portalAttempts += 1;
            portalFrame = requestAnimationFrame(() => portalWhenReady(waiting));
        }
    };
    portalWhenReady(portalTargets);

    let active = null;
    let previousFocus = null;
    let previousOverflow = "";
    let background = [];
    const visible = (element) =>
        element.getClientRects().length > 0 &&
        getComputedStyle(element).display !== "none";
    const focusables = (dialog) =>
        [...dialog.querySelectorAll(focusableSelector)].filter(visible);
    const restore = () => {
        for (const [element, inert] of background) element.inert = inert;
        background = [];
        document.body.style.overflow = previousOverflow;
    };
    for (const [index, dialog] of dialogs.entries()) {
        dialog.setAttribute("role", "dialog");
        dialog.setAttribute("aria-modal", "true");
        dialog.tabIndex = -1;
        const heading = dialog.querySelector("h1,h2,h3,h4");
        if (heading) {
            heading.id ||= `growpos-dialog-heading-${index}`;
            dialog.setAttribute("aria-labelledby", heading.id);
        }
        for (const button of dialog.querySelectorAll("button")) {
            if (
                !button.textContent.trim() &&
                !button.getAttribute("aria-label")
            ) {
                button.setAttribute(
                    "aria-label",
                    button.title || "Tutup dialog",
                );
            }
        }
    }
    const update = () => {
        const next = dialogs.find(visible) || null;
        if (next === active) return;
        const wasActive = active;
        if (active) restore();
        active = next;
        if (!active) {
            if (previousFocus?.isConnected) previousFocus.focus();
            return;
        }
        if (!wasActive) previousFocus = document.activeElement;
        previousOverflow = document.body.style.overflow;
        document.body.style.overflow = "hidden";
        // Inert siblings along the ancestor path, never the dialog's ancestor.
        for (
            let node = active;
            node.parentElement && node !== document.body;
            node = node.parentElement
        ) {
            for (const sibling of node.parentElement.children) {
                if (sibling !== node && sibling instanceof HTMLElement) {
                    background.push([sibling, sibling.inert]);
                    sibling.inert = true;
                }
            }
        }
        (focusables(active)[0] || active).focus();
    };
    const observer = new MutationObserver(update);
    for (const dialog of dialogs) {
        observer.observe(dialog, {
            attributes: true,
            attributeFilter: ["class", "style", "hidden"],
        });
    }
    const onKeydown = (event) => {
        if (!active) return;
        if (event.key === "Escape") {
            const close = [...active.querySelectorAll("button")].find(
                (button) =>
                    button.hasAttribute("data-dialog-close") ||
                    /(?:Tutup|Batal|×)/i.test(
                        button.textContent +
                            " " +
                            button.getAttribute("aria-label"),
                    ),
            );
            if (close && !close.disabled) {
                event.preventDefault();
                close.click();
            }
        }
        if (event.key === "Tab") {
            const nodes = focusables(active);
            if (!nodes.length) {
                event.preventDefault();
                active.focus();
                return;
            }
            const first = nodes[0];
            const last = nodes.at(-1);
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    };
    document.addEventListener("keydown", onKeydown);
    update();

    return () => {
        cancelAnimationFrame(portalFrame);
        observer.disconnect();
        document.removeEventListener("keydown", onKeydown);
        if (active) restore();
        active = null;
        for (const { element, releaseScope } of portaled) {
            releaseScope?.();
            element.remove();
        }
    };
}
