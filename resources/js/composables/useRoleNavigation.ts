import { usePage } from '@inertiajs/vue3';
import { House, LayoutGrid, User, type LucideIcon } from '@lucide/vue';
import { computed, type ComputedRef } from 'vue';
import type { NavItem } from '@/types';

const navigationIcons: Record<string, LucideIcon> = {
    dashboard: LayoutGrid,
    home: House,
    account: User,
};

/**
 * Turn the role-aware menu shared by the server into sidebar items.
 * The server decides which items exist; this only attaches icons.
 */
export function useRoleNavigation(): {
    mainNavItems: ComputedRef<NavItem[]>;
} {
    const page = usePage();

    const mainNavItems = computed<NavItem[]>(() =>
        page.props.navigation.map((item) => ({
            title: item.title,
            href: item.href,
            icon: navigationIcons[item.key] ?? LayoutGrid,
        })),
    );

    return { mainNavItems };
}
