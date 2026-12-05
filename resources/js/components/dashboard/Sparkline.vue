<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    values: number[];
    color: string;
}>();

const W = 100;
const H = 32;
const PAD = 3;

const pts = computed(() => {
    const v = props.values;
    if (v.length < 2) return [] as [number, number][];

    const min = Math.min(...v);
    const max = Math.max(...v);
    const span = max - min;

    return v.map((n, i): [number, number] => [
        (i / (v.length - 1)) * W,
        span === 0 ? H / 2 : PAD + (1 - (n - min) / span) * (H - 2 * PAD),
    ]);
});

const line = computed(() => pts.value.map((p) => `${p[0].toFixed(2)},${p[1].toFixed(2)}`).join(' '));
const area = computed(() => (pts.value.length ? `0,${H} ${line.value} ${W},${H}` : ''));
</script>

<template>
    <svg :viewBox="`0 0 ${W} ${H}`" preserveAspectRatio="none" class="block h-10 w-full" aria-hidden="true">
        <template v-if="pts.length">
            <polygon :points="area" :fill="color" fill-opacity="0.15" />
            <polyline
                :points="line"
                fill="none"
                :stroke="color"
                stroke-width="2"
                stroke-linejoin="round"
                stroke-linecap="round"
                vector-effect="non-scaling-stroke"
            />
        </template>
        <line v-else x1="0" :y1="H / 2" :x2="W" :y2="H / 2" stroke="currentColor" stroke-opacity="0.2" stroke-width="1" vector-effect="non-scaling-stroke" />
    </svg>
</template>
