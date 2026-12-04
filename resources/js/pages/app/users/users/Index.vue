<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Pencil, Trash } from '@lucide/vue';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import userRoutes from '@/routes/users';
import type { User } from '@/types/auth';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import UsersBreadcrumbs from '../components/UsersBreadcrumbs.vue';
import { useCan } from '@/composables/useCan';

const { can } = useCan();

interface Props {
    users: {
        data: User[];
        meta: {
            current_page: number;
            from: number;
            last_page: number;
            links: { url: string | null; label: string; active: boolean }[];
            path: string;
            per_page: number;
            to: number;
            total: number;
        };
        links: {
            first: string | null;
            last: string | null;
            prev: string | null;
            next: string | null;
        };
    };
    filters: { search?: string };
}

const props = defineProps<Props>();

const search = ref(props.filters.search || '');
const handleSearch = (value: string) => {
    router.get(userRoutes.index().url, { search: value }, { preserveState: true, replace: true });
};

const getRowNumber = (index: number) =>
    (props.users.meta.current_page - 1) * props.users.meta.per_page + index + 1;

const getDisplayRange = computed(() => {
    const { current_page, per_page, total } = props.users.meta;
    const start = total === 0 ? 0 : (current_page - 1) * per_page + 1;
    const end = Math.min(current_page * per_page, total);
    return { start, end, total };
});

// Badge styling per status — add a case when you add a new status enum value
const statusBadgeClass: Record<string, string> = {
    inactive:  'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
    suspended: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300',
    // active users show no badge
};
</script>

<template>
    <Head title="Users" />

    <UsersBreadcrumbs current-page="users" />

    <AppPageHeader
        resourceName="Users"
        subheading="List of all users"
        v-model="search"
        search-placeholder="Search by name or email..."
        :create-url="can('users.create') ? userRoutes.create().url : undefined"
        create-label="User"
        @search="handleSearch"
    />

    <section class="table__wrapper">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead class="id">#</TableHead>
                    <TableHead>Name</TableHead>
                    <TableHead>Contact</TableHead>
                    <TableHead>Roles</TableHead>
                    <TableHead v-if="can('users.update') || can('users.delete')" class="actions">Actions</TableHead>
                </TableRow>
            </TableHeader>

            <TableBody>
                <TableRow v-for="(user, index) in props.users.data" :key="user.uuid">
                    <TableCell class="id">{{ getRowNumber(index) }}</TableCell>

                    <!-- Name + optional status badge -->
                    <TableCell>
                        <div class="flex items-center gap-2">
                            <span>{{ user.name }}</span>
                            <span
                                v-if="user.status !== 'active'"
                                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                                :class="statusBadgeClass[user.status]"
                            >
                                {{ user.status_label }}
                            </span>
                        </div>
                    </TableCell>

                    <TableCell class="contact grid gap-1">
                        <span
                            :class="{ 'text-red-600': !user.email_verified }"
                            :title="!user.email_verified ? 'Unverified email' : undefined"
                        >
                            {{ user.email }}
                        </span>
                        <span>{{ user.phone || '-' }}</span>
                    </TableCell>

                    <TableCell>
                        <div class="flex flex-wrap gap-1">
                            <span
                                v-for="role in user.roles"
                                :key="role.uuid"
                                class="inline-flex items-center rounded-full bg-muted px-2 py-0.5 text-xs"
                            >
                                {{ role.name }}
                            </span>
                            <span v-if="!user.roles?.length" class="text-xs text-muted-foreground">No roles</span>
                        </div>
                    </TableCell>

                    <TableCell v-if="can('users.update') || can('users.delete')" class="actions">
                        <div class="actions-wrapper">
                            <Link v-if="can('users.update')" :href="userRoutes.edit(user.uuid).url" class="action edit">
                                <Pencil class="w-5 h-5" />
                            </Link>
                            <span v-if="can('users.update') && can('users.delete')" class="divider">|</span>
                            <DeleteConfirmationDialog
                                v-if="can('users.delete')"
                                :url="userRoutes.destroy(user.uuid).url"
                                title="Delete User?"
                                description="This user will be deleted permanently!"
                                confirm-text="Delete User"
                            >
                                <template #trigger>
                                    <button class="action delete">
                                        <Trash class="w-5 h-5" />
                                    </button>
                                </template>
                            </DeleteConfirmationDialog>
                        </div>
                    </TableCell>
                </TableRow>

                <TableRow v-if="props.users.data.length === 0">
                    <TableCell colspan="5" class="blank-table-row">
                        No users found.
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </section>

    <Pagination :meta="users.meta" />

    <div class="table-results-summary mt-4 py-4 flex flex-col items-center justify-center gap-2 text-sm text-gray-600 dark:text-gray-400 sm:flex-row sm:gap-4">
        <p>
            Showing {{ getDisplayRange.start }} to {{ getDisplayRange.end }}
            of {{ getDisplayRange.total }} users
        </p>
    </div>
</template>