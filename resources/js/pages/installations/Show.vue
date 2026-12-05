<script setup lang="ts">
import FlashMessage from '@/components/FlashMessage.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { ArrowLeft, ClipboardPen, Printer, Pencil, RefreshCw, Trash2 } from 'lucide-vue-next';

type Status = 'installed' | 'pending' | 'not_required';

interface DeviceRow {
    id: string;
    name: string;
    need_sn: boolean;
    need_photo: boolean;
    recorded: boolean;
    status: Status;
    serial_number: string | null;
    photo_url: string | null;
}
interface Shared {
    can: Record<string, boolean>;
    [key: string]: unknown;
}

const props = defineProps<{
    unit: { id: string; unit_no: string; type: string; notes: string | null; active: boolean };
    installation: {
        id: string;
        installed_at: string;
        created_by_name: string | null;
        created_at: string | null;
        updated_by_name: string | null;
        updated_at: string | null;
    } | null;
    devices: DeviceRow[];
}>();

const page = usePage<Shared>();
const can = computed(() => page.props.can ?? {});

// Unit nonaktif tidak bisa diubah (server juga menolak)
const canEdit = computed(() => !!can.value.writeInstall && props.unit.active);
const canDelete = computed(() => !!can.value.deleteInstall && props.installation !== null);
const canReplace = computed(() => !!can.value.writeReplacement && props.unit.active && props.installation !== null);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Instalasi', href: '/installations' },
    { title: `Unit ${props.unit.unit_no}`, href: `/installations/unit/${props.unit.id}/detail` },
];

const installedCount = computed(() => props.devices.filter((d) => d.recorded && d.status === 'installed').length);
const notRequiredCount = computed(() => props.devices.filter((d) => d.recorded && d.status === 'not_required').length);

const statusClass = (d: DeviceRow) => {
    if (!d.recorded) return 'bg-muted text-muted-foreground';
    if (d.status === 'installed') return 'bg-green-600/10 text-green-700 dark:text-green-400';
    if (d.status === 'not_required') return 'bg-sky-500/15 text-sky-700 dark:text-sky-400';
    return 'bg-amber-500/15 text-amber-700 dark:text-amber-400';
};
const statusLabel = (d: DeviceRow) => {
    if (!d.recorded) return 'Belum dicatat';
    if (d.status === 'installed') return 'Terpasang';
    return d.status === 'not_required' ? 'Tidak diperlukan' : 'Pending';
};

const destroy = () => {
    if (props.installation && confirm(`Hapus data instalasi unit ${props.unit.unit_no}? Foto ikut terhapus.`)) {
        router.delete(route('installations.destroy', props.installation.id));
    }
};
</script>

<template>

    <Head :title="`Detail unit ${unit.unit_no}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashMessage />

            <!-- Judul dan tombol: bertumpuk di layar kecil, sejajar di layar lebar -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <h1 class="break-words text-xl font-semibold">Unit {{ unit.unit_no }}</h1>
                    <p class="text-sm text-muted-foreground">
                        {{ unit.type || 'Tipe belum diisi' }}
                        <span v-if="!unit.active" class="ml-2 rounded-full bg-muted px-2 py-0.5 text-xs">Unit
                            nonaktif</span>
                    </p>
                </div>

                <div class="flex flex-wrap justify-end gap-2">
                    <TooltipProvider>
                        <Tooltip v-if="canEdit">
                            <TooltipTrigger as-child>
                                <Button as-child size="icon" aria-label="Ubah Instalasi">
                                    <Link :href="route('installations.form', unit.id)">
                                        <Pencil v-if="installation" />
                                        <ClipboardPen v-else />
                                    </Link>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>{{ installation ? 'Ubah Instalasi' : 'Isi Data Instalasi' }}
                            </TooltipContent>
                        </Tooltip>

                        <Tooltip v-if="canReplace">
                            <TooltipTrigger as-child>
                                <Button as-child size="icon" variant="outline" aria-label="Ganti Perangkat">
                                    <Link :href="route('replacements.create', { unit: unit.id })">
                                        <RefreshCw />
                                    </Link>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Ganti Perangkat</TooltipContent>
                        </Tooltip>

                        <Tooltip v-if="installation">
                            <TooltipTrigger as-child>
                                <Button as-child size="icon" variant="outline" aria-label="Unduh PDF">
                                    <a :href="route('reports.unit.pdf', unit.id)">
                                        <Printer />
                                    </a>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Unduh PDF</TooltipContent>
                        </Tooltip>

                        <Tooltip v-if="canDelete">
                            <TooltipTrigger as-child>
                                <Button size="icon" variant="destructive" aria-label="Hapus Data Instalasi"
                                    @click="destroy">
                                    <Trash2 />
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Hapus Data Instalasi</TooltipContent>
                        </Tooltip>

                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button as-child size="icon" variant="outline" aria-label="Kembali">
                                    <Link :href="route('installations.index')">
                                        <ArrowLeft />
                                    </Link>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Kembali</TooltipContent>
                        </Tooltip>
                    </TooltipProvider>
                </div>
            </div>

            <p v-if="!installation" class="rounded-lg border px-4 py-8 text-center text-sm text-muted-foreground">
                Belum ada data instalasi untuk unit ini.
            </p>

            <template v-else>
                <!-- Ringkasan: satu kolom di layar kecil, dua kolom di layar lebar -->
                <div class="grid w-full max-w-3xl gap-3 rounded-lg border p-4 text-sm sm:grid-cols-2">
                    <div>
                        <div class="text-xs text-muted-foreground">Tanggal instalasi</div>
                        <div class="font-medium">{{ installation.installed_at }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-muted-foreground">Progres</div>
                        <div class="font-medium">{{ installedCount }} dari {{ devices.length - notRequiredCount }}
                            device terpasang<template v-if="notRequiredCount > 0"> &middot; {{ notRequiredCount }} tidak
                                diperlukan</template>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs text-muted-foreground">Dibuat</div>
                        <div class="break-words">
                            {{ installation.created_at || '-' }}<template v-if="installation.created_by_name"> &middot;
                                {{ installation.created_by_name }}</template>
                        </div>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs text-muted-foreground">Terakhir diubah</div>
                        <div class="break-words">
                            {{ installation.updated_at || '-' }}<template v-if="installation.updated_by_name"> &middot;
                                {{ installation.updated_by_name }}</template>
                        </div>
                    </div>
                </div>

                <p v-if="devices.length === 0"
                    class="rounded-lg border px-4 py-6 text-center text-sm text-muted-foreground">
                    Belum ada device aktif.
                </p>

                <!-- Layar kecil (di bawah 768 px): satu kartu per device -->
                <div v-else class="grid gap-3 lg:hidden">
                    <div v-for="d in devices" :key="d.id" class="grid gap-2 rounded-lg border p-4 text-sm">
                        <div class="flex items-start justify-between gap-3">
                            <span class="min-w-0 break-words font-medium">{{ d.name }}</span>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-xs" :class="statusClass(d)">{{
                                statusLabel(d) }}</span>
                        </div>

                        <div v-if="d.need_sn && d.status !== 'not_required'">
                            <div class="text-xs text-muted-foreground">Serial number</div>
                            <div class="break-all">{{ d.serial_number || '-' }}</div>
                        </div>

                        <div v-if="d.need_photo && d.status !== 'not_required'">
                            <div class="mb-1 text-xs text-muted-foreground">Foto</div>
                            <a v-if="d.photo_url" :href="d.photo_url" target="_blank" rel="noopener"
                                class="inline-block">
                                <img :src="d.photo_url" alt="Foto device"
                                    class="max-h-48 w-full max-w-xs rounded-md border object-cover" loading="lazy" />
                            </a>
                            <span v-else class="text-muted-foreground">Belum ada foto</span>
                        </div>
                    </div>
                </div>

                <!-- Layar lebar (768 px ke atas): tabel -->
                <div v-if="devices.length > 0"
                    class="hidden w-full max-w-3xl overflow-x-auto rounded-lg border lg:block">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left">
                            <tr>
                                <th class="px-4 py-2 font-medium">Device</th>
                                <th class="px-4 py-2 font-medium">Status</th>
                                <th class="px-4 py-2 font-medium">Serial number</th>
                                <th class="px-4 py-2 font-medium">Foto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="d in devices" :key="d.id" class="border-t align-middle">
                                <td class="px-4 py-2 font-medium">{{ d.name }}</td>
                                <td class="px-4 py-2">
                                    <span class="rounded-full px-2 py-0.5 text-xs" :class="statusClass(d)">{{
                                        statusLabel(d) }}</span>
                                </td>
                                <td class="break-all px-4 py-2">{{ d.need_sn ? d.serial_number || '-' : '-' }}</td>
                                <td class="px-4 py-2">
                                    <a v-if="d.photo_url" :href="d.photo_url" target="_blank" rel="noopener">
                                        <img :src="d.photo_url" alt="Foto device"
                                            class="h-14 rounded-md border object-cover" loading="lazy" />
                                    </a>
                                    <span v-else>-</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
