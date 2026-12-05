<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    BookOpen,
    ClipboardList,
    Cpu,
    FolderKanban,
    LayoutGrid,
    Package,
    RefreshCw,
    Truck,
    Upload,
    Users,
    Wrench,
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

interface Shared {
    project: { id: string; name: string } | null;
    can: Record<string, boolean>;
    [key: string]: unknown;
}

const page = usePage<Shared>();
const project = computed(() => page.props.project);
const can = computed(() => page.props.can ?? {});

// ready  : false = halaman belum dibuat, menu disembunyikan (ubah ke true saat jadi)
// allowed: sesuai hak akses peran user
type IMSNavItem = NavItem & { ready: boolean; allowed: boolean };


const mainNavGroups = computed(() => {
    const filterItems = (items: IMSNavItem[]) =>
        items
            .filter((item) => item.ready && item.allowed)
            .map((item) => ({
                title: item.title,
                url: item.href,
                icon: item.icon!,
            }));

    return [
        {
            items: filterItems([
                { title: 'Dashboard', href: '/dashboard', icon: LayoutGrid, ready: true, allowed: true },
            ]),
        },
        {
            title: 'MASTER DATA',
            items: filterItems([
                { title: 'Master Unit', href: '/units', icon: Truck, ready: true, allowed: !!can.value.manageMaster },
                { title: 'Master Device', href: '/devices', icon: Cpu, ready: true, allowed: !!can.value.manageMaster },
            ]),
        },
        {
            title: 'MANAJEMEN',
            items: filterItems([
                { title: 'Project', href: '/projects', icon: FolderKanban, ready: true, allowed: !!can.value.manageProjects },
                { title: 'Pengguna', href: '/users', icon: Users, ready: true, allowed: !!can.value.manageUsers },
                { title: 'Import Data', href: '/imports', icon: Upload, ready: true, allowed: !!can.value.manageMaster },
            ]),
        },
        {
            title: 'OPERASIONAL',
            items: filterItems([
                { title: 'Instalasi', href: '/installations', icon: ClipboardList, ready: true, allowed: true },
                { title: 'Penggantian', href: '/replacements', icon: RefreshCw, ready: true, allowed: true },
            ]),
        },
        {
            title: 'INVENTARIS',
            items: filterItems([
                { title: 'Tools', href: '/inventories/tools', icon: Wrench, ready: true, allowed: true },
                { title: 'Consumables', href: '/inventories/consumables', icon: Package, ready: true, allowed: true },
            ]),
        },
    ].filter((group) => group.items.length > 0);
});

</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>

            <div v-if="project" class="px-2 text-xs text-muted-foreground group-data-[collapsible=icon]:hidden">
                Project: <span class="font-medium text-foreground">{{ project.name }}</span>
            </div>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :groups="mainNavGroups" />
        </SidebarContent>

        <SidebarFooter>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton as-child tooltip="Ganti project">
                        <Link href="/project?switch=1">
                            <ArrowLeftRight />
                            <span>Ganti project</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
