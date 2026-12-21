<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useRole } from '@/composables/useRole';
import { useCan } from '@/composables/useCan';
import userRoutes from '@/routes/users';
import roleRoutes from '@/routes/roles';
import permissionRoutes from '@/routes/permissions';

interface Props {
    currentPage: 'users' | 'roles' | 'permissions';
}
const props = defineProps<Props>();

const { can } = useCan();
const { isSuperAdmin } = useRole();

const allLinks = [
    {
        name: 'Users',
        href: userRoutes.index().url,
        key: 'users',
        permission: 'users.view' 
    },
    {
        name: 'Roles',
        href: roleRoutes.index().url,
        key: 'roles',
        permission: 'roles.view'
    },
    {
        name: 'Permissions',
        href: permissionRoutes.index().url,
        key: 'permissions',
        permission: null,
    },
] as const;

const visibleLinks = computed(() =>
    allLinks.filter((link) =>
        link.permission === null ? isSuperAdmin() : can(link.permission),
    ),
);
</script>

<template>
    <div class="users__breadcrumbs pb-4 w-full border-b border-sidebar-border/80" aria-label="Breadcrumb">
        <ol class="flex items-center gap-2 text-sm">
            <li
                v-for="(item, idx) in visibleLinks"
                :key="item.key"
                class="flex items-center gap-2"
            >
                <Link
                    :href="item.href"
                    class="transition-colors"
                    :class="{
                        'text-foreground font-semibold pointer-events-none': currentPage === item.key,
                        'text-muted-foreground hover:text-foreground': currentPage !== item.key,
                    }"
                >
                    {{ item.name }}
                </Link>

                <span
                    v-if="idx < visibleLinks.length - 1"
                    class="text-muted-foreground"
                >
                    /
                </span>
            </li>
        </ol>
    </div>
</template>