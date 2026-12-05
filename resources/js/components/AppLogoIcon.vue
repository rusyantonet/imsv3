
<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

interface Props {
    className?: HTMLAttributes['class'];
}

defineProps<Props>();
</script>

<template>
    <img
        src="/logo.png"
        alt="IMS"
        :class="['block h-auto w-auto max-w-full object-contain', className]"
        v-bind="$attrs"
    />
</template>