<script setup lang="ts">
import FlashMessage from '@/components/FlashMessage.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { Printer, Plus, Pencil, Trash2 } from 'lucide-vue-next';

interface Unit {
    id: string;
    unit_no: string;
    type: string;
    notes: string | null;
    active: boolean;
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

const props = defineProps<{
    units: Paginated<Unit>;
    filters: { q: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Master Unit', href: '/units' }];

// Unduhan Excel mengikuti pencarian yang sedang aktif di layar (kosong = semua unit)
const excelHref = computed(() => route('units.export', props.filters.q ? { q: props.filters.q } : {}));

// Pencarian otomatis 0,3 detik setelah berhenti mengetik
const q = ref(props.filters.q);
let timer: ReturnType<typeof setTimeout> | undefined;
watch(q, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(route('units.index'), value ? { q: value } : {}, { preserveState: true, replace: true });
    }, 300);
});

const badgeClass = (active: boolean) =>
    active ? 'bg-green-600/10 text-green-700 dark:text-green-400' : 'bg-muted text-muted-foreground';

const destroy = (unit: Unit) => {
    if (confirm(`Hapus unit ${unit.unit_no}?`)) {
        router.delete(route('units.destroy', unit.id), { preserveScroll: true });
    }
};
</script>

<template>

    <Head title="Master Unit" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashMessage />

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold">Master Unit</h1>
                    <p class="text-sm text-muted-foreground">{{ units.total }} unit terdaftar</p>
                </div>
                <div class="flex items-center gap-2">
                    <TooltipProvider>
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button as-child size="icon" variant="outline" aria-label="Unduh Excel">
                                    <a :href="excelHref">
                                        <Printer />
                                    </a>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Unduh Excel</TooltipContent>
                        </Tooltip>

                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button as-child size="icon" aria-label="Tambah Unit">
                                    <Link :href="route('units.create')">
                                        <Plus />
                                    </Link>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Tambah Unit</TooltipContent>
                        </Tooltip>
                    </TooltipProvider>
                </div>
            </div>

            <Input v-model="q" placeholder="Cari nomor unit atau tipe..." class="w-full sm:max-w-sm" />

            <p v-if="units.data.length === 0"
                class="rounded-lg border px-4 py-8 text-center text-sm text-muted-foreground">
                Belum ada unit.
            </p>

            <!-- Layar kecil: satu kartu per unit -->
            <div v-else class="grid gap-3 lg:hidden">
                <div v-for="unit in units.data" :key="unit.id" class="grid gap-2 rounded-lg border p-4 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <span class="min-w-0 break-words font-medium">{{ unit.unit_no }}</span>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs" :class="badgeClass(unit.active)">
                            {{ unit.active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="text-muted-foreground">{{ unit.type || 'Tipe belum diisi' }}</div>
                    <p v-if="unit.notes" class="line-clamp-3 break-words text-muted-foreground">{{ unit.notes }}</p>
                    <div class="mt-1 flex justify-end gap-2">
                        <TooltipProvider>
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Button as-child size="icon" variant="outline" aria-label="Ubah Unit">
                                        <Link :href="route('units.edit', unit.id)">
                                            <Pencil />
                                        </Link>
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>Ubah Unit</TooltipContent>
                            </Tooltip>

                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Button size="icon" variant="destructive" aria-label="Hapus Unit"
                                        @click="destroy(unit)">
                                        <Trash2 />
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>Hapus Unit</TooltipContent>
                            </Tooltip>
                        </TooltipProvider>
                    </div>
                </div>
            </div>

            <!-- Layar lebar: tabel -->
            <div v-if="units.data.length > 0" class="hidden overflow-x-auto rounded-lg border lg:block">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-2 font-medium">Nomor unit</th>
                            <th class="px-4 py-2 font-medium">Tipe</th>
                            <th class="px-4 py-2 font-medium">Catatan</th>
                            <th class="px-4 py-2 font-medium">Status</th>
                            <th class="px-4 py-2 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="unit in units.data" :key="unit.id" class="border-t">
                            <td class="px-4 py-2 font-medium">{{ unit.unit_no }}</td>
                            <td class="px-4 py-2">{{ unit.type || '-' }}</td>
                            <td class="max-w-xs truncate px-4 py-2 text-muted-foreground">{{ unit.notes || '-' }}</td>
                            <td class="px-4 py-2">
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="badgeClass(unit.active)">
                                    {{ unit.active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-2">
                                <div class="mt-1 flex justify-end gap-2">
                                    <TooltipProvider>
                                        <Tooltip>
                                            <TooltipTrigger as-child>
                                                <Button as-child size="icon" variant="outline" aria-label="Ubah Unit">
                                                    <Link :href="route('units.edit', unit.id)">
                                                        <Pencil />
                                                    </Link>
                                                </Button>
                                            </TooltipTrigger>
                                            <TooltipContent>Ubah Unit</TooltipContent>
                                        </Tooltip>

                                        <Tooltip>
                                            <TooltipTrigger as-child>
                                                <Button size="icon" variant="destructive" aria-label="Hapus Unit"
                                                    @click="destroy(unit)">
                                                    <Trash2 />
                                                </Button>
                                            </TooltipTrigger>
                                            <TooltipContent>Hapus Unit</TooltipContent>
                                        </Tooltip>
                                    </TooltipProvider>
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
