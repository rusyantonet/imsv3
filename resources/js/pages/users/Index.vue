<script setup lang="ts">
import FlashMessage from '@/components/FlashMessage.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { Plus, Pencil, Trash2 } from 'lucide-vue-next';

interface Row {
    id: string;
    name: string;
    username: string;
    role: string;
    role_label: string;
    active: boolean;
    projects: string[];
    is_self: boolean;
    can_edit: boolean;
    can_delete: boolean;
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
    users: Paginated<Row>;
    filters: { q: string; role: string };
    roles: { value: string; label: string }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Pengguna', href: '/users' }];

const q = ref(props.filters.q);
const role = ref(props.filters.role);

const apply = () => {
    const query: Record<string, string> = {};
    if (q.value) query.q = q.value;
    if (role.value) query.role = role.value;
    router.get(route('users.index'), query, { preserveState: true, replace: true });
};

let timer: ReturnType<typeof setTimeout> | undefined;
watch(q, () => {
    clearTimeout(timer);
    timer = setTimeout(apply, 300);
});
watch(role, apply);

const roleClass = (value: string) =>
    ({
        admin: 'bg-violet-500/15 text-violet-700 dark:text-violet-400',
        manager: 'bg-sky-500/15 text-sky-700 dark:text-sky-400',
        engineer: 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400',
    })[value] ?? 'bg-muted text-muted-foreground';

const statusClass = (active: boolean) =>
    active ? 'bg-green-600/10 text-green-700 dark:text-green-400' : 'bg-muted text-muted-foreground';

const destroy = (u: Row) => {
    if (confirm(`Hapus pengguna ${u.username}?`)) {
        router.delete(route('users.destroy', u.id), { preserveScroll: true });
    }
};
</script>

<template>

    <Head title="Pengguna" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashMessage />

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold">Pengguna</h1>
                    <p class="text-sm text-muted-foreground">{{ users.total }} pengguna</p>
                </div>
                <TooltipProvider>
                    <Tooltip>
                        <TooltipTrigger as-child>
                            <Button as-child size="icon" aria-label="Tambah Pengguna">
                                <Link :href="route('users.create')">
                                    <Plus />
                                </Link>
                            </Button>
                        </TooltipTrigger>
                        <TooltipContent>Tambah Pengguna</TooltipContent>
                    </Tooltip>
                </TooltipProvider>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row">
                <Input v-model="q" placeholder="Cari nama atau username..." class="w-full sm:max-w-sm" />
                <select v-model="role"
                    class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 sm:w-auto">
                    <option value="">Semua peran</option>
                    <option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option>
                </select>
            </div>

            <p v-if="users.data.length === 0"
                class="rounded-lg border px-4 py-8 text-center text-sm text-muted-foreground">
                Tidak ada pengguna.
            </p>

            <!-- Layar kecil: satu kartu per pengguna -->
            <div v-else class="grid gap-3 lg:hidden">
                <div v-for="u in users.data" :key="u.id" class="grid gap-2 rounded-lg border p-4 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="break-words font-medium">{{ u.name }}<span v-if="u.is_self"
                                    class="ml-2 text-xs font-normal text-muted-foreground">(Anda)</span></div>
                            <div class="break-all text-muted-foreground">{{ u.username }}</div>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs" :class="roleClass(u.role)">{{
                            u.role_label }}</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="rounded-full px-2 py-0.5" :class="statusClass(u.active)">{{ u.active ? 'Aktif' :
                            'Nonaktif' }}</span>
                        <span v-if="u.role === 'admin'" class="text-muted-foreground">Semua project</span>
                        <span v-else-if="u.projects.length === 0" class="text-muted-foreground">Belum ada project</span>
                        <span v-for="p in u.projects" :key="p"
                            class="break-words rounded bg-muted px-1.5 py-0.5 text-muted-foreground">{{ p }}</span>
                    </div>

                    <div v-if="u.can_edit || u.can_delete" class="mt-1 flex justify-end gap-2">
                        <TooltipProvider>
                            <Tooltip v-if="u.can_edit">
                                <TooltipTrigger as-child>
                                    <Button as-child size="icon" variant="outline" aria-label="Ubah Pengguna">
                                        <Link :href="route('users.edit', u.id)">
                                            <Pencil />
                                        </Link>
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>Ubah Pengguna</TooltipContent>
                            </Tooltip>

                            <Tooltip v-if="u.can_delete">
                                <TooltipTrigger as-child>
                                    <Button size="icon" variant="destructive" aria-label="Hapus Pengguna"
                                        @click="destroy(u)">
                                        <Trash2 />
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>Hapus Pengguna</TooltipContent>
                            </Tooltip>
                        </TooltipProvider>
                    </div>
                </div>
            </div>

            <!-- Layar lebar: tabel -->
            <div v-if="users.data.length > 0" class="hidden overflow-x-auto rounded-lg border lg:block">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-2 font-medium">Nama</th>
                            <th class="px-4 py-2 font-medium">Username</th>
                            <th class="px-4 py-2 font-medium">Peran</th>
                            <th class="px-4 py-2 font-medium">Project</th>
                            <th class="px-4 py-2 font-medium">Status</th>
                            <th class="px-4 py-2 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="u in users.data" :key="u.id" class="border-t align-top">
                            <td class="px-4 py-2 font-medium">{{ u.name }}<span v-if="u.is_self"
                                    class="ml-2 text-xs font-normal text-muted-foreground">(Anda)</span></td>
                            <td class="break-all px-4 py-2">{{ u.username }}</td>
                            <td class="px-4 py-2">
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="roleClass(u.role)">{{
                                    u.role_label }}</span>
                            </td>
                            <td class="px-4 py-2">
                                <span v-if="u.role === 'admin'" class="text-muted-foreground">Semua project</span>
                                <span v-else-if="u.projects.length === 0" class="text-muted-foreground">Belum ada
                                    project</span>
                                <div v-else class="flex flex-wrap gap-1">
                                    <span v-for="p in u.projects" :key="p"
                                        class="rounded bg-muted px-1.5 py-0.5 text-xs">{{ p }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-2">
                                <span class="rounded-full px-2 py-0.5 text-xs" :class="statusClass(u.active)">{{
                                    u.active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td class="px-4 py-2">
                                <div class="flex justify-end gap-2">
                                    <TooltipProvider>
                                        <Tooltip v-if="u.can_edit">
                                            <TooltipTrigger as-child>
                                                <Button as-child size="icon" variant="outline"
                                                    aria-label="Ubah Pengguna">
                                                    <Link :href="route('users.edit', u.id)">
                                                        <Pencil />
                                                    </Link>
                                                </Button>
                                            </TooltipTrigger>
                                            <TooltipContent>Ubah Pengguna</TooltipContent>
                                        </Tooltip>

                                        <Tooltip v-if="u.can_delete">
                                            <TooltipTrigger as-child>
                                                <Button size="icon" variant="destructive" aria-label="Hapus Pengguna"
                                                    @click="destroy(u)">
                                                    <Trash2 />
                                                </Button>
                                            </TooltipTrigger>
                                            <TooltipContent>Hapus Pengguna</TooltipContent>
                                        </Tooltip>
                                    </TooltipProvider>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="users.last_page > 1" class="flex flex-wrap gap-1">
                <template v-for="(link, i) in users.links" :key="i">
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
