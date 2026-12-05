<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

interface Device {
    id: string;
    name: string;
    need_sn: boolean;
    need_photo: boolean;
    active: boolean;
    sort: number;
}

const props = defineProps<{
    device: Device | null;
    nextSort: number;
}>();

const isEdit = props.device !== null;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Master Device', href: '/devices' },
    { title: isEdit ? 'Ubah device' : 'Tambah device', href: isEdit ? `/devices/${props.device!.id}/edit` : '/devices/create' },
];

const form = useForm({
    name: props.device?.name ?? '',
    sort: String(props.device?.sort ?? props.nextSort),
    need_sn: props.device?.need_sn ?? false,
    need_photo: props.device?.need_photo ?? false,
    active: props.device?.active ?? true,
});

const submit = () => {
    if (isEdit) {
        form.put(route('devices.update', props.device!.id));
    } else {
        form.post(route('devices.store'));
    }
};
</script>

<template>
    <Head :title="isEdit ? 'Ubah device' : 'Tambah device'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <h1 class="text-xl font-semibold">{{ isEdit ? 'Ubah device' : 'Tambah device' }}</h1>

            <form @submit.prevent="submit" class="grid w-full max-w-xl gap-5">
                <div class="grid gap-2">
                    <Label for="name">Nama device</Label>
                    <Input id="name" v-model="form.name" required autofocus placeholder="mis. GPS Tracker" />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="sort">Urutan tampil</Label>
                    <Input id="sort" type="number" min="0" max="9999" v-model="form.sort" required />
                    <p class="text-xs text-muted-foreground">Angka kecil tampil lebih dulu di form instalasi.</p>
                    <InputError :message="form.errors.sort" />
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" v-model="form.need_sn" class="size-4 rounded border-input" />
                    Perlu serial number
                </label>
                <InputError :message="form.errors.need_sn" />

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" v-model="form.need_photo" class="size-4 rounded border-input" />
                    Perlu foto
                </label>
                <InputError :message="form.errors.need_photo" />

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" v-model="form.active" class="size-4 rounded border-input" />
                    Aktif
                </label>
                <InputError :message="form.errors.active" />

                <div class="flex gap-2">
                    <Button type="submit" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Simpan
                    </Button>
                    <Button as-child variant="outline">
                        <Link :href="route('devices.index')">Batal</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
