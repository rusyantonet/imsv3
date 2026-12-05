<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

interface Unit {
    id: string;
    unit_no: string;
    type: string;
    notes: string | null;
    active: boolean;
}

const props = defineProps<{ unit: Unit | null }>();

const isEdit = props.unit !== null;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Master Unit', href: '/units' },
    { title: isEdit ? 'Ubah unit' : 'Tambah unit', href: isEdit ? `/units/${props.unit!.id}/edit` : '/units/create' },
];

const form = useForm({
    unit_no: props.unit?.unit_no ?? '',
    type: props.unit?.type ?? '',
    notes: props.unit?.notes ?? '',
    active: props.unit?.active ?? true,
});

const submit = () => {
    if (isEdit) {
        form.put(route('units.update', props.unit!.id));
    } else {
        form.post(route('units.store'));
    }
};
</script>

<template>
    <Head :title="isEdit ? 'Ubah unit' : 'Tambah unit'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <h1 class="text-xl font-semibold">{{ isEdit ? 'Ubah unit' : 'Tambah unit' }}</h1>

            <form @submit.prevent="submit" class="grid w-full max-w-xl gap-5">
                <div class="grid gap-2">
                    <Label for="unit_no">Nomor unit</Label>
                    <Input id="unit_no" v-model="form.unit_no" required autofocus placeholder="mis. DT-101" />
                    <InputError :message="form.errors.unit_no" />
                </div>

                <div class="grid gap-2">
                    <Label for="type">Tipe</Label>
                    <Input id="type" v-model="form.type" placeholder="mis. Dump Truck" />
                    <InputError :message="form.errors.type" />
                </div>

                <div class="grid gap-2">
                    <Label for="notes">Catatan</Label>
                    <textarea
                        id="notes"
                        v-model="form.notes"
                        rows="3"
                        class="flex min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                    <InputError :message="form.errors.notes" />
                </div>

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
                        <Link :href="route('units.index')">Batal</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
