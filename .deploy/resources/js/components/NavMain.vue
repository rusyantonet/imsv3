<script setup lang="ts">
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
// Hapus import SharedData
import { Link, usePage } from '@inertiajs/vue3';
import type { Component } from 'vue';

interface NavItem {
    title: string;
    url: string;
    icon: Component;
}

interface NavGroup {
    title?: string;
    items: NavItem[];
}

defineProps<{
    groups: NavGroup[];
}>();

const page = usePage();
</script>

<template>
    <SidebarGroup
        v-for="group in groups"
        :key="group.title ?? 'dashboard'"
        class="px-2 py-0"
    >
        <SidebarGroupLabel v-if="group.title">
            {{ group.title }}
        </SidebarGroupLabel>

        <SidebarMenu>
            <SidebarMenuItem
                v-for="item in group.items"
                :key="item.title"
            >
                <SidebarMenuButton
                    as-child
                    :is-active="item.url === page.url"
                >
                    <Link :href="item.url">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>