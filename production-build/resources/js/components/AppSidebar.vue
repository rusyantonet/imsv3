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
    RefreshCw,
    Truck,
    Users,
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

const mainNavItems = computed<NavItem[]>(() => {
    const items: IMSNavItem[] = [
        { title: 'Dashboard', href: '/dashboard', icon: LayoutGrid, ready: true, allowed: true },
        { title: 'Instalasi', href: '/installations', icon: ClipboardList, ready: true, allowed: true },
        { title: 'Penggantian', href: '/replacements', icon: RefreshCw, ready: false, allowed: true },
        { title: 'Master Unit', href: '/units', icon: Truck, ready: true, allowed: !!can.value.manageMaster },
        { title: 'Master Device', href: '/devices', icon: Cpu, ready: true, allowed: !!can.value.manageMaster },
        { title: 'Pengguna', href: '/users', icon: Users, ready: false, allowed: !!can.value.manageUsers },
        { title: 'Project', href: '/projects', icon: FolderKanban, ready: false, allowed: !!can.value.manageProjects },
        { title: 'Panduan', href: '/guides', icon: BookOpen, ready: false, allowed: true },
    ];

    return items
        .filter((item) => item.ready && item.allowed)
        // NavMain bawaan membaca `url`, sedangkan tipe NavItem memakai `href`: isi keduanya
        .map((item) => ({ ...item, url: item.href }));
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
            <NavMain :items="mainNavItems" />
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
