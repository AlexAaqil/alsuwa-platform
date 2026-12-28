<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import quotationRoutes from '@/routes/sales/quotations';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Pencil, Trash2, Eye } from '@lucide/vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import type {
    CompanyOption,
    Quotation,
    QuotationStatus,
    SalesOptions,
} from '@/types/sales';
import {
    quotationStatusBadge,
    formatMoney,
    formatDate,
} from './components/helpers';
import SalesBreadcrumbs from '../components/SalesBreadcrumbs.vue';

interface Props {
    quotations: {
        data: Quotation[];
        links: any[];
        meta: {
            current_page: number;
            last_page: number;
            per_page: number;
            total: number;
            links: any[];
        };
    };
    filters: {
        search?: string;
        status?: string;
        company?: number | string;
    };
    options: SalesOptions;
    companies: CompanyOption[];
}

const props = defineProps<Props>();

const search = ref(props.filters?.search ?? '');
const status = ref<QuotationStatus | ''>((props.filters?.status as QuotationStatus) ?? '');
const company = ref<number | ''>(props.filters?.company ? Number(props.filters.company) : '');

function reload() {
    router.get(
        quotationRoutes.index().url,
        {
            search: search.value || undefined,
            status: status.value || undefined,
            company: company.value || undefined,
        },
        { preserveState: true, replace: true, preserveScroll: true },
    );
}

function handleSearch(value: string) {
    search.value = value;
    reload();
}

watch([status, company], reload);

function clearFilters() {
    search.value = '';
    status.value = '';
    company.value = '';
    reload();
}

const hasActiveFilters = computed(
    () => !!search.value || !!status.value || !!company.value,
);

const getDisplayRange = computed(() => {
    const { current_page, per_page, total } = props.quotations.meta;
    const start = total === 0 ? 0 : (current_page - 1) * per_page + 1;
    const end = Math.min(current_page * per_page, total);
    return { start, end, total };
});
</script>

<template>
    <Head title="Quotations" />

    <SalesBreadcrumbs current-page="quotations" />

    <AppPageHeader
        resourceName="Quotations"
        subheading="Quotes sent to prospects and clients"
        v-model="search"
        search-placeholder="Search reference, title or description..."
        :create-url="quotationRoutes.create().url"
        create-label="Quotation"
        @search="handleSearch"
    />

    <div class="filters mb-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        <select v-model="status" class="px-3 py-2 border rounded text-sm">
            <option value="">All statuses</option>
            <option v-for="s in options.statuses" :key="s.value" :value="s.value">
                {{ s.label }}
            </option>
        </select>

        <select v-model="company" class="px-3 py-2 border rounded text-sm">
            <option value="">All clients</option>
            <option v-for="c in companies" :key="c.id" :value="c.id">
                {{ c.name }}
            </option>
        </select>

        <button
            v-if="hasActiveFilters"
            type="button"
            class="text-sm text-indigo-600 dark:text-indigo-200 hover:underline justify-self-end"
            @click="clearFilters"
        >
            Clear filters
        </button>
    </div>

    <!-- Mobile cards -->
    <div class="md:hidden space-y-3">
        <div
            v-for="q in quotations.data"
            :key="q.id"
            class="border border-border rounded-lg p-4 bg-card shadow-sm"
        >
            <div class="flex items-start justify-between mb-2">
                <div>
                    <Link
                        :href="quotationRoutes.show(q.uuid).url"
                        class="font-medium text-indigo-600 dark:text-indigo-200 hover:underline"
                    >
                        {{ q.reference }}
                    </Link>
                    <p class="text-sm">{{ q.title }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ q.company?.name ?? q.lead?.full_name ?? 'No client' }}
                    </p>
                </div>
                <span
                    class="text-xs px-2 py-0.5 rounded shrink-0"
                    :class="quotationStatusBadge(q.status)"
                >
                    {{ q.status_label }}
                </span>
            </div>

            <dl class="space-y-1 text-sm mb-3">
                <div class="flex gap-2">
                    <dt class="text-muted-foreground w-20">Total</dt>
                    <dd class="font-medium">{{ formatMoney(q.total, q.currency) }}</dd>
                </div>
                <div class="flex gap-2">
                    <dt class="text-muted-foreground w-20">Issued</dt>
                    <dd>{{ formatDate(q.issue_date) }}</dd>
                </div>
                <div v-if="q.valid_until" class="flex gap-2">
                    <dt class="text-muted-foreground w-20">Valid until</dt>
                    <dd :class="q.is_expired ? 'text-red-600 font-medium' : ''">
                        {{ formatDate(q.valid_until) }}
                    </dd>
                </div>
            </dl>

            <div class="flex items-center gap-3 pt-3 border-t border-border">
                <Link
                    :href="quotationRoutes.show(q.uuid).url"
                    class="text-xs text-indigo-600 dark:text-indigo-200 hover:underline flex items-center gap-1"
                >
                    <Eye class="w-3 h-3" /> View
                </Link>
                <Link
                    v-if="q.is_editable"
                    :href="quotationRoutes.edit(q.uuid).url"
                    class="text-xs text-indigo-600 dark:text-indigo-200 hover:underline flex items-center gap-1"
                >
                    <Pencil class="w-3 h-3" /> Edit
                </Link>
                <DeleteConfirmationDialog
                    :url="quotationRoutes.destroy(q.uuid).url"
                    title="Delete Quotation?"
                    description="This quotation and its line items will be deleted permanently."
                    confirm-text="Delete Quotation"
                >
                    <template #trigger>
                        <button class="text-xs text-red-600 hover:underline flex items-center gap-1">
                            <Trash2 class="w-3 h-3" /> Delete
                        </button>
                    </template>
                </DeleteConfirmationDialog>
            </div>
        </div>

        <div
            v-if="quotations.data.length === 0"
            class="border border-border rounded-lg p-8 text-center text-muted-foreground"
        >
            No quotations found.
        </div>
    </div>

    <!-- Desktop table -->
    <div class="hidden md:block table__wrapper">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Reference</TableHead>
                    <TableHead>Title</TableHead>
                    <TableHead>Client</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead>Issued</TableHead>
                    <TableHead>Valid until</TableHead>
                    <TableHead class="text-right">Total</TableHead>
                    <TableHead class="actions">Actions</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="q in quotations.data" :key="q.id">
                    <TableCell>
                        <Link
                            :href="quotationRoutes.show(q.uuid).url"
                            class="font-medium text-indigo-600 dark:text-indigo-200 hover:underline"
                        >
                            {{ q.reference }}
                        </Link>
                    </TableCell>
                    <TableCell>{{ q.title }}</TableCell>
                    <TableCell>
                        <span v-if="q.company">{{ q.company.name }}</span>
                        <span v-else-if="q.lead">{{ q.lead.full_name }}</span>
                        <span v-else class="text-muted-foreground">—</span>
                    </TableCell>
                    <TableCell>
                        <span
                            class="text-xs px-2 py-0.5 rounded"
                            :class="quotationStatusBadge(q.status)"
                        >
                            {{ q.status_label }}
                        </span>
                    </TableCell>
                    <TableCell>{{ formatDate(q.issue_date) }}</TableCell>
                    <TableCell :class="q.is_expired ? 'text-red-600 font-medium' : ''">
                        {{ formatDate(q.valid_until) }}
                    </TableCell>
                    <TableCell class="text-right font-medium whitespace-nowrap">
                        {{ formatMoney(q.total, q.currency) }}
                    </TableCell>
                    <TableCell class="actions">
                        <div class="actions-buttons">
                            <Link
                                :href="quotationRoutes.show(q.uuid).url"
                                class="action edit"
                                title="View"
                            >
                                <Eye />
                            </Link>
                            <Link
                                v-if="q.is_editable"
                                :href="quotationRoutes.edit(q.uuid).url"
                                class="action edit"
                                title="Edit"
                            >
                                <Pencil />
                            </Link>
                            <DeleteConfirmationDialog
                                :url="quotationRoutes.destroy(q.uuid).url"
                                title="Delete Quotation?"
                                description="This quotation and its line items will be deleted permanently."
                                confirm-text="Delete Quotation"
                            >
                                <template #trigger>
                                    <button class="action delete">
                                        <Trash2 />
                                    </button>
                                </template>
                            </DeleteConfirmationDialog>
                        </div>
                    </TableCell>
                </TableRow>

                <TableRow v-if="quotations.data.length === 0">
                    <TableCell colspan="8" class="blank-table-row">
                        No quotations found.
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </div>

    <div class="table__summary">
        <div class="results-summary">
            <p class="range">
                Showing {{ getDisplayRange.start }} to {{ getDisplayRange.end }}
                of {{ getDisplayRange.total }} quotations
            </p>
            <p v-if="hasActiveFilters" class="filtered-results">Filtered results</p>
        </div>
        <Pagination :meta="quotations.meta" />
    </div>
</template>