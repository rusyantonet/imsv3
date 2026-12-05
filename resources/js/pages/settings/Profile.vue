<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';

import FlashMessage from '@/components/FlashMessage.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem } from '@/types';

const props = defineProps<{
    account: {
        name: string;
        username: string;
        role_label: string;
        is_admin: boolean;
        projects: string[];
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Pengaturan profil',
        href: '/settings/profile',
    },
];

const form = useForm({
    name: props.account.name,
});

const submit = () => {
    form.patch(route('profile.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Pengaturan profil" />

        <SettingsLayout>
            <div class="flex flex-col space-y-6">
                <FlashMessage />

                <HeadingSmall title="Informasi profil" description="Ubah nama Anda. Username, peran, dan akses project diatur oleh administrator." />

                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid gap-2">
                        <Label for="name">Nama</Label>
                        <Input id="name" class="mt-1 block w-full" v-model="form.name" required autocomplete="name" placeholder="Nama lengkap" />
                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="username">Username</Label>
                        <Input id="username" class="mt-1 block w-full" :model-value="account.username" disabled />
                    </div>

                    <div class="grid gap-2">
                        <Label for="role">Peran</Label>
                        <Input id="role" class="mt-1 block w-full" :model-value="account.role_label" disabled />
                    </div>

                    <div class="grid gap-2">
                        <Label>Akses project</Label>
                        <p v-if="account.is_admin" class="rounded-md border px-3 py-2 text-sm text-muted-foreground">Semua project</p>
                        <p v-else-if="account.projects.length === 0" class="rounded-md border px-3 py-2 text-sm text-muted-foreground">
                            Belum ada project
                        </p>
                        <div v-else class="flex flex-wrap gap-2">
                            <span v-for="p in account.projects" :key="p" class="break-words rounded-md border px-3 py-1.5 text-sm">{{ p }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <Button :disabled="form.processing">Simpan</Button>
                    </div>
                </form>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
