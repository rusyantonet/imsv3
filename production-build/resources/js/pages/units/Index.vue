<script setup lang="ts">
import FlashMessage from '@/components/FlashMessage.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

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

// Pencarian otomatis 0,3 detik setelah berhenti mengetik
const q = ref(props.filters.q);
let timer: ReturnType<typeof setTimeout> | undefined;
watch(q, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(route('units.index'), value ? { q: value } : {}, { preserveState: true, replace: true });
    }, 300);
});

const destroy = (unit: Unit) => {
    if (confirm(`Hapus unit ${unit.unit_no}?`)) {
        router.delete(route('units.destroy', unit.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Master Unit" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashMessage />

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold">Master Unit</h1>
                    <p class="text-sm text-muted-foreground">{{ units.total }} unit terdaftar</p>
                </div>
                <Button as-child>
                    <Link :href="route('units.create')">Tambah unit</Link>
                </Button>
            </div>

            <Input v-model="q" placeholder="Cari nomor unit atau tipe..." class="max-w-sm" />

            <div class="overflow-x-auto rounded-lg border">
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
                        <tr v-if="units.data.length === 0">
                            <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">Belum ada unit.</td>
                        </tr>
                        <tr v-for="unit in units.data" :key="unit.id" class="border-t">
                            <td class="px-4 py-2 font-medium">{{ unit.unit_no }}</td>
                            <td class="px-4 py-2">{{ unit.type || '-' }}</td>
                            <td class="max-w-xs truncate px-4 py-2 text-muted-foreground">{{ unit.notes || '-' }}</td>
                            <td class="px-4 py-2">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs"
                                    :class="unit.active ? 'bg-green-600/10 text-green-700 dark:text-green-400' : 'bg-muted text-muted-foreground'"
                                >
                                    {{ unit.active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-2">
                                <div class="flex justify-end gap-2">
                                    <Button as-child size="sm" variant="outline">
                                        <Link :href="route('units.edit', unit.id)">Ubah</Link>
                                    </Button>
                                    <Button size="sm" variant="destructive" @click="destroy(unit)">Hapus</Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="units.last_page > 1" class="flex flex-wrap gap-1">
                <template v-for="(link, i) in units.links" :key="i">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
                        class="rounded-md border px-3 py-1 text-sm"
                        :class="link.active ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'"
                        v-html="link.label"
                    />
                    <span v-else class="rounded-md border px-3 py-1 text-sm text-muted-foreground" v-html="link.label" />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
