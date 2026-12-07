<script setup lang="ts">
import { Inbox } from '@lucide/vue';

defineProps<{
    title: string;
    description: string;
}>();
</script>

<template>
    <div
        class="flex flex-col items-center justify-center gap-3 px-4 py-12 text-center"
    >
        <div
            class="flex size-12 items-center justify-center rounded-full bg-accent text-accent-foreground"
        >
            <Inbox class="size-6" aria-hidden="true" />
        </div>
        <div class="space-y-1">
            <p class="font-medium text-foreground">{{ title }}</p>
            <p class="text-sm text-muted-foreground">{{ description }}</p>
        </div>
        <slot />
    </div>
</template>
