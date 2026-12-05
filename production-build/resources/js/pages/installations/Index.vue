<script setup lang="ts">
import FlashMessage from '@/components/FlashMessage.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

interface Row {
    id: string;
    unit_no: string;
    type: string;
    installation_id: string | null;
    installed_at: string | null;
    installed_count: number;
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
    if (r.installed_count === 0) return 'belum';
    if (props.totalDevices > 0 && r.installed_count >= props.totalDevices) return 'lengkap';
    return 'sebagian';
};
const statusLabel = { belum: 'Belum', sebagian: 'Sebagian', lengkap: 'Lengkap' };
const statusClass = {
    belum: 'bg-muted text-muted-foreground',
    sebagian: 'bg-amber-500/15 text-amber-700 dark:text-amber-400',
    lengkap: 'bg-green-600/10 text-green-700 dark:text-green-400',
};

const percent = (r: Row) => (props.totalDevices > 0 ? Math.min(100, Math.round((r.installed_count / props.totalDevices) * 100)) : 0);

const formatDate = (d: string | null) => {
    if (!d) return '-';
    const [y, m, day] = d.split('-');
    return `${day}-${m}-${y}`;
};

const destroy = (r: Row) => {
    if (r.installation_id && confirm(`Hapus data instalasi unit ${r.unit_no}? Foto ikut terhapus.`)) {
        router.delete(route('installations.destroy', r.installation_id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Instalasi" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashMessage />

            <div>
                <h1 class="text-xl font-semibold">Instalasi</h1>
                <p class="text-sm text-muted-foreground">{{ units.total }} unit &middot; {{ totalDevices }} device aktif per unit</p>
            </div>

            <div class="flex flex-wrap gap-3">
                <Input v-model="q" placeholder="Cari nomor unit atau tipe..." class="max-w-sm" />
                <select
                    v-model="status"
                    class="h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option value="">Semua status</option>
                    <option value="belum">Belum</option>
                    <option value="sebagian">Sebagian</option>
                    <option value="lengkap">Lengkap</option>
                </select>
            </div>

            <div class="overflow-x-auto rounded-lg border">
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
                        <tr v-if="units.data.length === 0">
                            <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">Tidak ada unit.</td>
                        </tr>
                        <tr v-for="r in units.data" :key="r.id" class="border-t">
                            <td class="px-4 py-2 font-medium">{{ r.unit_no }}</td>
                            <td class="px-4 py-2">{{ r.type || '-' }}</td>
                            <td class="px-4 py-2">{{ formatDate(r.installed_at) }}</td>
                            <td class="px-4 py-2">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 w-24 overflow-hidden rounded-full bg-muted">
                                        <div class="h-full bg-green-600" :style="{ width: percent(r) + '%' }" />
                                    </div>
                                    <span class="text-xs text-muted-foreground">{{ r.installed_count }}/{{ totalDevices }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-2">
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="statusClass[statusOf(r)]">
                                    {{ statusLabel[statusOf(r)] }}
                                </span>
                            </td>
                            <td class="px-4 py-2">
                                <div class="flex justify-end gap-2">
                                    <Button as-child size="sm" variant="outline">
                                        <Link :href="route('installations.form', r.id)">
                                            {{ !can.writeInstall ? 'Lihat' : r.installation_id ? 'Ubah' : 'Isi' }}
                                        </Link>
                                    </Button>
                                    <Button v-if="can.deleteInstall && r.installation_id" size="sm" variant="destructive" @click="destroy(r)">
                                        Hapus
                                    </Button>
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
