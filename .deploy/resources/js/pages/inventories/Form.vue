<script setup lang="ts">
import FlashMessage from '@/components/FlashMessage.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';

interface Inventory {
    id: string;
    name: string;
    quantity: number;
    unit: string;
    status: string;
    remarks: string | null;
}

const props = defineProps<{
    type: 'tools' | 'consumables';
    label: string;
    inventory: Inventory | null;
    units: string[];
    statuses: string[];
}>();

const isEdit = !!props.inventory;

const breadcrumbs: BreadcrumbItem[] = [
    { title: props.label, href: `/inventories/${props.type}` },
    {
        title: isEdit ? 'Ubah' : 'Tambah',
        href: '#',
    },
];

const form = useForm({
    name: props.inventory?.name ?? '',
    quantity: props.inventory?.quantity ?? 0,
    unit: props.inventory?.unit ?? 'ea',
    status: props.inventory?.status ?? 'bagus',
    remarks: props.inventory?.remarks ?? '',
});

const submit = () => {
    if (isEdit && props.inventory) {
        form.put(
            route('inventories.update', [props.type, props.inventory.id]),
        );
    } else {
        form.post(route('inventories.store', props.type));
    }
};
</script>

<template>
    <Head :title="`${isEdit ? 'Ubah' : 'Tambah'} ${label}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashMessage />

            <div>
                <h1 class="text-xl font-semibold">
                    {{ isEdit ? 'Ubah' : 'Tambah' }} {{ label }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    Lengkapi informasi inventaris berikut.
                </p>
            </div>

            <form @submit.prevent="submit" class="grid w-full max-w-2xl gap-5">
                <div class="grid gap-2">
                    <label for="name" class="text-sm font-medium">Nama</label>
                    <Input
                        id="name"
                        v-model="form.name"
                        placeholder="Masukkan nama inventaris"
                        maxlength="150"
                        required
                    />
                    <p v-if="form.errors.name" class="text-sm text-destructive">
                        {{ form.errors.name }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <label for="quantity" class="text-sm font-medium">Jumlah</label>
                        <Input
                            id="quantity"
                            v-model.number="form.quantity"
                            type="number"
                            min="0"
                            step="1"
                            required
                        />
                        <p v-if="form.errors.quantity" class="text-sm text-destructive">
                            {{ form.errors.quantity }}
                        </p>
                    </div>

                    <div class="grid gap-2">
                        <label for="unit" class="text-sm font-medium">Satuan</label>
                        <select
                            id="unit"
                            v-model="form.unit"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            required
                        >
                            <option v-for="unit in units" :key="unit" :value="unit">
                                {{ unit }}
                            </option>
                        </select>
                        <p v-if="form.errors.unit" class="text-sm text-destructive">
                            {{ form.errors.unit }}
                        </p>
                    </div>
                </div>

                <div class="grid gap-2">
                    <label for="status" class="text-sm font-medium">Status</label>
                    <select
                        id="status"
                        v-model="form.status"
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                        required
                    >
                        <option v-for="status in statuses" :key="status" :value="status">
                            {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                        </option>
                    </select>
                    <p v-if="form.errors.status" class="text-sm text-destructive">
                        {{ form.errors.status }}
                    </p>
                </div>

                <div class="grid gap-2">
                    <label for="remarks" class="text-sm font-medium">Keterangan</label>
                    <textarea
                        id="remarks"
                        v-model="form.remarks"
                        rows="4"
                        maxlength="2000"
                        placeholder="Keterangan tambahan (opsional)"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                    />
                    <p v-if="form.errors.remarks" class="text-sm text-destructive">
                        {{ form.errors.remarks }}
                    </p>
                </div>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button as-child variant="outline">
                        <Link :href="route('inventories.index', type)">
                            Batal
                        </Link>
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
