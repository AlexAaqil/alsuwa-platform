<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import companyRoutes from '@/routes/crm/companies';
import contactRoutes from '@/routes/crm/contacts';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Pencil, Trash2, Eye } from '@lucide/vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import CrmBreadcrumbs from '../components/CrmBreadcrumbs.vue';

interface Company {
    id: number;
    uuid: string;
    name: string;
    industry: string | null;
    email: string | null;
    phone: string | null;
    city: string | null;
    is_active: boolean;
    contacts_count: number;
}

interface Props {
    companies: {
        data: Company[];
        links: any[];
        meta: {
            current_page: number;
            last_page: number;
            per_page: number;
            total: number;
            links: any[];
        };
    };
    filters: { search?: string };
}

const props = defineProps<Props>();

const search = ref(props.filters?.search ?? '');

function reload() {
    router.get(
        companyRoutes.index().url,
        { search: search.value || undefined },
        { preserveState: true, replace: true, preserveScroll: true },
    );
}

function handleSearch(value: string) {
    search.value = value;
    reload();
}

function toggleActive(company: Company) {
    router.patch(companyRoutes.toggleActive(company.uuid).url, {}, { preserveScroll: true });
}

const getDisplayRange = computed(() => {
    const { current_page, per_page, total } = props.companies.meta;
    const start = total === 0 ? 0 : (current_page - 1) * per_page + 1;
    const end = Math.min(current_page * per_page, total);
    return { start, end, total };
});
</script>

<template>
    <Head title="Companies" />

    <CrmBreadcrumbs current-page="companies" />

    <AppPageHeader
        resourceName="Companies"
        subheading="Clients and prospects we work with"
        v-model="search"
        search-placeholder="Search by name, industry, email..."
        :create-url="companyRoutes.create().url"
        create-label="Company"
        @search="handleSearch"
    />

    <section class="table__wrapper">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Name</TableHead>
                    <TableHead>Industry</TableHead>
                    <TableHead>Primary contact</TableHead>
                    <TableHead>Location</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead class="actions">Actions</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="company in companies.data" :key="company.id">
                    <TableCell>
                        <Link
                            :href="companyRoutes.show(company.uuid).url"
                            class="font-medium text-indigo-600 hover:underline"
                        >
                            {{ company.name }}
                        </Link>
                        <div v-if="company.email" class="text-xs text-gray-500">
                            {{ company.email }}
                        </div>
                    </TableCell>
                    <TableCell>{{ company.industry || '—' }}</TableCell>
                    <TableCell>
                        <span
                            class="text-xs px-2 py-0.5 rounded"
                            :class="company.contacts_count > 0
                                ? 'bg-indigo-100 text-indigo-800'
                                : 'bg-gray-100 text-gray-500'"
                        >
                            {{ company.contacts_count }} contact(s)
                        </span>
                    </TableCell>
                    <TableCell>{{ company.city || '—' }}</TableCell>
                    <TableCell>
                        <button
                            @click="toggleActive(company)"
                            class="text-xs px-2 py-1 rounded"
                            :class="company.is_active
                                ? 'bg-green-100 text-green-800'
                                : 'bg-gray-100 text-gray-600'"
                        >
                            {{ company.is_active ? 'Active' : 'Inactive' }}
                        </button>
                    </TableCell>
                    <TableCell class="actions">
                        <div class="actions-wrapper">
                            <Link
                                :href="companyRoutes.show(company.uuid).url"
                                class="text-indigo-600 hover:underline mr-3"
                                title="View"
                            >
                                <Eye />
                            </Link>

                            <Link
                                :href="companyRoutes.edit(company.uuid).url"
                                class="text-indigo-600 hover:underline mr-3"
                                title="Edit"
                            >
                                <Pencil />
                            </Link>

                            <span class="divider">|</span>

                            <DeleteConfirmationDialog
                                :url="companyRoutes.destroy(company.uuid).url"
                                title="Delete Company?"
                                :description="company.contacts_count > 0
                                    ? `This company has ${company.contacts_count} contact(s). Deleting the company will unlink them.`
                                    : 'This company will be deleted permanently!'"
                                confirm-text="Delete Company"
                            >
                                <template #trigger>
                                    <button class="action delete p-2">
                                        <Trash2 />
                                    </button>
                                </template>
                            </DeleteConfirmationDialog>
                        </div>
                    </TableCell>
                </TableRow>

                <TableRow v-if="companies.data.length === 0">
                    <TableCell colspan="6" class="px-4 py-8 text-center text-gray-500">
                        No companies yet.
                        <Link :href="companyRoutes.create().url" class="text-indigo-600 hover:underline ml-1">
                            Add the first one.
                        </Link>
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </section>

    <div class="table__summary">
        <div class="results-summary">
            <p class="range">
                Showing {{ getDisplayRange.start }} to {{ getDisplayRange.end }}
                of {{ getDisplayRange.total }} companies
            </p>
            <p v-if="search" class="filtered-results">Filtered results</p>
        </div>
        <Pagination :meta="companies.meta" />
    </div>
</template>