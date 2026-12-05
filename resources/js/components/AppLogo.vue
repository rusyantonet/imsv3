
<script setup lang="ts">
interface Props {
    class?: string;
}

defineProps<Props>();
</script>

<template>
    <div class="flex min-w-0 items-center">
        <img
            src="/logo.png"
            alt="IMS"
            class="h-8 w-auto max-w-[140px] object-contain"
        />
    </div>
</template>