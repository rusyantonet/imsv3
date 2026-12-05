<script setup lang="ts">
import SemiGauge from '@/components/dashboard/SemiGauge.vue';
import Sparkline from '@/components/dashboard/Sparkline.vue';
import TrendChart from '@/components/dashboard/TrendChart.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface DeviceRow {
    id: string;
    name: string;
    installed: number;
    pending: number;
    not_required: number;
    unrecorded: number;
    target: number;
    percent: number;
}
interface Card {
    value: number;
    delta: number;
    percent: number | null;
    spark: number[];
}

const props = defineProps<{
    totals: { units: number; devices: number; replacements: number };
    unitStatus: { lengkap: number; sebagian: number; belum: number };
    cards: { lengkap: Card; sebagian: Card; belum: Card };
    trend: { dates: string[]; values: number[]; today_total: number };
    overall: { installed: number; target: number; percent: number };
    devices: DeviceRow[];
    topReplaced: { name: string; total: number }[];
}>();

const page = usePage<{ project: { id: string; name: string } | null; [key: string]: unknown }>();
const project = computed(() => page.props.project);

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

const nf = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });

const GREEN = '#16a34a';
const ORANGE = '#f97316';
const RED = '#ef4444';

// goodWhenUp: true = naik bagus, false = turun bagus, null = netral
const cardDefs = [
    { key: 'lengkap', status: 'lengkap', label: 'Lengkap', color: GREEN, goodWhenUp: true as boolean | null },
    { key: 'sebagian', status: 'sebagian', label: 'Pending', color: ORANGE, goodWhenUp: null as boolean | null },
    { key: 'belum', status: 'belum', label: 'Belum Terinstal', color: RED, goodWhenUp: false as boolean | null },
] as const;

const growth = (c: Card, goodWhenUp: boolean | null) => {
    if (c.delta === 0) return { arrow: '', text: 'Tidak berubah', cls: 'text-muted-foreground' };

    const up = c.delta > 0;
    const text = c.percent !== null ? `${nf.format(Math.abs(c.percent))}%` : `${Math.abs(c.delta)} unit`;

    let cls = 'text-orange-500';
    if (goodWhenUp !== null) {
        cls = up === goodWhenUp ? 'text-green-600 dark:text-green-400' : 'text-red-500';
    }

    return { arrow: up ? '▲' : '▼', text, cls };
};

const unitTotal = computed(() => props.unitStatus.lengkap + props.unitStatus.sebagian + props.unitStatus.belum);
const pct = (n: number) => (unitTotal.value > 0 ? Math.round((n / unitTotal.value) * 100) : 0);

const gaugeSegments = computed(() => [
    { key: 'lengkap', value: props.unitStatus.lengkap, color: GREEN },
    { key: 'sebagian', value: props.unitStatus.sebagian, color: ORANGE },
    { key: 'belum', value: props.unitStatus.belum, color: RED },
]);

const legend = computed(() => [
    { status: 'lengkap', label: 'Lengkap', color: GREEN, value: props.unitStatus.lengkap },
    { status: 'sebagian', label: 'Pending', color: ORANGE, value: props.unitStatus.sebagian },
    { status: 'belum', label: 'Belum Terinstal', color: RED, value: props.unitStatus.belum },
]);

const maxReplaced = computed(() => Math.max(1, ...props.topReplaced.map((t) => t.total)));
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <div>
                <h1 class="text-xl font-semibold">Dashboard</h1>
                <p v-if="project" class="break-words text-sm text-muted-foreground">Project {{ project.name }}</p>
            </div>

            <p v-if="totals.units === 0" class="rounded-lg border px-4 py-8 text-center text-sm text-muted-foreground">
                Belum ada unit aktif di project ini. Tambahkan unit di menu Master Unit.
            </p>

            <template v-else>
                <!-- A. Tiga kartu status unit -->
                <div class="grid gap-3 md:grid-cols-3">
                    <Link
                        v-for="def in cardDefs"
                        :key="def.key"
                        :href="route('installations.index', { status: def.status })"
                        class="grid gap-2 rounded-lg border p-4 text-muted-foreground transition-colors hover:bg-muted/40"
                    >
                        <div class="flex items-center gap-2 text-sm">
                            <span class="size-2.5 rounded-full" :style="{ backgroundColor: def.color }" />
                            <span>{{ def.label }}</span>
                        </div>

                        <div class="flex items-end justify-between gap-2">
                            <div class="text-foreground">
                                <span class="text-3xl font-semibold leading-none">{{ cards[def.key].value }}</span>
                                <span class="ml-1 text-sm text-muted-foreground">unit</span>
                            </div>
                            <div class="text-right text-xs">
                                <div class="font-medium" :class="growth(cards[def.key], def.goodWhenUp).cls">
                                    {{ growth(cards[def.key], def.goodWhenUp).arrow }} {{ growth(cards[def.key], def.goodWhenUp).text }}
                                </div>
                                <div class="text-muted-foreground">vs 7 hari lalu</div>
                            </div>
                        </div>

                        <Sparkline :values="cards[def.key].spark" :color="def.color" />
                    </Link>
                </div>

                <!-- B. Progress Keseluruhan + Tren Instalasi -->
                <div class="grid min-w-0 gap-4 xl:grid-cols-3">
                    <div class="grid min-w-0 content-start gap-3 rounded-lg border p-4">
                        <h2 class="font-medium">Progress Keseluruhan</h2>

                        <div class="mx-auto w-full max-w-[18rem] text-foreground">
                            <SemiGauge :segments="gaugeSegments" :center-text="`${pct(unitStatus.lengkap)}%`" center-label="Unit lengkap" />
                        </div>

                        <div class="grid gap-1 border-t pt-3 text-sm">
                            <div class="mb-1 flex justify-between text-xs text-muted-foreground">
                                <span>Total status unit</span>
                                <span>{{ unitTotal }} unit</span>
                            </div>
                            <Link
                                v-for="l in legend"
                                :key="l.status"
                                :href="route('installations.index', { status: l.status })"
                                class="flex items-center justify-between gap-3 rounded-md px-2 py-1.5 hover:bg-muted"
                            >
                                <span class="flex min-w-0 items-center gap-2">
                                    <span class="size-2.5 shrink-0 rounded-full" :style="{ backgroundColor: l.color }" />
                                    <span class="break-words">{{ l.label }}</span>
                                </span>
                                <span class="shrink-0 font-medium">
                                    {{ l.value }} <span class="text-xs font-normal text-muted-foreground">({{ pct(l.value) }}%)</span>
                                </span>
                            </Link>
                        </div>
                    </div>

                    <TrendChart class="xl:col-span-2" :dates="trend.dates" :values="trend.values" :today-total="trend.today_total" />
                </div>

                <!-- E dan F -->
                <div class="grid min-w-0 gap-4 xl:grid-cols-3">
                    <div class="grid min-w-0 content-start gap-3 rounded-lg border p-4 xl:col-span-2">
                        <div>
                            <h2 class="font-medium">Progress Per Device</h2>
                            <p class="text-xs text-muted-foreground">
                                {{ overall.installed }} dari {{ overall.target }} device terpasang &middot; {{ overall.percent }}%
                            </p>
                        </div>

                        <p v-if="devices.length === 0" class="text-sm text-muted-foreground">Belum ada device aktif.</p>

                        <div v-for="d in devices" :key="d.id" class="grid gap-1.5">
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <span class="min-w-0 break-words font-medium">{{ d.name }}</span>
                                <span class="shrink-0 text-xs text-muted-foreground">{{ d.installed }}/{{ d.target }} &middot; {{ d.percent }}%</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                <div class="h-full bg-green-600" :style="{ width: d.percent + '%' }" />
                            </div>
                            <div class="flex flex-wrap gap-x-3 text-xs text-muted-foreground">
                                <span v-if="d.pending > 0">{{ d.pending }} pending</span>
                                <span v-if="d.unrecorded > 0">{{ d.unrecorded }} belum dicatat</span>
                                <span v-if="d.not_required > 0">{{ d.not_required }} tidak diperlukan</span>
                            </div>
                        </div>
                    </div>

                    <div class="grid min-w-0 content-start gap-3 rounded-lg border p-4">
                        <h2 class="font-medium">Device Paling Sering Diganti</h2>

                        <p v-if="topReplaced.length === 0" class="text-sm text-muted-foreground">Belum ada penggantian tercatat.</p>

                        <div v-for="(t, i) in topReplaced" :key="t.name" class="grid gap-1.5">
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <span class="min-w-0 break-words"><span class="text-muted-foreground">{{ i + 1 }}.</span> {{ t.name }}</span>
                                <span class="shrink-0 font-medium">{{ t.total }}&times;</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                <div class="h-full bg-sky-500" :style="{ width: (t.total / maxReplaced) * 100 + '%' }" />
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
