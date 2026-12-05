<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { compressImage } from '@/lib/compressImage';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed, ref } from 'vue';

type Status = 'installed' | 'pending' | 'not_required';

interface DeviceRow {
    id: string;
    name: string;
    need_sn: boolean;
    need_photo: boolean;
    item: { status: Status; serial_number: string | null; photo_url: string | null } | null;
}
interface Shared {
    can: Record<string, boolean>;
    [key: string]: unknown;
}

const props = defineProps<{
    unit: { id: string; unit_no: string; type: string };
    installation: {
        id: string;
        installed_at: string;
        updated_by_name: string | null;
        updated_at: string | null;
    } | null;
    devices: DeviceRow[];
}>();

const page = usePage<Shared>();
const readonly = computed(() => !page.props.can?.writeInstall);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Instalasi', href: '/installations' },
    { title: `Unit ${props.unit.unit_no}`, href: `/installations/unit/${props.unit.id}/detail` },
    { title: props.installation ? 'Ubah' : 'Isi', href: `/installations/unit/${props.unit.id}` },
];

const todayLocal = () => {
    const d = new Date();
    const p = (n: number) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
};

const form = useForm({
    installed_at: props.installation?.installed_at ?? todayLocal(),
    items: props.devices.map((d) => ({
        device_id: d.id,
        status: (d.item?.status ?? 'pending') as Status,
        serial_number: d.item?.serial_number ?? '',
        photo: null as File | null,
        remove_photo: false,
    })),
});

const err = (key: string) => (form.errors as Record<string, string | undefined>)[key];

const installedCount = computed(() => form.items.filter((i) => i.status === 'installed').length);
const notRequiredCount = computed(() => form.items.filter((i) => i.status === 'not_required').length);

const markAllInstalled = () => {
    form.items.forEach((i) => {
        if (i.status !== 'not_required') i.status = 'installed';
    });
};

const picking = ref<number | null>(null);

const onPick = async (i: number, e: Event) => {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0];

    if (!file) {
        form.items[i].photo = null;
        return;
    }

    picking.value = i;
    form.items[i].photo = await compressImage(file);
    form.items[i].remove_photo = false;
    picking.value = null;
};

const sizeKb = (f: File) => Math.max(1, Math.round(f.size / 1024));

const submit = () => {
    form.post(route('installations.save', props.unit.id), {
        forceFormData: true,
        preserveScroll: true,
    });
};

// Batal: kembali ke detail jika datanya sudah ada, selain itu ke daftar
const backHref = props.installation ? route('installations.show', props.unit.id) : route('installations.index');
</script>

<template>
    <Head :title="`Instalasi unit ${unit.unit_no}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h1 class="text-xl font-semibold">Unit {{ unit.unit_no }}</h1>
                    <p class="text-sm text-muted-foreground">
                        {{ unit.type || 'Tipe belum diisi' }} &middot; {{ installedCount }} dari {{ devices.length - notRequiredCount }} device terpasang<template v-if="notRequiredCount > 0"> &middot; {{ notRequiredCount }} tidak diperlukan</template>
                    </p>
                    <p v-if="installation?.updated_at" class="text-xs text-muted-foreground">
                        Terakhir diubah {{ installation.updated_at }}<template v-if="installation.updated_by_name"> oleh {{ installation.updated_by_name }}</template>
                    </p>
                </div>
                <Button v-if="!readonly" type="button" variant="outline" size="sm" @click="markAllInstalled">Tandai semua terpasang</Button>
            </div>

            <p v-if="readonly" class="rounded-md border px-4 py-2 text-sm text-muted-foreground">Anda hanya bisa melihat data ini.</p>

            <form @submit.prevent="submit" class="grid w-full max-w-3xl gap-5">
                <div class="grid gap-4 sm:max-w-xs">
                    <div class="grid gap-2">
                        <Label for="installed_at">Tanggal instalasi</Label>
                        <Input id="installed_at" type="date" v-model="form.installed_at" required :disabled="readonly" />
                        <InputError :message="form.errors.installed_at" />
                    </div>
                </div>

                <p v-if="devices.length === 0" class="rounded-md border px-4 py-6 text-center text-sm text-muted-foreground">
                    Belum ada device aktif. Tambahkan dulu di menu Master Device.
                </p>

                <div v-for="(d, i) in devices" :key="d.id" class="grid gap-3 rounded-lg border p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-medium">{{ d.name }}</span>
                            <span v-if="d.need_sn" class="ml-2 rounded bg-muted px-1.5 py-0.5 text-xs text-muted-foreground">SN</span>
                            <span v-if="d.need_photo" class="ml-1 rounded bg-muted px-1.5 py-0.5 text-xs text-muted-foreground">Foto</span>
                        </div>

                        <div class="flex w-full overflow-hidden rounded-md border text-sm sm:inline-flex sm:w-auto">
                            <button
                                type="button"
                                class="flex-1 px-4 py-2 sm:flex-none sm:px-3 sm:py-1"
                                :class="form.items[i].status === 'installed' ? 'bg-green-600 text-white' : 'hover:bg-muted'"
                                :disabled="readonly"
                                @click="form.items[i].status = 'installed'"
                            >
                                Terpasang
                            </button>
                            <button
                                type="button"
                                class="flex-1 border-l px-4 py-2 sm:flex-none sm:px-3 sm:py-1"
                                :class="form.items[i].status === 'pending' ? 'bg-amber-500 text-white' : 'hover:bg-muted'"
                                :disabled="readonly"
                                @click="form.items[i].status = 'pending'"
                            >
                                Pending
                            </button>
                            <button
                                type="button"
                                class="flex-1 border-l px-2 py-2 text-center leading-tight sm:flex-none sm:px-3 sm:py-1"
                                :class="form.items[i].status === 'not_required' ? 'bg-slate-600 text-white' : 'hover:bg-muted'"
                                :disabled="readonly"
                                @click="form.items[i].status = 'not_required'"
                            >
                                Tidak diperlukan
                            </button>
                        </div>
                    </div>

                    <p
                        v-if="form.items[i].status === 'not_required' && (d.item?.serial_number || d.item?.photo_url)"
                        class="text-xs text-amber-700 dark:text-amber-400"
                    >
                        Serial number dan foto yang sudah tersimpan untuk device ini akan dihapus saat Anda menyimpan.
                    </p>

                    <div v-if="d.need_sn && form.items[i].status !== 'not_required'" class="grid gap-1">
                        <Label :for="`sn-${i}`">
                            Serial number<span v-if="form.items[i].status === 'installed'" class="text-red-600"> *</span>
                        </Label>
                        <Input
                            :id="`sn-${i}`"
                            v-model="form.items[i].serial_number"
                            autocomplete="off"
                            :disabled="readonly"
                            placeholder="Nomor seri perangkat"
                        />
                        <InputError :message="err(`items.${i}.serial_number`)" />
                    </div>

                    <div v-if="d.need_photo && form.items[i].status !== 'not_required'" class="grid gap-2">
                        <Label :for="`photo-${i}`">
                            Foto<span v-if="form.items[i].status === 'installed'" class="text-red-600"> *</span>
                        </Label>

                        <div v-if="d.item?.photo_url && !form.items[i].remove_photo" class="flex items-center gap-3">
                            <a :href="d.item.photo_url" target="_blank" rel="noopener">
                                <img :src="d.item.photo_url" alt="Foto device" class="h-20 rounded-md border object-cover" loading="lazy" />
                            </a>
                            <label v-if="!readonly" class="flex items-center gap-2 text-sm">
                                <input type="checkbox" v-model="form.items[i].remove_photo" class="size-4 rounded border-input" />
                                Hapus foto ini
                            </label>
                        </div>

                        <template v-if="!readonly">
                            <input
                                :id="`photo-${i}`"
                                type="file"
                                accept="image/*"
                                class="block w-full text-sm file:mr-3 file:rounded-md file:border file:bg-muted file:px-3 file:py-1.5 file:text-sm"
                                @change="onPick(i, $event)"
                            />
                            <p v-if="picking === i" class="text-xs text-muted-foreground">Memproses foto...</p>
                            <p v-else-if="form.items[i].photo" class="text-xs text-muted-foreground">
                                {{ form.items[i].photo!.name }} &middot; {{ sizeKb(form.items[i].photo!) }} KB (akan menggantikan foto lama)
                            </p>
                        </template>
                        <InputError :message="err(`items.${i}.photo`)" />
                    </div>
                </div>

                <div v-if="!readonly && devices.length > 0" class="flex gap-2">
                    <Button type="submit" :disabled="form.processing || picking !== null">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Simpan
                    </Button>
                    <Button as-child variant="outline">
                        <Link :href="backHref">Batal</Link>
                    </Button>
                </div>
                <div v-else>
                    <Button as-child variant="outline">
                        <Link :href="route('installations.index')">Kembali</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
