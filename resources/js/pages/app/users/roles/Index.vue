<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Pencil, Trash } from '@lucide/vue';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import roleRoutes from '@/routes/roles';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import UsersBreadcrumbs from '../components/UsersBreadcrumbs.vue';

interface Role {
    uuid: string;
    name: string;
}

interface Props {
    roles: {
        data: Role[];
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
    router.get(roleRoutes.index().url, {
        search: value,
    }, {
        preserveState: true,
        replace: true,
    });
};

const getRowNumber = (index: number) => (props.roles.meta.current_page - 1) * props.roles.meta.per_page + index + 1;
</script>

<template>
    <Head title="Roles" />

    <UsersBreadcrumbs current-page="roles" />

    <AppPageHeader
        resourceName="Roles"
        subheading="List of all roles"
        v-model="search"
        search-placeholder="Search by roles name..."
        :create-url="roleRoutes.create().url"
        create-label="Role"
        @search="handleSearch"
    />

    <section class="table__wrapper">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead class="id">#</TableHead>
                    <TableHead>Role</TableHead>
                    <TableHead class="actions">Actions</TableHead>
                </TableRow>
            </TableHeader>

            <TableBody>
                <TableRow v-for="(role, index) in props.roles.data" :key="role.uuid">
                    <TableCell class="id">{{ getRowNumber(index) }}</TableCell>
                    <TableCell>{{ role.name }}</TableCell>
                    <TableCell class="actions">
                        <div class="actions-wrapper">
                            <Link :href="roleRoutes.edit(role.uuid).url" class="action edit">
                                <Pencil class="w-5 h-5" />
                            </Link>
                            <span class="divider">|</span>
                            <DeleteConfirmationDialog :url="roleRoutes.destroy(role.uuid).url" title="Delete Role?" description="This role will be deleted permanently!" confirm-text="Delete Role">
                                <template #trigger>
                                    <button class="action delete">
                                        <Trash class="w-5 h-5" />
                                    </button>
                                </template>
                            </DeleteConfirmationDialog>
                        </div>
                    </TableCell>
                </TableRow>

                <TableRow v-if="props.roles.data.length === 0">
                    <TableCell colspan="3" class="text-center blank-table-row">
                        No roles found.
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </section>
</template>