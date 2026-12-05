<script setup lang="ts">
import FlashMessage from '@/components/FlashMessage.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { Plus, Pencil, Trash2 } from 'lucide-vue-next';

interface Device {
    id: string;
    name: string;
    need_sn: boolean;
    need_photo: boolean;
    active: boolean;
    sort: number;
}

defineProps<{ devices: Device[] }>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Master Device', href: '/devices' }];

const badgeClass = (active: boolean) =>
    active ? 'bg-green-600/10 text-green-700 dark:text-green-400' : 'bg-muted text-muted-foreground';

const destroy = (device: Device) => {
    if (confirm(`Hapus device ${device.name}?`)) {
        router.delete(route('devices.destroy', device.id), { preserveScroll: true });
    }
};
</script>

<template>

    <Head title="Master Device" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashMessage />

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold">Master Device</h1>
                    <p class="text-sm text-muted-foreground">{{ devices.length }} device terdaftar</p>
                </div>
                <TooltipProvider>
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <Button as-child size="icon" aria-label="Tambah Device">
                                <Link :href="route('devices.create')">
                                    <Plus />
                                </Link>
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>Tambah Device</TooltipContent>
                    </Tooltip>
                </TooltipProvider>
            </div>

            <p v-if="devices.length === 0"
                class="rounded-lg border px-4 py-8 text-center text-sm text-muted-foreground">
                Belum ada device.
            </p>

            <!-- Layar kecil: satu kartu per device -->
            <div v-else class="grid gap-3 lg:hidden">
                <div v-for="device in devices" :key="device.id" class="grid gap-2 rounded-lg border p-4 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <span class="min-w-0 break-words font-medium">{{ device.name }}</span>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs" :class="badgeClass(device.active)">
                            {{ device.active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                        <span>Urutan {{ device.sort }}</span>
                        <span v-if="device.need_sn" class="rounded bg-muted px-1.5 py-0.5">Perlu SN</span>
                        <span v-if="device.need_photo" class="rounded bg-muted px-1.5 py-0.5">Perlu foto</span>
                    </div>
                    <div class="mt-1 flex justify-end gap-2">
                        <TooltipProvider>
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Button as-child size="icon" variant="outline" aria-label="Ubah Device">
                                        <Link :href="route('devices.edit', device.id)">
                                            <Pencil />
                                        </Link>
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>Ubah Device</TooltipContent>
                            </Tooltip>

                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Button size="icon" variant="destructive" aria-label="Hapus Device"
                                        @click="destroy(device)">
                                        <Trash2 />
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>Hapus Device</TooltipContent>
                            </Tooltip>
                        </TooltipProvider>
                    </div>
                </div>
            </div>

            <!-- Layar lebar: tabel -->
            <div v-if="devices.length > 0" class="hidden overflow-x-auto rounded-lg border lg:block">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-2 font-medium">Urutan</th>
                            <th class="px-4 py-2 font-medium">Nama device</th>
                            <th class="px-4 py-2 font-medium">Perlu SN</th>
                            <th class="px-4 py-2 font-medium">Perlu foto</th>
                            <th class="px-4 py-2 font-medium">Status</th>
                            <th class="px-4 py-2 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="device in devices" :key="device.id" class="border-t">
                            <td class="px-4 py-2">{{ device.sort }}</td>
                            <td class="px-4 py-2 font-medium">{{ device.name }}</td>
                            <td class="px-4 py-2">{{ device.need_sn ? 'Ya' : 'Tidak' }}</td>
                            <td class="px-4 py-2">{{ device.need_photo ? 'Ya' : 'Tidak' }}</td>
                            <td class="px-4 py-2">
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="badgeClass(device.active)">
                                    {{ device.active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-2">
                                <div class="flex justify-end gap-2">
                                    <TooltipProvider>
                                        <Tooltip>
                                            <TooltipTrigger as-child>
                                                <Button as-child size="icon" variant="outline" aria-label="Ubah Device">
                                                    <Link :href="route('devices.edit', device.id)">
                                                        <Pencil />
                                                    </Link>
                                                </Button>
                                            </TooltipTrigger>
                                            <TooltipContent>Ubah Device</TooltipContent>
                                        </Tooltip>

                                        <Tooltip>
                                            <TooltipTrigger as-child>
                                                <Button size="icon" variant="destructive" aria-label="Hapus Device"
                                                    @click="destroy(device)">
                                                    <Trash2 />
                                                </Button>
                                            </TooltipTrigger>
                                            <TooltipContent>Hapus Device</TooltipContent>
                                        </Tooltip>
                                    </TooltipProvider>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
