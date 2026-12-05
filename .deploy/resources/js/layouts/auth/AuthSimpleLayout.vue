<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="relative flex min-h-svh flex-col items-center justify-center gap-6 overflow-hidden bg-cover bg-center bg-no-repeat p-6 md:p-10"
        style="background-image: url('/login-bg.jpg')"
    >
        <div class="absolute inset-0 bg-black/50" />

        <div class="relative z-10 w-full max-w-sm rounded-xl border border-white/20 bg-black/40 p-6 shadow-2xl backdrop-blur-md md:p-8">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4">
                    <Link
                        :href="route('home')"
                        class="flex flex-col items-center gap-2 font-medium"
                    >
                        <AppLogoIcon class="h-auto w-auto max-h-20 max-w-[220px] object-contain" />
                        <span class="sr-only">{{ title }}</span>
                    </Link>

                    <div class="space-y-2 text-center">
                        <h1 class="text-xl font-medium text-white">{{ title }}</h1>
                        <p class="text-center text-sm text-white/80">{{ description }}</p>
                    </div>
                </div>

                <slot />
            </div>
        </div>
    </div>
</template>