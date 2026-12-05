<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const props = defineProps<{
    project: { id: string; name: string; active: boolean } | null;
}>();

const isEdit = props.project !== null;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Project', href: '/projects' },
    { title: isEdit ? 'Ubah project' : 'Tambah project', href: isEdit ? `/projects/${props.project!.id}/edit` : '/projects/create' },
];

const form = useForm({
    name: props.project?.name ?? '',
    active: props.project?.active ?? true,
});

const submit = () => {
    if (isEdit) {
        form.put(route('projects.update', props.project!.id));
    } else {
        form.post(route('projects.store'));
    }
};
</script>

<template>
    <Head :title="isEdit ? 'Ubah project' : 'Tambah project'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <h1 class="text-xl font-semibold">{{ isEdit ? 'Ubah project' : 'Tambah project' }}</h1>

            <form @submit.prevent="submit" class="grid w-full max-w-xl gap-5">
                <div class="grid gap-2">
                    <Label for="name">Nama project</Label>
                    <Input id="name" v-model="form.name" required autofocus placeholder="mis. Tambang Utara" />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" v-model="form.active" class="size-4 rounded border-input" />
                        Aktif
                    </label>
                    <p class="text-xs text-muted-foreground">Project nonaktif tidak bisa dipilih saat masuk.</p>
                    <InputError :message="form.errors.active" />
                </div>

                <p v-if="!isEdit" class="text-xs text-muted-foreground">
                    Project baru masih kosong. Isi device dan unit lewat menu Master, dan tugaskan pengguna lewat menu Pengguna.
                </p>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <Button type="submit" class="w-full sm:w-auto" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Simpan
                    </Button>
                    <Button as-child variant="outline" class="w-full sm:w-auto">
                        <Link :href="route('projects.index')">Batal</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
