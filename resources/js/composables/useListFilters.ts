import { router } from '@inertiajs/vue3';
import { reactive, ref, type Ref } from 'vue';

type FilterValue = string | number | null;

/**
 * Keep list filters in the URL and let the server do the searching and paging.
 * Typing is debounced; selects apply immediately.
 */
export function useListFilters<T extends object>(
    url: string,
    initial: T,
): {
    filters: T;
    processing: Ref<boolean>;
    search: (value: string) => void;
    applyFilters: () => void;
} {
    const filters = reactive({ ...initial }) as T;
    const processing = ref(false);
    const values = filters as Record<string, FilterValue>;
    let debounceTimer: ReturnType<typeof setTimeout> | undefined;

    const apply = (): void => {
        router.get(
            url,
            { ...values },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => {
                    processing.value = true;
                },
                onFinish: () => {
                    processing.value = false;
                },
            },
        );
    };

    const search = (value: string): void => {
        values.search = value;

        if (debounceTimer !== undefined) {
            clearTimeout(debounceTimer);
        }

        debounceTimer = setTimeout(apply, 300);
    };

    const applyFilters = (): void => {
        if (debounceTimer !== undefined) {
            clearTimeout(debounceTimer);
        }

        apply();
    };

    return { filters, processing, search, applyFilters };
}
