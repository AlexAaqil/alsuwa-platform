<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { Pencil, Trash } from '@lucide/vue';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import permissionRoutes from '@/routes/permissions';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import UsersBreadcrumbs from '../components/UsersBreadcrumbs.vue'

interface Permission {
    uuid: string;
    name: string;
    guard_name: string;
    roles_count: number;
}

interface Props {
    permissions: {
        data: Permission[];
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
    }
    filters: {
        search?: string;
    }
}

const props = defineProps<Props>();

const search = ref(props.filters.search || '');
const handleSearch = (value: string) => {
    router.get(permissionRoutes.index().url, {
        search: value,
    }, {
        preserveState: true,
        replace: true,
    });
};

const getRowNumber = (index: number) => (props.permissions.meta.current_page - 1) * props.permissions.meta.per_page + index + 1;

const getDisplayRange = computed(() => {
    const { current_page, per_page, total } = props.permissions.meta;
    const start = (current_page - 1) * per_page + 1;
    const end = Math.min(current_page * per_page, total);

    return { start, end, total };
});
</script>

<template>
    <Head title="Permissions" />

    <UsersBreadcrumbs current-page="permissions" />

    <AppPageHeader
        resourceName="Permissions"
        subheading="List of all permissions"
        v-model="search"
        search-placeholder="Search by name..."
        :create-url="permissionRoutes.create().url"
        create-label="Permission"
        @search="handleSearch"
    />

    <section class="table__wrapper">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead class="id">#</TableHead>
                    <TableHead>Permission</TableHead>
                    <TableHead>Assigned To</TableHead>
                    <TableHead class="actions">Actions</TableHead>
                </TableRow>
            </TableHeader>

            <TableBody>
                <TableRow v-for="(permission, index) in props.permissions.data" :key="permission.uuid">
                    <TableCell class="id">{{ getRowNumber(index) }}</TableCell>
                    <TableCell>{{ permission.name }}</TableCell>
                    <TableCell>
                        <span
                            :class="
                                permission.roles_count > 0
                                    ? 'text-sm font-medium'
                                    : 'text-sm text-muted-foreground'
                            "
                        >
                            {{ permission.roles_count }} role{{ permission.roles_count === 1 ? '' : 's' }}
                        </span>
                    </TableCell>
                    <TableCell class="actions">
                        <div class="actions-wrapper">
                            <Link :href="permissionRoutes.edit(permission.uuid).url" class="action edit">
                                <Pencil class="w-5 h-5" />
                            </Link>

                            <span class="divider">|</span>

                            <DeleteConfirmationDialog 
                                :url="permissionRoutes.destroy(permission.uuid).url" 
                                title="Delete Permission?" description="This permission will be deleted permanently!" confirm-text="Delete Permission"
                                v-if="permission.roles_count === 0"
                            >
                                <template #trigger>
                                    <button class="action delete">
                                        <Trash class="w-5 h-5" />
                                    </button>
                                </template>
                            </DeleteConfirmationDialog>
                            <span v-else class="text-xs text-muted-foreground">In use</span>
                        </div>
                    </TableCell>
                </TableRow>

                <TableRow v-if="props.permissions.data.length === 0">
                    <TableCell colspan="3" class="blank-table-row text-center">
                        No permissions found.
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </section>

    <Pagination :meta="permissions.meta" />

    <div class="table-results-summary mt-4 py-4 flex flex-col items-center justify-center gap-2 text-sm text-gray-600 dark:text-gray-400 sm:flex-row sm:gap-4">
        <p>
            Showing {{ getDisplayRange.start }} to {{ getDisplayRange.end }}
            of {{ getDisplayRange.total }} permissions
        </p>
    </div>
</template>