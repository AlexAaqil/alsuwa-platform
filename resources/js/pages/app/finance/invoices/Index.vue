<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import invoiceRoutes from '@/routes/finance/invoices';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Pencil, Trash2, Eye, Download } from '@lucide/vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import type { FinanceOptions, Invoice, InvoiceStatus } from '@/types/finance';
import { invoiceStatusBadge, formatMoney, formatDate } from './components/helpers';
import FinanceBreadcrumbs from '../components/FinanceBreadcrumbs.vue';

interface Props {
    invoices: {
        data: Invoice[];
        links: any[];
        meta: any;
    };
    filters: {
        search?: string;
        status?: string;
        company?: number | string;
        overdue?: boolean;
    };
    options: FinanceOptions;
    companies: { id: number; uuid: string; name: string }[];
}

const props = defineProps<Props>();

const search = ref(props.filters?.search ?? '');
const status = ref<InvoiceStatus | ''>((props.filters?.status as InvoiceStatus) ?? '');
const company = ref<number | ''>(props.filters?.company ? Number(props.filters.company) : '');
const onlyOverdue = ref<boolean>(!!props.filters?.overdue);

function reload() {
    router.get(
        invoiceRoutes.index().url,
        {
            search: search.value || undefined,
            status: status.value || undefined,
            company: company.value || undefined,
            overdue: onlyOverdue.value || undefined,
        },
        { preserveState: true, replace: true, preserveScroll: true },
    );
}

function handleSearch(value: string) {
    search.value = value;
    reload();
}

watch([status, company, onlyOverdue], reload);

function clearFilters() {
    search.value = '';
    status.value = '';
    company.value = '';
    onlyOverdue.value = false;
    reload();
}

const hasActiveFilters = computed(
    () => !!search.value || !!status.value || !!company.value || onlyOverdue.value,
);

const getDisplayRange = computed(() => {
    const { current_page, per_page, total } = props.invoices.meta;
    const start = total === 0 ? 0 : (current_page - 1) * per_page + 1;
    const end = Math.min(current_page * per_page, total);
    return { start, end, total };
});
</script>

<template>
    <Head title="Invoices" />

    <FinanceBreadcrumbs current-page="invoices" />

    <AppPageHeader
        resourceName="Invoices"
        subheading="Money owed to us"
        v-model="search"
        search-placeholder="Search reference, title..."
        :create-url="invoiceRoutes.create().url"
        create-label="Invoice"
        @search="handleSearch"
    />

    <div class="filters mb-4 grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-5">
        <select v-model="status" class="px-3 py-2 border rounded text-sm">
            <option value="">All statuses</option>
            <option v-for="s in options.statuses" :key="s.value" :value="s.value">
                {{ s.label }}
            </option>
        </select>

        <select v-model="company" class="px-3 py-2 border rounded text-sm">
            <option value="">All clients</option>
            <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>

        <label class="flex items-center gap-2 text-sm px-2">
            <input type="checkbox" v-model="onlyOverdue" />
            Only overdue
        </label>

        <button
            v-if="hasActiveFilters"
            type="button"
            class="text-sm text-indigo-600 hover:underline justify-self-end"
            @click="clearFilters"
        >
            Clear filters
        </button>
    </div>

    <!-- Mobile cards -->
    <div class="md:hidden space-y-3">
        <div
            v-for="inv in invoices.data"
            :key="inv.id"
            class="border border-border rounded-lg p-4 bg-card shadow-sm"
            :class="inv.is_overdue ? 'border-red-400' : ''"
        >
            <div class="flex items-start justify-between mb-2">
                <div>
                    <Link
                        :href="invoiceRoutes.show(inv.uuid).url"
                        class="font-medium text-indigo-600 hover:underline"
                    >
                        {{ inv.reference }}
                    </Link>
                    <p class="text-sm">{{ inv.title }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ inv.company?.name ?? inv.lead?.full_name ?? 'No client' }}
                    </p>
                </div>
                <span
                    class="text-xs px-2 py-0.5 rounded shrink-0"
                    :class="invoiceStatusBadge(inv.status)"
                >
                    {{ inv.status_label }}
                </span>
            </div>

            <dl class="space-y-1 text-sm mb-3">
                <div class="flex gap-2">
                    <dt class="text-muted-foreground w-24">Total</dt>
                    <dd class="font-medium">{{ formatMoney(inv.total, inv.currency) }}</dd>
                </div>
                <div class="flex gap-2">
                    <dt class="text-muted-foreground w-24">Paid</dt>
                    <dd class="text-green-600">{{ formatMoney(inv.amount_paid, inv.currency) }}</dd>
                </div>
                <div class="flex gap-2">
                    <dt class="text-muted-foreground w-24">Balance</dt>
                    <dd :class="Number(inv.balance_due) > 0 ? 'font-semibold text-amber-700' : 'text-green-600'">
                        {{ formatMoney(inv.balance_due, inv.currency) }}
                    </dd>
                </div>
                <div class="flex gap-2">
                    <dt class="text-muted-foreground w-24">Due</dt>
                    <dd :class="inv.is_overdue ? 'text-red-600 font-medium' : ''">
                        {{ formatDate(inv.due_date) }}
                    </dd>
                </div>
            </dl>

            <div class="flex items-center gap-3 pt-3 border-t border-border">
                <Link
                    :href="invoiceRoutes.show(inv.uuid).url"
                    class="text-xs text-indigo-600 hover:underline flex items-center gap-1"
                >
                    <Eye class="w-3 h-3" /> View
                </Link>
                <a
                    :href="invoiceRoutes.downloadPdf(inv.uuid).url"
                    target="_blank"
                    class="text-xs text-indigo-600 hover:underline flex items-center gap-1"
                >
                    <Download class="w-3 h-3" /> PDF
                </a>
                <Link
                    v-if="inv.is_editable"
                    :href="invoiceRoutes.edit(inv.uuid).url"
                    class="text-xs text-indigo-600 hover:underline flex items-center gap-1"
                >
                    <Pencil class="w-3 h-3" /> Edit
                </Link>
                <DeleteConfirmationDialog
                    :url="invoiceRoutes.destroy(inv.uuid).url"
                    title="Delete Invoice?"
                    description="This invoice and its items will be deleted permanently."
                    confirm-text="Delete Invoice"
                >
                    <template #trigger>
                        <button class="text-xs text-red-600 hover:underline flex items-center gap-1">
                            <Trash2 class="w-3 h-3" /> Delete
                        </button>
                    </template>
                </DeleteConfirmationDialog>
            </div>
        </div>

        <div v-if="invoices.data.length === 0" class="border border-border rounded-lg p-8 text-center text-muted-foreground">
            No invoices found.
        </div>
    </div>

    <!-- Desktop table -->
    <div class="hidden md:block table-wrapper">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Reference</TableHead>
                    <TableHead>Title</TableHead>
                    <TableHead>Client</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead>Issued</TableHead>
                    <TableHead>Due</TableHead>
                    <TableHead class="text-right">Total</TableHead>
                    <TableHead class="text-right">Paid</TableHead>
                    <TableHead class="text-right">Balance</TableHead>
                    <TableHead class="actions">Actions</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow
                    v-for="inv in invoices.data"
                    :key="inv.id"
                    :class="inv.is_overdue ? 'bg-red-50' : ''"
                >
                    <TableCell>
                        <Link
                            :href="invoiceRoutes.show(inv.uuid).url"
                            class="font-medium text-indigo-600 hover:underline"
                        >
                            {{ inv.reference }}
                        </Link>
                    </TableCell>
                    <TableCell>{{ inv.title }}</TableCell>
                    <TableCell>
                        <span v-if="inv.company">{{ inv.company.name }}</span>
                        <span v-else-if="inv.lead">{{ inv.lead.full_name }}</span>
                        <span v-else class="text-muted-foreground">—</span>
                    </TableCell>
                    <TableCell>
                        <span class="text-xs px-2 py-0.5 rounded" :class="invoiceStatusBadge(inv.status)">
                            {{ inv.status_label }}
                        </span>
                        <span
                            v-if="inv.is_overdue"
                            class="ml-1 text-xs px-2 py-0.5 rounded bg-red-100 text-red-800"
                        >
                            Overdue
                        </span>
                    </TableCell>
                    <TableCell>{{ formatDate(inv.issue_date) }}</TableCell>
                    <TableCell :class="inv.is_overdue ? 'text-red-600 font-medium' : ''">
                        {{ formatDate(inv.due_date) }}
                    </TableCell>
                    <TableCell class="text-right font-medium whitespace-nowrap">
                        {{ formatMoney(inv.total, inv.currency) }}
                    </TableCell>
                    <TableCell class="text-right whitespace-nowrap text-green-600">
                        {{ formatMoney(inv.amount_paid, inv.currency) }}
                    </TableCell>
                    <TableCell class="text-right whitespace-nowrap font-medium"
                        :class="Number(inv.balance_due) > 0 ? 'text-amber-700' : 'text-green-600'">
                        {{ formatMoney(inv.balance_due, inv.currency) }}
                    </TableCell>
                    <TableCell class="actions">
                        <div class="actions-wrapper">
                            <Link :href="invoiceRoutes.show(inv.uuid).url" class="action edit" title="View">
                                <Eye />
                            </Link>
                            <a
                                :href="invoiceRoutes.downloadPdf(inv.uuid).url"
                                target="_blank"
                                class="action edit"
                                title="Download PDF"
                            >
                                <Download />
                            </a>
                            <Link v-if="inv.is_editable" :href="invoiceRoutes.edit(inv.uuid).url" class="action edit" title="Edit">
                                <Pencil />
                            </Link>
                            <span class="divider">|</span>
                            <DeleteConfirmationDialog
                                :url="invoiceRoutes.destroy(inv.uuid).url"
                                title="Delete Invoice?"
                                description="This invoice and its items will be deleted permanently."
                                confirm-text="Delete Invoice"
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

                <TableRow v-if="invoices.data.length === 0">
                    <TableCell colspan="10" class="blank-table-row">
                        No invoices found.
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </div>

    <div class="table__summary">
        <div class="results-summary">
            <p class="range">
                Showing {{ getDisplayRange.start }} to {{ getDisplayRange.end }}
                of {{ getDisplayRange.total }} invoices
            </p>
            <p v-if="hasActiveFilters" class="filtered-results">Filtered results</p>
        </div>
        <Pagination :meta="invoices.meta" />
    </div>
</template>