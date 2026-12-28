<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import paymentRoutes from '@/routes/finance/payments';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Pencil, Trash2 } from '@lucide/vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import type { Payment } from '@/types/finance';
import { formatMoney, formatDate } from '@/pages/app/finance/invoices/components/helpers';
import FinanceBreadcrumbs from '../components/FinanceBreadcrumbs.vue';

interface Props {
    payments: { data: Payment[]; links: any[]; meta: any };
    filters: { search?: string; company?: number | string; standalone?: string };
    methods: { value: string; label: string }[];
    companies: { id: number; uuid: string; name: string }[];
}

const props = defineProps<Props>();

const search = ref(props.filters?.search ?? '');
const company = ref<number | ''>(props.filters?.company ? Number(props.filters.company) : '');
const standalone = ref(props.filters?.standalone ?? '');

function reload() {
    router.get(
        paymentRoutes.index().url,
        {
            search: search.value || undefined,
            company: company.value || undefined,
            standalone: standalone.value || undefined,
        },
        { preserveState: true, replace: true, preserveScroll: true },
    );
}

function handleSearch(value: string) {
    search.value = value;
    reload();
}

watch([company, standalone], reload);

function clearFilters() {
    search.value = '';
    company.value = '';
    standalone.value = '';
    reload();
}

const hasActiveFilters = computed(() => !!search.value || !!company.value || !!standalone.value);

const getDisplayRange = computed(() => {
    const { current_page, per_page, total } = props.payments.meta;
    const start = total === 0 ? 0 : (current_page - 1) * per_page + 1;
    const end = Math.min(current_page * per_page, total);
    return { start, end, total };
});
</script>

<template>
    <Head title="Payments" />

    <FinanceBreadcrumbs current-page="payments" />

    <AppPageHeader
        resourceName="Payments"
        subheading="Money received — against invoices or standalone"
        v-model="search"
        search-placeholder="Search reference, notes..."
        :create-url="paymentRoutes.create().url"
        create-label="Payment"
        @search="handleSearch"
    />

    <div class="filters mb-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        <select v-model="company" class="px-3 py-2 border rounded text-sm">
            <option value="">All companies</option>
            <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
        <select v-model="standalone" class="px-3 py-2 border rounded text-sm">
            <option value="">All payments</option>
            <option value="no">Attached to invoices</option>
            <option value="yes">Standalone only</option>
        </select>
        <button v-if="hasActiveFilters" @click="clearFilters" class="text-sm text-indigo-600 dark:text-indigo-200 hover:underline justify-self-end">
            Clear filters
        </button>
    </div>

    <div class="hidden md:block table__wrapper">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Reference</TableHead>
                    <TableHead>Date</TableHead>
                    <TableHead>Company</TableHead>
                    <TableHead>Invoice</TableHead>
                    <TableHead>Method</TableHead>
                    <TableHead>Ref #</TableHead>
                    <TableHead class="text-right">Amount</TableHead>
                    <TableHead class="actions">Actions</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="p in payments.data" :key="p.id">
                    <TableCell class="font-medium">{{ p.reference }}</TableCell>
                    <TableCell>{{ formatDate(p.payment_date) }}</TableCell>
                    <TableCell>
                        <span v-if="p.company">{{ p.company.name }}</span>
                        <span v-else class="text-muted-foreground">—</span>
                    </TableCell>
                    <TableCell>
                        <Link
                            v-if="p.invoice"
                            :href="`/finance/invoices/${p.invoice.uuid}`"
                            class="text-indigo-600 dark:text-indigo-200 hover:underline text-sm"
                        >
                            {{ p.invoice.reference }}
                        </Link>
                        <span v-else class="text-xs text-muted-foreground italic">Standalone</span>
                    </TableCell>
                    <TableCell>{{ p.method_label }}</TableCell>
                    <TableCell>{{ p.reference_number ?? '—' }}</TableCell>
                    <TableCell class="text-right font-medium whitespace-nowrap text-green-700 dark:text-green-600">
                        {{ formatMoney(p.amount, p.currency) }}
                    </TableCell>
                    <TableCell class="actions">
                        <div class="actions-buttons">
                            <Link :href="paymentRoutes.edit(p.uuid).url" class="action edit" title="Edit">
                                <Pencil />
                            </Link>
                            <DeleteConfirmationDialog
                                :url="paymentRoutes.destroy(p.uuid).url"
                                title="Delete Payment?"
                                :description="p.invoice ? 'Deleting this payment will update the invoice balance.' : 'This standalone payment will be removed.'"
                                confirm-text="Delete Payment"
                            >
                                <template #trigger>
                                    <button class="action delete"><Trash2 /></button>
                                </template>
                            </DeleteConfirmationDialog>
                        </div>
                    </TableCell>
                </TableRow>
                <TableRow v-if="payments.data.length === 0">
                    <TableCell colspan="8" class="blank-table-row">No payments found.</TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </div>

    <!-- Mobile — simplified -->
    <div class="md:hidden space-y-3">
        <div v-for="p in payments.data" :key="p.id" class="border border-border rounded-lg p-4 bg-card shadow-sm">
            <div class="flex justify-between mb-2">
                <div>
                    <p class="font-medium">{{ p.reference }}</p>
                    <p class="text-xs text-muted-foreground">{{ formatDate(p.payment_date) }}</p>
                </div>
                <p class="font-semibold text-green-700">{{ formatMoney(p.amount, p.currency) }}</p>
            </div>
            <p class="text-sm">{{ p.company?.name ?? '—' }}</p>
            <p class="text-xs text-muted-foreground mb-3">
                {{ p.invoice ? p.invoice.reference : 'Standalone' }} · {{ p.method_label }}
            </p>
            <div class="flex gap-3 pt-3 border-t">
                <Link :href="paymentRoutes.edit(p.uuid).url" class="text-xs text-indigo-600 dark:text-indigo-200 hover:underline">Edit</Link>
                <DeleteConfirmationDialog
                    :url="paymentRoutes.destroy(p.uuid).url"
                    title="Delete Payment?"
                    description="Deleting this payment will update the invoice balance."
                    confirm-text="Delete Payment"
                >
                    <template #trigger>
                        <button class="text-xs text-red-600 hover:underline">Delete</button>
                    </template>
                </DeleteConfirmationDialog>
            </div>
        </div>
    </div>

    <div class="table__summary">
        <div class="results-summary">
            <p class="range">
                Showing {{ getDisplayRange.start }} to {{ getDisplayRange.end }}
                of {{ getDisplayRange.total }} payments
            </p>
            <p v-if="hasActiveFilters" class="filtered-results">Filtered results</p>
        </div>
        <Pagination :meta="payments.meta" />
    </div>
</template>