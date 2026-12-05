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
import { Pencil, Plus, Printer, Trash2 } from 'lucide-vue-next';

interface Inventory {
    id: string;
    name: string;
    quantity: number;
    unit: string;
    status: string;
    remarks: string | null;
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
    type: 'tools' | 'consumables';
    label: string;
    inventories: Paginated<Inventory>;
    filters: { q: string };
    permissions: {
        canCreate: boolean;
        canUpdate: boolean;
        canDelete: boolean;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: props.label, href: `/inventories/${props.type}` },
];

const excelHref = computed(() =>
    route('inventories.export', {
        type: props.type,
        ...(props.filters.q ? { q: props.filters.q } : {}),
    })
);

const q = ref(props.filters.q);
let timer: ReturnType<typeof setTimeout> | undefined;

watch(q, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(
            route('inventories.index', { type: props.type }),
            value ? { q: value } : {},
            { preserveState: true, replace: true },
        );
    }, 300);
});

const statusClass = (status: string) => {
    switch (status) {
        case 'bagus':
            return 'bg-green-600/10 text-green-700 dark:text-green-400';
        case 'rusak':
            return 'bg-red-600/10 text-red-700 dark:text-red-400';
        case 'hilang':
            return 'bg-amber-600/10 text-amber-700 dark:text-amber-400';
        default:
            return 'bg-muted text-muted-foreground';
    }
};

const destroy = (item: Inventory) => {
    if (confirm(`Hapus ${item.name}?`)) {
        router.delete(
            route('inventories.destroy', {
                type: props.type,
                inventory: item.id,
            }),
            { preserveScroll: true },
        );
    }
};
</script>

<template>

    <Head :title="label" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashMessage />

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold">{{ label }}</h1>
                    <p class="text-sm text-muted-foreground">
                        {{ inventories.total }} item terdaftar
                    </p>
                </div>

                <div class="flex gap-2">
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

                        <Tooltip v-if="permissions.canCreate">
                            <TooltipTrigger as-child>
                                <Button as-child size="icon" aria-label="Tambah Inventaris">
                                    <Link :href="route('inventories.create', { type })">
                                        <Plus />
                                    </Link>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Tambah {{ label }}</TooltipContent>
                        </Tooltip>
                    </TooltipProvider>
                </div>
            </div>

            <Input v-model="q" placeholder="Cari nama inventaris..." class="w-full sm:max-w-sm" />

            <p v-if="inventories.data.length === 0"
                class="rounded-lg border px-4 py-8 text-center text-sm text-muted-foreground">
                Belum ada data {{ label.toLowerCase() }}.
            </p>

            <!-- Tampilan mobile -->
            <div v-else class="grid gap-3 lg:hidden">
                <div v-for="(item, index) in inventories.data" :key="item.id"
                    class="grid gap-2 rounded-lg border p-4 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <span class="min-w-0 break-words font-medium">
                            {{ item.name }}
                        </span>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs" :class="statusClass(item.status)">
                            {{ item.status }}
                        </span>
                    </div>

                    <div class="text-muted-foreground">
                        {{ item.quantity }} {{ item.unit }}
                    </div>

                    <p v-if="item.remarks" class="line-clamp-3 break-words text-muted-foreground">
                        {{ item.remarks }}
                    </p>

                    <div v-if="permissions.canUpdate || permissions.canDelete" class="mt-1 flex justify-end gap-2">
                        <TooltipProvider>
                            <Tooltip v-if="permissions.canUpdate">
                                <TooltipTrigger as-child>
                                    <Button as-child size="icon" variant="outline" aria-label="Ubah Inventaris">
                                        <Link :href="route('inventories.edit', {
                                            type,
                                            inventory: item.id,
                                        })">
                                            <Pencil />
                                        </Link>
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>Ubah</TooltipContent>
                            </Tooltip>

                            <Tooltip v-if="permissions.canDelete">
                                <TooltipTrigger as-child>
                                    <Button size="icon" variant="destructive" aria-label="Hapus Inventaris"
                                        @click="destroy(item)">
                                        <Trash2 />
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>Hapus</TooltipContent>
                            </Tooltip>
                        </TooltipProvider>
                    </div>
                </div>
            </div>

            <!-- Tampilan desktop -->
            <div v-if="inventories.data.length > 0" class="hidden overflow-x-auto rounded-lg border lg:block">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-2 font-medium">No</th>
                            <th class="px-4 py-2 font-medium">Nama</th>
                            <th class="px-4 py-2 font-medium">Jumlah</th>
                            <th class="px-4 py-2 font-medium">Satuan</th>
                            <th class="px-4 py-2 font-medium">Status</th>
                            <th class="px-4 py-2 font-medium">Keterangan</th>
                            <th class="px-4 py-2 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item, index) in inventories.data" :key="item.id" class="border-t">
                            <td class="px-4 py-2">
                                {{ (inventories.links.length ? 0 : 0) + index + 1 }}
                            </td>
                            <td class="px-4 py-2 font-medium">{{ item.name }}</td>
                            <td class="px-4 py-2">{{ item.quantity }}</td>
                            <td class="px-4 py-2">{{ item.unit }}</td>
                            <td class="px-4 py-2">
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="statusClass(item.status)">
                                    {{ item.status }}
                                </span>
                            </td>
                            <td class="max-w-xs truncate px-4 py-2 text-muted-foreground">
                                {{ item.remarks || '-' }}
                            </td>
                            <td class="px-4 py-2">
                                <div class="flex justify-end gap-2">
                                    <TooltipProvider>
                                        <Tooltip v-if="permissions.canUpdate">
                                            <TooltipTrigger as-child>
                                                <Button as-child size="icon" variant="outline"
                                                    aria-label="Ubah Inventaris">
                                                    <Link :href="route('inventories.edit', {
                                                        type,
                                                        inventory: item.id,
                                                    })">
                                                        <Pencil />
                                                    </Link>
                                                </Button>
                                            </TooltipTrigger>
                                            <TooltipContent>Ubah</TooltipContent>
                                        </Tooltip>

                                        <Tooltip v-if="permissions.canDelete">
                                            <TooltipTrigger as-child>
                                                <Button size="icon" variant="destructive" aria-label="Hapus Inventaris"
                                                    @click="destroy(item)">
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

            <div v-if="inventories.last_page > 1" class="flex flex-wrap gap-1">
                <template v-for="(link, i) in inventories.links" :key="i">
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
