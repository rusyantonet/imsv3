<script setup lang="ts">
import { computed } from 'vue';

interface Segment {
    key: string;
    value: number;
    color: string;
}

const props = defineProps<{
    segments: Segment[];
    centerText: string;
    centerLabel: string;
}>();

const CX = 100;
const CY = 100;
const R = 80;
const SW = 18;
const GAP = 0.012; // celah antar segmen (pecahan dari setengah lingkaran)

// f = 0 (kiri) ... 1 (kanan), busur melewati bagian atas
const point = (f: number): [number, number] => {
    const a = Math.PI * (1 - f);
    return [CX + R * Math.cos(a), CY - R * Math.sin(a)];
};


const arc = (a: number, b: number) => {
    const [x1, y1] = point(a);
    const [x2, y2] = point(b);
    const large = 0;
    return `M ${x1.toFixed(2)} ${y1.toFixed(2)} A ${R} ${R} 0 ${large} 1 ${x2.toFixed(2)} ${y2.toFixed(2)}`;
};


const paths = computed(() => {
    const total = props.segments.reduce((s, x) => s + x.value, 0);
    if (total <= 0) return [] as { key: string; d: string; color: string }[];

    const active = props.segments.filter((s) => s.value > 0);
    let cursor = 0;

    return active.map((s, i) => {
        const len = s.value / total;
        let a = cursor;
        let b = cursor + len;
        cursor = b;

        if (active.length > 1) {
            if (i > 0) a += GAP / 2;
            if (i < active.length - 1) b -= GAP / 2;
        }

        return { key: s.key, d: arc(a, Math.max(b, a + 0.002)), color: s.color };
    });
});
</script>

<template>
    <svg viewBox="0 0 200 112" class="block h-auto w-full" role="img" :aria-label="`${centerText} ${centerLabel}`">
        <path :d="arc(0, 1)" fill="none" stroke="currentColor" stroke-opacity="0.1" :stroke-width="SW" />
        <path v-for="p in paths" :key="p.key" :d="p.d" fill="none" :stroke="p.color" :stroke-width="SW" stroke-linecap="butt" />
        <text x="100" y="88" text-anchor="middle" font-size="26" font-weight="600" class="fill-current">{{ centerText }}</text>
        <text x="100" y="106" text-anchor="middle" font-size="10" class="fill-current" opacity="0.6">{{ centerLabel }}</text>
    </svg>
</template>
