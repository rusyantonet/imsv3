<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { compressImage } from '@/lib/compressImage';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface UnitRow {
    id: string;
    unit_no: string;
    type: string;
}
interface DeviceRow {
    id: string;
    name: string;
    need_sn: boolean;
    serial_number: string | null;
}

const props = defineProps<{
    units: UnitRow[];
    unit: UnitRow | null;
    devices: DeviceRow[];
    reasons: { value: string; label: string }[];
    presetDevice: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Penggantian', href: '/replacements' },
    { title: 'Catat penggantian', href: '/replacements/create' },
];

const todayLocal = () => {
    const d = new Date();
    const p = (n: number) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
};

const form = useForm({
    unit_id: props.unit?.id ?? '',
    device_id: props.devices.some((d) => d.id === props.presetDevice) ? props.presetDevice : '',
    replaced_at: todayLocal(),
    reason: '',
    new_sn: '',
    note: '',
    photo: null as File | null,
});

// Daftar device hanya valid jika sesuai unit yang sedang dipilih
const deviceListReady = computed(() => !!form.unit_id && props.unit?.id === form.unit_id);
const selectedDevice = computed(() => (deviceListReady.value ? props.devices.find((d) => d.id === form.device_id) ?? null : null));

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50';

const onUnitChange = () => {
    form.device_id = '';
    form.new_sn = '';
    form.clearErrors('device_id', 'new_sn');

    if (!form.unit_id) {
        return;
    }

    // Muat ulang hanya daftar device milik unit terpilih; isian form tetap
    router.get(route('replacements.create'), { unit: form.unit_id }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['unit', 'devices'],
    });
};

const picking = ref(false);

const onPick = async (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];

    if (!file) {
        form.photo = null;
        return;
    }

    picking.value = true;
    form.photo = await compressImage(file);
    picking.value = false;
};

const sizeKb = (f: File) => Math.max(1, Math.round(f.size / 1024));

const submit = () => {
    form.post(route('replacements.store'), {
        forceFormData: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Catat penggantian" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <h1 class="text-xl font-semibold">Catat penggantian perangkat</h1>

            <form @submit.prevent="submit" class="grid w-full max-w-xl gap-5">
                <div class="grid gap-2">
                    <Label for="unit_id">Unit</Label>
                    <select id="unit_id" v-model="form.unit_id" :class="selectClass" required @change="onUnitChange">
                        <option value="">Pilih unit</option>
                        <option v-for="u in units" :key="u.id" :value="u.id">{{ u.unit_no }}{{ u.type ? ` (${u.type})` : '' }}</option>
                    </select>
                    <InputError :message="form.errors.unit_id" />
                </div>

                <div v-if="deviceListReady" class="grid gap-2">
                    <Label for="device_id">Device yang diganti</Label>

                    <p v-if="devices.length === 0" class="rounded-md border px-3 py-3 text-sm text-muted-foreground">
                        Unit ini belum punya device berstatus Terpasang, jadi belum ada yang bisa diganti.
                    </p>

                    <select v-else id="device_id" v-model="form.device_id" :class="selectClass" required>
                        <option value="">Pilih device</option>
                        <option v-for="d in devices" :key="d.id" :value="d.id">{{ d.name }}</option>
                    </select>
                    <InputError :message="form.errors.device_id" />
                </div>

                <template v-if="selectedDevice">
                    <div class="grid gap-2 sm:max-w-xs">
                        <Label for="replaced_at">Tanggal penggantian</Label>
                        <Input id="replaced_at" type="date" v-model="form.replaced_at" required />
                        <InputError :message="form.errors.replaced_at" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="reason">Alasan</Label>
                        <select id="reason" v-model="form.reason" :class="selectClass" required>
                            <option value="">Pilih alasan</option>
                            <option v-for="r in reasons" :key="r.value" :value="r.value">{{ r.label }}</option>
                        </select>
                        <InputError :message="form.errors.reason" />
                    </div>

                    <template v-if="selectedDevice.need_sn">
                        <div class="grid gap-2">
                            <Label for="old_sn">Serial number lama</Label>
                            <Input id="old_sn" :model-value="selectedDevice.serial_number || '-'" disabled />
                        </div>

                        <div class="grid gap-2">
                            <Label for="new_sn">Serial number baru <span class="text-red-600">*</span></Label>
                            <Input id="new_sn" v-model="form.new_sn" autocomplete="off" required placeholder="Nomor seri perangkat pengganti" />
                            <InputError :message="form.errors.new_sn" />
                        </div>
                    </template>
                    <p v-else class="text-xs text-muted-foreground">Device ini tidak memakai serial number.</p>

                    <div class="grid gap-2">
                        <Label for="note">Catatan (opsional)</Label>
                        <textarea
                            id="note"
                            v-model="form.note"
                            rows="3"
                            class="flex min-h-20 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        />
                        <InputError :message="form.errors.note" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="photo">Foto (opsional)</Label>
                        <input
                            id="photo"
                            type="file"
                            accept="image/*"
                            class="block w-full text-sm file:mr-3 file:rounded-md file:border file:bg-muted file:px-3 file:py-1.5 file:text-sm"
                            @change="onPick"
                        />
                        <p v-if="picking" class="text-xs text-muted-foreground">Memproses foto...</p>
                        <p v-else-if="form.photo" class="break-all text-xs text-muted-foreground">{{ form.photo.name }} &middot; {{ sizeKb(form.photo) }} KB</p>
                        <InputError :message="form.errors.photo" />
                    </div>

                    <p class="text-xs text-muted-foreground">
                        Saat disimpan, serial number pada data instalasi unit ini ikut diganti ke yang baru.
                    </p>
                </template>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <Button type="submit" class="w-full sm:w-auto" :disabled="form.processing || picking || !selectedDevice">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Simpan
                    </Button>
                    <Button as-child variant="outline" class="w-full sm:w-auto">
                        <Link :href="route('replacements.index')">Batal</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
