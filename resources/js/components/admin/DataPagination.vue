<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button, buttonVariants } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Paginated } from '@/types';

const props = withDefaults(
    defineProps<{
        paginator: Paginated<unknown>;
        perPage: number;
        perPageOptions?: number[];
    }>(),
    {
        perPageOptions: () => [10, 25, 50],
    },
);

const emit = defineEmits<{
    'update:perPage': [value: number];
}>();

const previousUrl = computed(() => props.paginator.links[0]?.url ?? null);
const nextUrl = computed(
    () => props.paginator.links[props.paginator.links.length - 1]?.url ?? null,
);
const pageLinks = computed(() => props.paginator.links.slice(1, -1));

function changePerPage(value: unknown): void {
    emit('update:perPage', Number(value));
}
</script>

<template>
    <div
        class="flex flex-col gap-4 border-t pt-4 sm:flex-row sm:items-center sm:justify-between"
    >
        <div
            class="flex flex-wrap items-center gap-3 text-sm text-muted-foreground"
        >
            <span>
                Menampilkan {{ paginator.from ?? 0 }}–{{
                    paginator.to ?? 0
                }}
                dari {{ paginator.total }} data
            </span>
            <div class="flex items-center gap-2">
                <span id="per-page-label">Per halaman</span>
                <Select
                    :model-value="String(perPage)"
                    @update:model-value="changePerPage"
                >
                    <SelectTrigger
                        id="per-page"
                        aria-labelledby="per-page-label"
                        class="h-9 w-20"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="option in perPageOptions"
                            :key="option"
                            :value="String(option)"
                        >
                            {{ option }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </div>

        <nav
            v-if="paginator.last_page > 1"
            class="flex flex-wrap items-center gap-2"
            aria-label="Navigasi halaman"
        >
            <Link
                v-if="previousUrl"
                :href="previousUrl"
                :class="buttonVariants({ variant: 'outline', size: 'sm' })"
                preserve-scroll
            >
                Sebelumnya
            </Link>
            <Button v-else variant="outline" size="sm" disabled>
                Sebelumnya
            </Button>

            <template v-for="link in pageLinks" :key="link.label">
                <span
                    v-if="!link.url"
                    class="px-2 text-sm text-muted-foreground"
                    aria-hidden="true"
                >
                    …
                </span>
                <Link
                    v-else
                    :href="link.url"
                    :class="
                        buttonVariants({
                            variant: link.active ? 'default' : 'outline',
                            size: 'sm',
                        })
                    "
                    :aria-current="link.active ? 'page' : undefined"
                    preserve-scroll
                >
                    {{ link.label }}
                </Link>
            </template>

            <Link
                v-if="nextUrl"
                :href="nextUrl"
                :class="buttonVariants({ variant: 'outline', size: 'sm' })"
                preserve-scroll
            >
                Berikutnya
            </Link>
            <Button v-else variant="outline" size="sm" disabled>
                Berikutnya
            </Button>
        </nav>
    </div>
</template>
