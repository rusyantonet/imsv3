<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Shared {
    flash?: { success?: string | null; error?: string | null };
    [key: string]: unknown;
}

const page = usePage<Shared>();
const flash = computed(() => page.props.flash ?? {});
</script>

<template>
    <div v-if="flash.success" class="rounded-md border border-green-600/30 bg-green-600/10 px-4 py-2 text-sm text-green-700 dark:text-green-400">
        {{ flash.success }}
    </div>
    <div v-if="flash.error" class="rounded-md border border-red-600/30 bg-red-600/10 px-4 py-2 text-sm text-red-700 dark:text-red-400">
        {{ flash.error }}
    </div>
</template>
