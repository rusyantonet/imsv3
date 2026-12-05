<script setup lang="ts">
import FlashMessage from '@/components/FlashMessage.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';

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

const destroy = (device: Device) => {
    if (confirm(`Hapus device ${device.name}?`)) {
        router.delete(route('devices.destroy', device.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Master Device" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashMessage />

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold">Master Device</h1>
                    <p class="text-sm text-muted-foreground">{{ devices.length }} device terdaftar</p>
                </div>
                <Button as-child>
                    <Link :href="route('devices.create')">Tambah device</Link>
                </Button>
            </div>

            <div class="overflow-x-auto rounded-lg border">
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
                        <tr v-if="devices.length === 0">
                            <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">Belum ada device.</td>
                        </tr>
                        <tr v-for="device in devices" :key="device.id" class="border-t">
                            <td class="px-4 py-2">{{ device.sort }}</td>
                            <td class="px-4 py-2 font-medium">{{ device.name }}</td>
                            <td class="px-4 py-2">{{ device.need_sn ? 'Ya' : 'Tidak' }}</td>
                            <td class="px-4 py-2">{{ device.need_photo ? 'Ya' : 'Tidak' }}</td>
                            <td class="px-4 py-2">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs"
                                    :class="device.active ? 'bg-green-600/10 text-green-700 dark:text-green-400' : 'bg-muted text-muted-foreground'"
                                >
                                    {{ device.active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-2">
                                <div class="flex justify-end gap-2">
                                    <Button as-child size="sm" variant="outline">
                                        <Link :href="route('devices.edit', device.id)">Ubah</Link>
                                    </Button>
                                    <Button size="sm" variant="destructive" @click="destroy(device)">Hapus</Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
