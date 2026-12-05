<script setup lang="ts">
import FlashMessage from '@/components/FlashMessage.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed } from 'vue';

interface Column {
    header: string;
    required: boolean;
    help: string;
}
interface TypeInfo {
    key: string;
    label: string;
    description: string;
    columns: Column[];
}

const props = defineProps<{
    types: TypeInfo[];
    hasPending: boolean;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Import Data', href: '/imports' }];

const form = useForm({
    type: props.types[0]?.key ?? '',
    file: null as File | null,
});

const current = computed(() => props.types.find((t) => t.key === form.type) ?? null);

const onFile = (e: Event) => {
    form.file = (e.target as HTMLInputElement).files?.[0] ?? null;
};

const submit = () => {
    form.post(route('imports.check'), { forceFormData: true });
};

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50';
</script>

<template>

    <Head title="Import Data" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashMessage />

            <div>
                <h1 class="text-xl font-semibold">Import Data</h1>
                <p class="text-sm text-muted-foreground">Tambah data banyak sekaligus dari file CSV. File diperiksa dulu
                    dan baru disimpan setelah Anda setuju.</p>
            </div>

            <div v-if="hasPending"
                class="flex flex-col gap-2 rounded-lg border border-amber-500/40 bg-amber-500/10 p-4 text-sm sm:flex-row sm:items-center sm:justify-between">
                <span>Ada file yang sudah diperiksa dan menunggu konfirmasi.</span>
                <Button as-child size="sm" variant="outline" class="w-full sm:w-auto">
                    <Link :href="route('imports.preview')">Lanjutkan</Link>
                </Button>
            </div>

            <div class="grid min-w-0 gap-4 xl:grid-cols-2">
                <form @submit.prevent="submit" class="grid min-w-0 content-start gap-4 rounded-lg border p-4">
                    <h2 class="font-medium">Unggah file CSV</h2>

                    <div class="grid gap-2">
                        <Label for="type">Jenis data</Label>
                        <select id="type" v-model="form.type" :class="selectClass" required>
                            <option v-for="t in types" :key="t.key" :value="t.key">{{ t.label }}</option>
                        </select>
                        <InputError :message="form.errors.type" />
                    </div>

                    <div v-if="current" class="grid gap-3 rounded-md bg-muted/40 p-3 text-sm">
                        <p class="break-words">{{ current.description }}</p>

                        <ul class="grid gap-2">
                            <li v-for="c in current.columns" :key="c.header" class="grid gap-0.5">
                                <span class="flex flex-wrap items-center gap-2">
                                    <code
                                        class="break-all rounded bg-background px-1.5 py-0.5 text-xs">{{ c.header }}</code>
                                    <span v-if="c.required" class="text-xs text-red-600 dark:text-red-400">wajib</span>
                                    <span v-else class="text-xs text-muted-foreground">opsional</span>
                                </span>
                                <span class="break-words text-xs text-muted-foreground">{{ c.help }}</span>
                            </li>
                        </ul>

                        <a :href="route('imports.template', { type: current.key })"
                            class="w-fit text-sm font-medium underline underline-offset-4">
                            Unduh template {{ current.label }}
                        </a>
                    </div>

                    <div class="grid gap-2">
                        <Label for="file">File CSV</Label>
                        <input id="file" type="file" accept=".csv,.txt,text/csv"
                            class="block w-full text-sm file:mr-3 file:rounded-md file:border file:bg-muted file:px-3 file:py-1.5 file:text-sm"
                            @change="onFile" />
                        <p class="text-xs text-muted-foreground">Maksimal 2 MB dan 2000 baris data. Pemisah koma, titik
                            koma, atau tab terdeteksi otomatis.</p>
                        <InputError :message="form.errors.file" />
                    </div>

                    <Button type="submit" class="w-full sm:w-fit" :disabled="form.processing || !form.file">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Periksa file
                    </Button>
                </form>

            </div>
        </div>
    </AppLayout>
</template>
