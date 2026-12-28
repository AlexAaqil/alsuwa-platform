<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import contactRoutes from '@/routes/crm/contacts';
import companyRoutes from '@/routes/crm/companies';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Pencil, Trash2, Star } from '@lucide/vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import CrmBreadcrumbs from '../components/CrmBreadcrumbs.vue';

interface Props {
    contacts: {
        data: any[];
        links: any[];
        meta: any;
    };
    filters: { search?: string; company?: number | string };
    companies: { id: number; uuid: string; name: string }[];
}

const props = defineProps<Props>();

const search = ref(props.filters?.search ?? '');
const companyFilter = ref<number | string>(props.filters?.company ?? '');

function reload() {
    router.get(
        contactRoutes.index().url,
        {
            search: search.value || undefined,
            company: companyFilter.value || undefined,
        },
        { preserveState: true, replace: true, preserveScroll: true },
    );
}

function handleSearch(value: string) {
    search.value = value;
    reload();
}

watch(companyFilter, reload);

function clearFilters() {
    search.value = '';
    companyFilter.value = '';
    reload();
}

const getDisplayRange = computed(() => {
    const { current_page, per_page, total } = props.contacts.meta;
    const start = total === 0 ? 0 : (current_page - 1) * per_page + 1;
    const end = Math.min(current_page * per_page, total);
    return { start, end, total };
});

const hasActiveFilters = computed(() => !!search.value || !!companyFilter.value);
</script>

<template>
    <Head title="Contacts" />

    <CrmBreadcrumbs current-page="contacts" />

    <AppPageHeader
        resourceName="Contacts"
        subheading="People we work with at each company"
        v-model="search"
        search-placeholder="Search by name, email, phone, position..."
        :create-url="contactRoutes.create().url"
        create-label="Contact"
        @search="handleSearch"
    />

    <div class="filters mb-4 flex flex-wrap items-center gap-3">
        <select v-model="companyFilter" class="px-3 py-2 border rounded text-sm">
            <option value="">All companies</option>
            <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
        <button
            v-if="hasActiveFilters"
            type="button"
            class="text-sm text-indigo-600 hover:underline"
            @click="clearFilters"
        >
            Clear filters
        </button>
    </div>

    <section class="table__wrapper">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Name</TableHead>
                    <TableHead>Company</TableHead>
                    <TableHead>Position</TableHead>
                    <TableHead>Email</TableHead>
                    <TableHead>Phone</TableHead>
                    <TableHead>Mobile</TableHead>
                    <TableHead class="actions">Actions</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="contact in contacts.data" :key="contact.id">
                    <TableCell>
                        <span class="font-medium">{{ contact.full_name }}</span>
                        <Star v-if="contact.is_primary" class="inline w-3 h-3 text-yellow-500 ml-1" />
                    </TableCell>
                    <TableCell>
                        <Link
                            v-if="contact.company"
                            :href="companyRoutes.show(contact.company.uuid).url"
                            class="text-indigo-600 hover:underline"
                        >
                            {{ contact.company.name }}
                        </Link>
                        <span v-else class="text-gray-400">—</span>
                    </TableCell>
                    <TableCell>{{ contact.position || '—' }}</TableCell>
                    <TableCell>{{ contact.email || '—' }}</TableCell>
                    <TableCell>{{ contact.phone || '—' }}</TableCell>
                    <TableCell>{{ contact.mobile || '—' }}</TableCell>
                    <TableCell class="actions">
                        <div class="actions-wrapper">
                            <Link
                                :href="contactRoutes.edit(contact.uuid).url"
                                class="text-indigo-600 hover:underline mr-3"
                            >
                                <Pencil />
                            </Link>
                            <span class="divider">|</span>
                            <DeleteConfirmationDialog
                                :url="contactRoutes.destroy(contact.uuid).url"
                                title="Delete Contact?"
                                description="This contact will be removed permanently."
                                confirm-text="Delete Contact"
                            >
                                <template #trigger>
                                    <button class="action delete p-2"><Trash2 /></button>
                                </template>
                            </DeleteConfirmationDialog>
                        </div>
                    </TableCell>
                </TableRow>

                <TableRow v-if="contacts.data.length === 0">
                    <TableCell colspan="6" class="px-4 py-8 text-center text-gray-500">
                        No contacts yet.
                        <Link :href="contactRoutes.create().url" class="text-indigo-600 hover:underline ml-1">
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
                of {{ getDisplayRange.total }} contacts
            </p>
            <p v-if="hasActiveFilters" class="filtered-results">Filtered results</p>
        </div>
        <Pagination :meta="contacts.meta" />
    </div>
</template>