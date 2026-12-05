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
import { Plus, Trash2 } from 'lucide-vue-next';

interface Row {
    id: string;
    replaced_at: string;
    unit_no: string;
    device_name: string;
    old_sn: string;
    new_sn: string;
    reason: string;
    reason_value: string;
    note: string | null;
    photo_url: string | null;
    by: string | null;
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
    rows: Paginated<Row>;
    filters: { q: string; reason: string };
    reasons: { value: string; label: string }[];
}>();

const page = usePage<Shared>();
const can = computed(() => page.props.can ?? {});

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Penggantian', href: '/replacements' }];

const q = ref(props.filters.q);
const reason = ref(props.filters.reason);

const apply = () => {
    const query: Record<string, string> = {};
    if (q.value) query.q = q.value;
    if (reason.value) query.reason = reason.value;
    router.get(route('replacements.index'), query, { preserveState: true, replace: true });
};

let timer: ReturnType<typeof setTimeout> | undefined;
watch(q, () => {
    clearTimeout(timer);
    timer = setTimeout(apply, 300);
});
watch(reason, apply);

const reasonClass = (value: string) =>
    ({
        rusak: 'bg-red-600/10 text-red-700 dark:text-red-400',
        hilang: 'bg-amber-500/15 text-amber-700 dark:text-amber-400',
        upgrade: 'bg-sky-500/15 text-sky-700 dark:text-sky-400',
    })[value] ?? 'bg-muted text-muted-foreground';

const destroy = (r: Row) => {
    if (confirm(`Hapus catatan penggantian ${r.device_name} pada unit ${r.unit_no}?\n\nSerial number pada data instalasi tidak ikut dikembalikan.`)) {
        router.delete(route('replacements.destroy', r.id), { preserveScroll: true });
    }
};
</script>

<template>

    <Head title="Penggantian" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashMessage />

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold">Penggantian perangkat</h1>
                    <p class="text-sm text-muted-foreground">{{ rows.total }} catatan</p>
                </div>
                <TooltipProvider>
                    <Tooltip v-if="can.writeReplacement">
                        <TooltipTrigger as-child>
                            <Button as-child size="icon" aria-label="Catat Penggantian">
                                <Link :href="route('replacements.create')">
                                    <Plus />
                                </Link>
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>Catat Penggantian</TooltipContent>
                    </Tooltip>
                </TooltipProvider>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row">
                <Input v-model="q" placeholder="Cari unit, device, atau serial number..." class="w-full sm:max-w-sm" />
                <select v-model="reason"
                    class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 sm:w-auto">
                    <option value="">Semua alasan</option>
                    <option v-for="r in reasons" :key="r.value" :value="r.value">{{ r.label }}</option>
                </select>
            </div>

            <p v-if="rows.data.length === 0"
                class="rounded-lg border px-4 py-8 text-center text-sm text-muted-foreground">
                Belum ada catatan penggantian.
            </p>

            <!-- Layar kecil dan sedang: satu kartu per catatan -->
            <div v-else class="grid gap-3 md:grid-cols-2 xl:hidden">
                <div v-for="r in rows.data" :key="r.id" class="grid gap-2 rounded-lg border p-4 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="break-words font-medium">{{ r.device_name }}</div>
                            <div class="text-muted-foreground">Unit {{ r.unit_no }}</div>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs" :class="reasonClass(r.reason_value)">{{
                            r.reason }}</span>
                    </div>

                    <div v-if="r.old_sn || r.new_sn" class="break-all text-xs">
                        <span class="text-muted-foreground">SN:</span> {{ r.old_sn || '-' }} &rarr; <span
                            class="font-medium">{{ r.new_sn || '-' }}</span>
                    </div>

                    <p v-if="r.note" class="break-words text-muted-foreground">{{ r.note }}</p>

                    <a v-if="r.photo_url" :href="r.photo_url" target="_blank" rel="noopener" class="inline-block">
                        <img :src="r.photo_url" alt="Foto penggantian"
                            class="max-h-40 w-full max-w-xs rounded-md border object-cover" loading="lazy" />
                    </a>

                    <div class="text-xs text-muted-foreground">{{ r.replaced_at }}<template v-if="r.by"> &middot; {{
                        r.by }}</template>
                    </div>

                    <div v-if="can.deleteReplacement" class="mt-1 flex justify-end">
                        <TooltipProvider>
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Button size="icon" variant="destructive" aria-label="Hapus Catatan Penggantian"
                                        @click="destroy(r)">
                                        <Trash2 />
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>Hapus Catatan Penggantian</TooltipContent>
                            </Tooltip>
                        </TooltipProvider>
                    </div>
                </div>
            </div>

            <!-- Layar sangat lebar: tabel -->
            <div v-if="rows.data.length > 0" class="hidden overflow-x-auto rounded-lg border xl:block">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-2 font-medium">Tanggal</th>
                            <th class="px-4 py-2 font-medium">Unit / Device</th>
                            <th class="px-4 py-2 font-medium">Serial number</th>
                            <th class="px-4 py-2 font-medium">Alasan</th>
                            <th class="px-4 py-2 font-medium">Foto</th>
                            <th v-if="can.deleteReplacement" class="px-4 py-2 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in rows.data" :key="r.id" class="border-t align-top">
                            <td class="px-4 py-2">
                                <div>{{ r.replaced_at }}</div>
                                <div v-if="r.by" class="text-xs text-muted-foreground">{{ r.by }}</div>
                            </td>
                            <td class="px-4 py-2">
                                <div class="font-medium">{{ r.device_name }}</div>
                                <div class="text-xs text-muted-foreground">Unit {{ r.unit_no }}</div>
                            </td>
                            <td class="break-all px-4 py-2">
                                <template v-if="r.old_sn || r.new_sn">
                                    <div class="text-xs text-muted-foreground">{{ r.old_sn || '-' }}</div>
                                    <div>&rarr; {{ r.new_sn || '-' }}</div>
                                </template>
                                <span v-else>-</span>
                            </td>
                            <td class="px-4 py-2">
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="reasonClass(r.reason_value)">{{
                                    r.reason
                                    }}</span>
                                <p v-if="r.note" class="mt-1 max-w-xs break-words text-xs text-muted-foreground">{{
                                    r.note }}</p>
                            </td>
                            <td class="px-4 py-2">
                                <a v-if="r.photo_url" :href="r.photo_url" target="_blank" rel="noopener">
                                    <img :src="r.photo_url" alt="Foto penggantian"
                                        class="h-14 rounded-md border object-cover" loading="lazy" />
                                </a>
                                <span v-else>-</span>
                            </td>
                            <td v-if="can.deleteReplacement" class="px-4 py-2">
                                <div class="flex justify-end">
                                    <TooltipProvider>
                                        <Tooltip>
                                            <TooltipTrigger as-child>
                                                <Button size="icon" variant="destructive"
                                                    aria-label="Hapus Catatan Penggantian" @click="destroy(r)">
                                                    <Trash2 />
                                                </Button>
                                            </TooltipTrigger>
                                            <TooltipContent>Hapus Catatan Penggantian</TooltipContent>
                                        </Tooltip>
                                    </TooltipProvider>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="rows.last_page > 1" class="flex flex-wrap gap-1">
                <template v-for="(link, i) in rows.links" :key="i">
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
