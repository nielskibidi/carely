<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { FileQuestionMark } from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';

defineProps<{
    status: number;
    appName: string;
    title: string;
    description: string;
    homeLabel: string;
    homeUrl: string;
}>();
</script>

<template>
    <Head :title="title" />

    <div
        class="flex min-h-svh flex-col items-center justify-center bg-background px-4 py-10 text-foreground sm:px-6"
    >
        <div class="w-full max-w-md">
            <Link
                :href="homeUrl"
                class="mb-8 flex items-center justify-center gap-2 text-lg font-semibold"
            >
                <span
                    class="flex size-10 items-center justify-center rounded-lg bg-primary text-primary-foreground"
                >
                    <AppLogoIcon class="size-6 fill-current" />
                </span>
                <span>{{ appName }}</span>
            </Link>

            <div
                class="rounded-xl border border-border bg-card p-6 text-center text-card-foreground sm:p-8"
            >
                <span
                    class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-accent text-accent-foreground"
                >
                    <FileQuestionMark class="size-7" aria-hidden="true" />
                </span>

                <p class="text-sm font-semibold tracking-[0.2em] text-primary">
                    {{ status }}
                </p>

                <h1
                    class="mt-2 text-2xl leading-snug font-semibold sm:text-[28px]"
                >
                    {{ title }}
                </h1>

                <p class="mt-3 text-base leading-relaxed text-muted-foreground">
                    {{ description }}
                </p>

                <Button
                    size="lg"
                    class="mt-6 min-h-11 w-full sm:w-auto"
                    as-child
                >
                    <Link :href="homeUrl">{{ homeLabel }}</Link>
                </Button>
            </div>
        </div>
    </div>
</template>
