<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{
    projects: { id: string; name: string }[];
    currentProjectId?: string | null;
}>();

const form = useForm({
    project_id: '',
});

const choose = (id: string) => {
    form.project_id = id;
    form.post(route('project.store'));
};
</script>

<template>
    <AuthBase title="Pilih project" description="Pilih project yang akan Anda kerjakan">
        <Head title="Pilih project" />

        <div class="flex flex-col gap-3">
            <Button
                v-for="p in projects"
                :key="p.id"
                type="button"
                :variant="p.id === currentProjectId ? 'default' : 'outline'"
                class="h-auto w-full justify-start whitespace-normal break-words py-2 text-left"
                :disabled="form.processing"
                @click="choose(p.id)"
            >
                <LoaderCircle v-if="form.processing && form.project_id === p.id" class="h-4 w-4 animate-spin" />
                {{ p.name }}
            </Button>

            <InputError :message="form.errors.project_id" />

            <div class="mt-4 text-center text-sm text-muted-foreground">
                <Link :href="route('logout')" method="post" as="button" class="underline">Keluar</Link>
            </div>
        </div>
    </AuthBase>
</template>
