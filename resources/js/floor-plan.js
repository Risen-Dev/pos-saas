// Denah meja. Posisi disimpan per mil (0–1000) dari lebar dan tinggi kanvas area,
// jadi denah yang sama tampil proporsional di ponsel maupun desktop.

// Kanvas 16:10: kotak "square" lebar 110‰ dan tinggi 176‰ tampil persegi.
export const CANVAS_RATIO = 1.6;
export const SHAPES = {
    square: { w: 110, h: 176 },
    round: { w: 110, h: 176 },
    wide: { w: 220, h: 176 },
};
const COLUMNS = 6;

export function shapeSize(shape) {
    return SHAPES[shape] || SHAPES.square;
}

export function clampPosition(x, y, shape) {
    const { w, h } = shapeSize(shape);
    return {
        x: Math.round(Math.min(Math.max(0, x), 1000 - w)),
        y: Math.round(Math.min(Math.max(0, y), 1000 - h)),
    };
}

/** Meja tanpa posisi ditata rapi baris demi baris setelah meja yang sudah punya posisi. */
export function autoLayout(tables) {
    let slot = 0;
    return tables.map((table) => {
        if (Number.isInteger(table.x) && Number.isInteger(table.y)) {
            return {
                ...table,
                ...clampPosition(table.x, table.y, table.shape),
            };
        }
        const col = slot % COLUMNS;
        const row = Math.floor(slot / COLUMNS) % 4;
        slot++;
        return {
            ...table,
            ...clampPosition(30 + col * 160, 40 + row * 240, table.shape),
        };
    });
}

export function areasOf(tables) {
    return [...new Set(tables.map((t) => t.area || "Semua meja"))];
}

export default function floorPlan(options = {}) {
    return {
        tables: [],
        area: "",
        editing: false,
        dirty: false,
        saving: false,
        selectedId: null,
        drag: null,
        planUrl: options.planUrl || null,
        layoutUrl: options.layoutUrl || null,
        csrf: options.csrf || "",
        init() {
            this.load(options.tables || []);
        },
        load(tables) {
            const selectedArea = this.area;
            this.tables = autoLayout(tables);
            const areas = this.areas;
            this.area = areas.includes(selectedArea)
                ? selectedArea
                : areas[0] || "";
        },
        async refresh() {
            if (!this.planUrl || this.editing || !navigator.onLine) return;
            try {
                const response = await fetch(this.planUrl, {
                    headers: { Accept: "application/json" },
                    credentials: "same-origin",
                });
                if (response.ok) this.load((await response.json()).tables);
            } catch {
                // Tetap pakai data saat halaman dimuat bila jaringan putus.
            }
        },
        get areas() {
            return areasOf(this.tables);
        },
        get visible() {
            return this.tables.filter((t) => t.area === this.area);
        },
        get selected() {
            return this.tables.find((t) => t.id === this.selectedId) || null;
        },
        // Posisi diatur lewat JS (bukan atribut style) karena tampilan memakai kelas Tailwind saja.
        place(el, table) {
            const { w, h } = shapeSize(table.shape);
            Object.assign(el.style, {
                left: `${table.x / 10}%`,
                top: `${table.y / 10}%`,
                width: `${w / 10}%`,
                height: `${h / 10}%`,
            });
        },
        startDrag(event, table) {
            if (!this.editing) return;
            this.selectedId = table.id;
            const rect = this.$refs.canvas.getBoundingClientRect();
            this.drag = {
                id: table.id,
                rect,
                startX: event.clientX,
                startY: event.clientY,
                x: table.x,
                y: table.y,
            };
            event.currentTarget.setPointerCapture?.(event.pointerId);
            event.preventDefault();
        },
        moveDrag(event) {
            if (!this.drag) return;
            const table = this.tables.find((t) => t.id === this.drag.id);
            const dx =
                ((event.clientX - this.drag.startX) / this.drag.rect.width) *
                1000;
            const dy =
                ((event.clientY - this.drag.startY) / this.drag.rect.height) *
                1000;
            Object.assign(
                table,
                clampPosition(this.drag.x + dx, this.drag.y + dy, table.shape),
            );
            this.dirty = true;
        },
        endDrag() {
            this.drag = null;
        },
        nudge(table, dx, dy) {
            if (!this.editing) return;
            Object.assign(
                table,
                clampPosition(table.x + dx, table.y + dy, table.shape),
            );
            this.selectedId = table.id;
            this.dirty = true;
        },
        setShape(shape) {
            const table = this.selected;
            if (!table) return;
            table.shape = shape;
            Object.assign(table, clampPosition(table.x, table.y, shape));
            this.dirty = true;
        },
        tidy() {
            this.tables = autoLayout(
                this.tables.map((t) =>
                    t.area === this.area ? { ...t, x: null, y: null } : t,
                ),
            );
            this.dirty = true;
        },
        async save() {
            if (this.saving || !this.layoutUrl) return;
            this.saving = true;
            try {
                const response = await fetch(this.layoutUrl, {
                    method: "PATCH",
                    credentials: "same-origin",
                    headers: {
                        Accept: "application/json",
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": this.csrf,
                    },
                    body: JSON.stringify({
                        tables: this.tables.map((t) => ({
                            id: t.id,
                            x: t.x,
                            y: t.y,
                            shape: t.shape,
                        })),
                    }),
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok)
                    throw new Error(
                        result.message || "Denah belum tersimpan. Coba lagi.",
                    );
                this.dirty = false;
                this.editing = false;
                window.growposToast?.(
                    result.message || "Denah meja tersimpan.",
                );
            } catch (error) {
                window.growposToast?.(error.message, "error");
            } finally {
                this.saving = false;
            }
        },
    };
}
