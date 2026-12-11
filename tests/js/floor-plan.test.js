import test from "node:test";
import assert from "node:assert/strict";
import {
    autoLayout,
    clampPosition,
    areasOf,
} from "../../resources/js/floor-plan.js";

test("positions stay inside the canvas for every shape", () => {
    assert.deepEqual(clampPosition(-40, 2000, "square"), { x: 0, y: 824 });
    assert.deepEqual(clampPosition(950, 10, "wide"), { x: 780, y: 10 });
});

test("tables without a position are laid out in rows after placed ones", () => {
    const laid = autoLayout([
        { id: 1, x: 500, y: 500, shape: "round" },
        { id: 2, x: null, y: null, shape: "square" },
        { id: 3, shape: "square" },
    ]);
    assert.deepEqual(
        laid.map((t) => [t.x, t.y]),
        [
            [500, 500],
            [30, 40],
            [190, 40],
        ],
    );
});

test("areas keep their first-seen order", () => {
    assert.deepEqual(
        areasOf([{ area: "Teras" }, { area: "Dalam" }, { area: "Teras" }]),
        ["Teras", "Dalam"],
    );
});
