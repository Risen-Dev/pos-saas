@props(['choose'])
{{-- Kanvas denah meja. Dipakai di dalam elemen x-data="floorPlan(...)"; $choose adalah ekspresi Alpine saat meja (variabel "spot") dipilih. --}}
<div {{ $attributes->class('space-y-3') }}>
    <div x-show="areas.length > 1" class="flex flex-wrap gap-2" role="tablist" aria-label="Area denah">
        <template x-for="name in areas" :key="name">
            <button type="button" role="tab" class="px-3 text-sm font-semibold border rounded-full min-h-9"
                :class="area === name ? 'bg-brand-forest border-brand-forest text-white' : 'bg-surface-0 border-border-200 text-ink-900 hover:bg-surface-100'"
                :aria-selected="(area === name).toString()" @click="area = name" x-text="name"></button>
        </template>
    </div>
    <div x-ref="canvas" data-testid="floor-plan"
        class="relative w-full overflow-hidden border rounded-xl border-border-200 bg-surface-100 [aspect-ratio:16/10] touch-none select-none"
        :class="editing && 'border-dashed border-brand-forest bg-[radial-gradient(circle,_rgb(0_0_0_/_0.08)_1px,_transparent_1px)] [background-size:24px_24px]'"
        @pointermove="moveDrag($event)" @pointerup="endDrag()" @pointercancel="endDrag()">
        <template x-for="spot in visible" :key="spot.id">
            <button type="button" x-effect="place($el, spot)" data-testid="floor-plan-table"
                class="absolute flex flex-col items-center justify-center min-w-0 p-1 overflow-hidden text-center border-2 shadow-sm transition-shadow focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-lime"
                :class="[
                    spot.shape === 'round' ? 'rounded-full' : 'rounded-lg',
                    spot.busy ? 'bg-brand-forest border-brand-forest text-white' : 'bg-surface-0 border-border-200 text-ink-900 hover:border-brand-forest',
                    editing ? 'cursor-grab active:cursor-grabbing' : 'cursor-pointer',
                    editing && selectedId === spot.id ? 'ring-2 ring-offset-2 ring-brand-forest' : '',
                ]"
                :aria-label="'Meja ' + spot.name + (spot.busy ? ', terisi' + (spot.since ? ' sejak ' + spot.since : '') : ', kosong')"
                @pointerdown="startDrag($event, spot)"
                @click="if (editing) { selectedId = spot.id } else { {!! $choose !!} }"
                @keydown.arrow-left.prevent="nudge(spot, -10, 0)" @keydown.arrow-right.prevent="nudge(spot, 10, 0)"
                @keydown.arrow-up.prevent="nudge(spot, 0, -16)" @keydown.arrow-down.prevent="nudge(spot, 0, 16)">
                <span class="text-sm font-semibold leading-none truncate max-w-full sm:text-base tabular-nums" x-text="spot.name"></span>
                <span class="hidden mt-1 text-[10px] leading-none sm:block" :class="spot.busy ? 'text-white/80' : 'text-ink-700'"
                    x-text="spot.busy ? (spot.since ? 'Sejak ' + spot.since : 'Terisi') : (spot.seats ? spot.seats + ' kursi' : 'Kosong')"></span>
            </button>
        </template>
        <p x-show="!visible.length" class="absolute inset-0 grid text-sm place-items-center text-ink-700">Belum ada meja di area ini.</p>
    </div>
    <div class="flex flex-wrap items-center gap-4 text-xs text-ink-700">
        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 border-2 rounded-sm border-border-200 bg-surface-0"></span>Kosong</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-brand-forest"></span>Terisi</span>
    </div>
</div>
