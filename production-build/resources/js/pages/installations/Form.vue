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

type Status = 'installed' | 'pending';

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
        remarks: string | null;
        updated_by_name: string | null;
        updated_at: string | null;
    } | null;
    devices: DeviceRow[];
}>();

const page = usePage<Shared>();
const readonly = computed(() => !page.props.can?.writeInstall);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Instalasi', href: '/installations' },
    { title: `Unit ${props.unit.unit_no}`, href: `/installations/unit/${props.unit.id}` },
];

const todayLocal = () => {
    const d = new Date();
    const p = (n: number) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
};

const form = useForm({
    installed_at: props.installation?.installed_at ?? todayLocal(),
    remarks: props.installation?.remarks ?? '',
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

const markAllInstalled = () => {
    form.items.forEach((i) => (i.status = 'installed'));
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
</script>

<template>
    <Head :title="`Instalasi unit ${unit.unit_no}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h1 class="text-xl font-semibold">Unit {{ unit.unit_no }}</h1>
                    <p class="text-sm text-muted-foreground">
                        {{ unit.type || 'Tipe belum diisi' }} &middot; {{ installedCount }} dari {{ devices.length }} device terpasang
                    </p>
                    <p v-if="installation?.updated_at" class="text-xs text-muted-foreground">
                        Terakhir diubah {{ installation.updated_at }}<template v-if="installation.updated_by_name"> oleh {{ installation.updated_by_name }}</template>
                    </p>
                </div>
                <Button v-if="!readonly" type="button" variant="outline" size="sm" @click="markAllInstalled">Tandai semua terpasang</Button>
            </div>

            <p v-if="readonly" class="rounded-md border px-4 py-2 text-sm text-muted-foreground">Anda hanya bisa melihat data ini.</p>

            <form @submit.prevent="submit" class="grid max-w-3xl gap-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="installed_at">Tanggal instalasi</Label>
                        <Input id="installed_at" type="date" v-model="form.installed_at" required :disabled="readonly" />
                        <InputError :message="form.errors.installed_at" />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="remarks">Catatan</Label>
                        <textarea
                            id="remarks"
                            v-model="form.remarks"
                            rows="2"
                            :disabled="readonly"
                            class="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        />
                        <InputError :message="form.errors.remarks" />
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

                        <div class="inline-flex overflow-hidden rounded-md border text-sm">
                            <button
                                type="button"
                                class="px-3 py-1"
                                :class="form.items[i].status === 'installed' ? 'bg-green-600 text-white' : 'hover:bg-muted'"
                                :disabled="readonly"
                                @click="form.items[i].status = 'installed'"
                            >
                                Terpasang
                            </button>
                            <button
                                type="button"
                                class="border-l px-3 py-1"
                                :class="form.items[i].status === 'pending' ? 'bg-amber-500 text-white' : 'hover:bg-muted'"
                                :disabled="readonly"
                                @click="form.items[i].status = 'pending'"
                            >
                                Pending
                            </button>
                        </div>
                    </div>

                    <div v-if="d.need_sn" class="grid gap-1">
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

                    <div v-if="d.need_photo" class="grid gap-2">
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
                        <Link :href="route('installations.index')">Batal</Link>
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
