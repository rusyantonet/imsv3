<script setup lang="ts">
import FlashMessage from '@/components/FlashMessage.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { FileDown, Printer } from 'lucide-vue-next';

interface Row {
    id: string;
    unit_no: string;
    type: string;
    installation_id: string | null;
    installed_at: string | null;
    installed_count: number;
    not_required_count: number;
}
interface PageLink {
    url: string | null;
    label: string;
    active: boolean;
}
interface Paginated<T> {
    data: T[];
    links: PageLink[];
    total: number;
    last_page: number;
}
interface Shared {
    can: Record<string, boolean>;
    [key: string]: unknown;
}

const props = defineProps<{
    units: Paginated<Row>;
    filters: { q: string; status: string };
    totalDevices: number;
}>();

const page = usePage<Shared>();
const can = computed(() => page.props.can ?? {});

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Instalasi', href: '/installations' }];

// PDF detail semua unit mengikuti pencarian dan filter yang sedang aktif di layar
const pdfHref = computed(() => {
    const query: Record<string, string> = {};
    if (props.filters.q) query.q = props.filters.q;
    if (props.filters.status) query.status = props.filters.status;
    return route('reports.units.pdf', query);
});

const q = ref(props.filters.q);
const status = ref(props.filters.status);

const apply = () => {
    const query: Record<string, string> = {};
    if (q.value) query.q = q.value;
    if (status.value) query.status = status.value;
    router.get(route('installations.index'), query, { preserveState: true, replace: true });
};

let timer: ReturnType<typeof setTimeout> | undefined;
watch(q, () => {
    clearTimeout(timer);
    timer = setTimeout(apply, 300);
});
watch(status, apply);

// Status ditentukan dari jumlah device terpasang (sama dengan aturan filter di server)
const statusOf = (r: Row): 'belum' | 'sebagian' | 'lengkap' => {
    const done = r.installed_count + r.not_required_count;
    if (props.totalDevices > 0 && done >= props.totalDevices) return 'lengkap';
    if (r.installed_count === 0) return 'belum';
    return 'sebagian';
};
const statusLabel = { belum: 'Belum', sebagian: 'Sebagian', lengkap: 'Lengkap' };
const statusClass = {
    belum: 'bg-muted text-muted-foreground',
    sebagian: 'bg-amber-500/15 text-amber-700 dark:text-amber-400',
    lengkap: 'bg-green-600/10 text-green-700 dark:text-green-400',
};

// Device "tidak diperlukan" tidak dihitung sebagai target
const applicable = (r: Row) => Math.max(0, props.totalDevices - r.not_required_count);
const percent = (r: Row) => {
    const need = applicable(r);
    if (need > 0) return Math.min(100, Math.round((r.installed_count / need) * 100));
    return r.not_required_count > 0 ? 100 : 0;
};
const progressText = (r: Row) =>
    `${r.installed_count}/${applicable(r)}` + (r.not_required_count > 0 ? ` · ${r.not_required_count} tidak diperlukan` : '');

const formatDate = (d: string | null) => {
    if (!d) return '-';
    const [y, m, day] = d.split('-');
    return `${day}-${m}-${y}`;
};

// Isi: unit belum punya data dan user boleh mengisi. Selain itu: Detail.
const isFill = (r: Row) => !!can.value.writeInstall && !r.installation_id;
const target = (r: Row) => (isFill(r) ? route('installations.form', r.id) : route('installations.show', r.id));
</script>

<template>

    <Head title="Instalasi" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashMessage />

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold">Instalasi</h1>
                    <p class="text-sm text-muted-foreground">{{ units.total }} unit &middot; {{ totalDevices }} device
                        aktif per unit</p>
                </div>
                <div class="flex items-center gap-2">
                    <TooltipProvider>
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button as-child size="icon" variant="outline" aria-label="Unduh PDF">
                                    <a :href="pdfHref">
                                        <FileDown />
                                    </a>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>
                                Laporan detail semua unit yang punya data instalasi (mengikuti pencarian dan filter di
                                layar)
                            </TooltipContent>
                        </Tooltip>

                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button as-child size="icon" variant="outline" aria-label="Unduh Excel">
                                    <a :href="route('reports.installations.xlsx')">
                                        <Printer />
                                    </a>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Unduh Excel</TooltipContent>
                        </Tooltip>
                    </TooltipProvider>
                </div>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row">
                <Input v-model="q" placeholder="Cari nomor unit atau tipe..." class="w-full sm:max-w-sm" />
                <select v-model="status"
                    class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 sm:w-auto">
                    <option value="">Semua status</option>
                    <option value="belum">Belum</option>
                    <option value="sebagian">Sebagian</option>
                    <option value="lengkap">Lengkap</option>
                </select>
            </div>

            <p v-if="units.data.length === 0"
                class="rounded-lg border px-4 py-8 text-center text-sm text-muted-foreground">
                Tidak ada unit.
            </p>

            <!-- Layar kecil: satu kartu per unit -->
            <div v-else class="grid gap-3 lg:hidden">
                <div v-for="r in units.data" :key="r.id" class="grid gap-2 rounded-lg border p-4 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="break-words font-medium">{{ r.unit_no }}</div>
                            <div class="text-muted-foreground">{{ r.type || 'Tipe belum diisi' }}</div>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs" :class="statusClass[statusOf(r)]">
                            {{ statusLabel[statusOf(r)] }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-muted">
                            <div class="h-full bg-green-600" :style="{ width: percent(r) + '%' }" />
                        </div>
                        <span class="shrink-0 text-xs text-muted-foreground">{{ progressText(r) }}</span>
                    </div>

                    <div class="text-xs text-muted-foreground">Tanggal: {{ formatDate(r.installed_at) }}</div>

                    <Button as-child size="sm" :variant="isFill(r) ? 'default' : 'outline'" class="mt-1 w-full">
                        <Link :href="target(r)">{{ isFill(r) ? 'Isi' : 'Detail' }}</Link>
                    </Button>
                </div>
            </div>

            <!-- Layar lebar: tabel -->
            <div v-if="units.data.length > 0" class="hidden overflow-x-auto rounded-lg border lg:block">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-2 font-medium">Unit</th>
                            <th class="px-4 py-2 font-medium">Tipe</th>
                            <th class="px-4 py-2 font-medium">Tanggal</th>
                            <th class="px-4 py-2 font-medium">Progres</th>
                            <th class="px-4 py-2 font-medium">Status</th>
                            <th class="px-4 py-2 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in units.data" :key="r.id" class="border-t">
                            <td class="px-4 py-2 font-medium">{{ r.unit_no }}</td>
                            <td class="px-4 py-2">{{ r.type || '-' }}</td>
                            <td class="px-4 py-2">{{ formatDate(r.installed_at) }}</td>
                            <td class="px-4 py-2">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 w-24 overflow-hidden rounded-full bg-muted">
                                        <div class="h-full bg-green-600" :style="{ width: percent(r) + '%' }" />
                                    </div>
                                    <span class="text-xs text-muted-foreground">{{ progressText(r) }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-2">
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="statusClass[statusOf(r)]">
                                    {{ statusLabel[statusOf(r)] }}
                                </span>
                            </td>
                            <td class="px-4 py-2">
                                <div class="flex justify-end">
                                    <Button as-child size="sm" :variant="isFill(r) ? 'default' : 'outline'">
                                        <Link :href="target(r)">{{ isFill(r) ? 'Isi' : 'Detail' }}</Link>
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="units.last_page > 1" class="flex flex-wrap gap-1">
                <template v-for="(link, i) in units.links" :key="i">
                    <Link v-if="link.url" :href="link.url" preserve-scroll class="rounded-md border px-3 py-2 text-sm"
                        :class="link.active ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'"
                        v-html="link.label" />
                    <span v-else class="rounded-md border px-3 py-2 text-sm text-muted-foreground"
                        v-html="link.label" />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
