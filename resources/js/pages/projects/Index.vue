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
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';

interface Row {
    id: string;
    name: string;
    active: boolean;
    is_current: boolean;
    users: number;
    units: number;
    devices: number;
    installations: number;
    replacements: number;
}

defineProps<{ projects: Row[] }>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Project', href: '/projects' }];

const statusClass = (active: boolean) =>
    active ? 'bg-green-600/10 text-green-700 dark:text-green-400' : 'bg-muted text-muted-foreground';

const destroy = (p: Row) => {
    if (confirm(`Hapus project ${p.name}?`)) {
        router.delete(route('projects.destroy', p.id), { preserveScroll: true });
    }
};
</script>

<template>

    <Head title="Project" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashMessage />

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold">Project</h1>
                    <p class="text-sm text-muted-foreground">{{ projects.length }} project</p>
                </div>
                <TooltipProvider>
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <Button as-child size="icon" aria-label="Tambah Project">
                                <Link :href="route('projects.create')">
                                    <Plus />
                                </Link>
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>Tambah Project</TooltipContent>
                    </Tooltip>
                </TooltipProvider>
            </div>

            <p v-if="projects.length === 0"
                class="rounded-lg border px-4 py-8 text-center text-sm text-muted-foreground">Belum ada project.</p>

            <!-- Layar kecil: satu kartu per project -->
            <div v-else class="grid gap-3 lg:hidden">
                <div v-for="p in projects" :key="p.id" class="grid gap-2 rounded-lg border p-4 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <span class="min-w-0 break-words font-medium">
                            {{ p.name }}<span v-if="p.is_current"
                                class="ml-2 text-xs font-normal text-muted-foreground">(sedang dipakai)</span>
                        </span>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs" :class="statusClass(p.active)">{{
                            p.active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    <div class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-muted-foreground">
                        <span>{{ p.users }} pengguna</span>
                        <span>{{ p.units }} unit</span>
                        <span>{{ p.devices }} device</span>
                        <span>{{ p.installations }} instalasi</span>
                        <span>{{ p.replacements }} penggantian</span>
                    </div>
                    <div class="mt-1 flex justify-end gap-2">
                        <TooltipProvider>
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Button as-child size="icon" variant="outline" aria-label="Ubah Project">
                                        <Link :href="route('projects.edit', p.id)">
                                            <Pencil />
                                        </Link>
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>Ubah</TooltipContent>
                            </Tooltip>

                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Button size="icon" variant="destructive" aria-label="Hapus Project"
                                        @click="destroy(p)">
                                        <Trash2 />
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>Hapus</TooltipContent>
                            </Tooltip>
                        </TooltipProvider>
                    </div>
                </div>
            </div>

            <!-- Layar lebar: tabel -->
            <div v-if="projects.length > 0" class="hidden overflow-x-auto rounded-lg border lg:block">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-2 font-medium">Nama project</th>
                            <th class="px-4 py-2 font-medium">Pengguna</th>
                            <th class="px-4 py-2 font-medium">Unit</th>
                            <th class="px-4 py-2 font-medium">Device</th>
                            <th class="px-4 py-2 font-medium">Instalasi</th>
                            <th class="px-4 py-2 font-medium">Penggantian</th>
                            <th class="px-4 py-2 font-medium">Status</th>
                            <th class="px-4 py-2 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="p in projects" :key="p.id" class="border-t">
                            <td class="px-4 py-2 font-medium">
                                {{ p.name }}<span v-if="p.is_current"
                                    class="ml-2 text-xs font-normal text-muted-foreground">(sedang dipakai)</span>
                            </td>
                            <td class="px-4 py-2">{{ p.users }}</td>
                            <td class="px-4 py-2">{{ p.units }}</td>
                            <td class="px-4 py-2">{{ p.devices }}</td>
                            <td class="px-4 py-2">{{ p.installations }}</td>
                            <td class="px-4 py-2">{{ p.replacements }}</td>
                            <td class="px-4 py-2">
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="statusClass(p.active)">{{
                                    p.active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td class="px-4 py-2">
                                <div class="flex justify-end gap-2">
                                    <TooltipProvider>
                                        <Tooltip>
                                            <TooltipTrigger as-child>
                                                <Button as-child size="icon" variant="outline"
                                                    aria-label="Ubah Project">
                                                    <Link :href="route('projects.edit', p.id)">
                                                        <Pencil />
                                                    </Link>
                                                </Button>
                                            </TooltipTrigger>
                                            <TooltipContent>Ubah</TooltipContent>
                                        </Tooltip>

                                        <Tooltip>
                                            <TooltipTrigger as-child>
                                                <Button size="icon" variant="destructive" aria-label="Hapus Project"
                                                    @click="destroy(p)">
                                                    <Trash2 />
                                                </Button>
                                            </TooltipTrigger>
                                            <TooltipContent>Hapus</TooltipContent>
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
