<script setup lang="ts">
import FlashMessage from '@/components/FlashMessage.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const props = defineProps<{
    type_label: string;
    filename: string;
    rows_total: number;
    summary: { label: string; value: number }[];
    warnings: string[];
    errors: { line: number; message: string }[];
    errors_total: number;
    sample: Record<string, string>[];
    can_commit: boolean;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Import Data', href: '/imports' },
    { title: 'Hasil pemeriksaan', href: '/imports/preview' },
];

const form = useForm({});

const commit = () => {
    form.post(route('imports.commit'));
};

const cancel = () => {
    router.post(route('imports.cancel'));
};
</script>

<template>
    <Head title="Hasil pemeriksaan import" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 rounded-xl p-4">
            <FlashMessage />

            <div class="min-w-0">
                <h1 class="text-xl font-semibold">Hasil pemeriksaan</h1>
                <p class="break-all text-sm text-muted-foreground">{{ type_label }} &middot; {{ filename }}</p>
            </div>

            <div
                v-if="can_commit"
                class="rounded-lg border border-green-600/30 bg-green-600/10 px-4 py-3 text-sm text-green-700 dark:text-green-400"
            >
                Semua {{ rows_total }} baris lolos pemeriksaan. Belum ada yang disimpan sampai Anda menekan <strong>Simpan import</strong>.
            </div>
            <div v-else class="rounded-lg border border-red-600/30 bg-red-600/10 px-4 py-3 text-sm text-red-700 dark:text-red-400">
                Ditemukan {{ errors_total }} kesalahan. Tidak ada yang disimpan. Perbaiki file, lalu unggah ulang.
            </div>

            <div class="grid min-w-0 gap-3 rounded-lg border p-4">
                <h2 class="font-medium">Ringkasan</h2>
                <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                    <div v-for="s in summary" :key="s.label" class="rounded-md border px-3 py-2">
                        <div class="text-xs text-muted-foreground">{{ s.label }}</div>
                        <div class="text-lg font-semibold">{{ s.value }}</div>
                    </div>
                </div>
            </div>

            <div v-if="warnings.length > 0" class="grid min-w-0 gap-2 rounded-lg border border-amber-500/40 bg-amber-500/10 p-4 text-sm">
                <h2 class="font-medium">Perlu diperhatikan</h2>
                <ul class="grid list-disc gap-1 pl-5">
                    <li v-for="(w, i) in warnings" :key="i" class="break-words">{{ w }}</li>
                </ul>
            </div>

            <div v-if="errors.length > 0" class="grid min-w-0 gap-2 rounded-lg border border-red-600/30 p-4 text-sm">
                <h2 class="font-medium">Kesalahan ({{ errors_total }})</h2>
                <ul class="grid gap-1.5">
                    <li v-for="(e, i) in errors" :key="i" class="break-words">
                        <span class="font-medium">Baris {{ e.line }}:</span> {{ e.message }}
                    </li>
                </ul>
                <p v-if="errors_total > errors.length" class="text-xs text-muted-foreground">
                    ...dan {{ errors_total - errors.length }} kesalahan lainnya. Perbaiki yang di atas dulu, lalu unggah ulang untuk melihat sisanya.
                </p>
            </div>

            <div v-if="sample.length > 0" class="grid min-w-0 gap-3">
                <h2 class="font-medium">Contoh isi file ({{ sample.length }} baris pertama)</h2>
                <div class="grid gap-3 md:grid-cols-2">
                    <div v-for="(row, i) in sample" :key="i" class="grid min-w-0 gap-1.5 rounded-lg border p-3 text-sm">
                        <div v-for="(value, label) in row" :key="label" class="grid grid-cols-[7rem_1fr] gap-2">
                            <span class="break-words text-xs text-muted-foreground">{{ label }}</span>
                            <span class="min-w-0 break-words">{{ value || '-' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-col gap-2 sm:flex-row">
                <Button v-if="can_commit" type="button" class="w-full sm:w-auto" :disabled="form.processing" @click="commit">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Simpan import
                </Button>
                <Button type="button" variant="outline" class="w-full sm:w-auto" :disabled="form.processing" @click="cancel">
                    {{ can_commit ? 'Batal' : 'Buang dan unggah ulang' }}
                </Button>
            </div>
        </div>
    </AppLayout>
</template>
