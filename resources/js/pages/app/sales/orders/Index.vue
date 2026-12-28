<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import orderRoutes from '@/routes/sales/orders';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Pencil, Trash2, Eye } from '@lucide/vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import type {
    CompanyOption,
    Order,
    OrderOptions,
    OrderStatus,
} from '@/types/sales';
import {
    orderStatusBadge,
    formatMoney,
    formatDate,
} from './components/helpers';
import SalesBreadcrumbs from '../components/SalesBreadcrumbs.vue';

interface Props {
    orders: {
        data: Order[];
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
    options: OrderOptions;
    companies: CompanyOption[];
}

const props = defineProps<Props>();

const search = ref(props.filters?.search ?? '');
const status = ref<OrderStatus | ''>((props.filters?.status as OrderStatus) ?? '');
const company = ref<number | ''>(props.filters?.company ? Number(props.filters.company) : '');

function reload() {
    router.get(
        orderRoutes.index().url,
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
    const { current_page, per_page, total } = props.orders.meta;
    const start = total === 0 ? 0 : (current_page - 1) * per_page + 1;
    const end = Math.min(current_page * per_page, total);
    return { start, end, total };
});
</script>

<template>
    <Head title="Orders" />

    <SalesBreadcrumbs current-page="orders" />

    <AppPageHeader
        resourceName="Orders"
        subheading="Confirmed commitments — from accepted quotations or directly"
        v-model="search"
        search-placeholder="Search reference, title or description..."
        :create-url="orderRoutes.create().url"
        create-label="Order"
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
            class="text-sm text-indigo-600 hover:underline justify-self-end"
            @click="clearFilters"
        >
            Clear filters
        </button>
    </div>

    <!-- Mobile cards -->
    <div class="md:hidden space-y-3">
        <div
            v-for="o in orders.data"
            :key="o.id"
            class="border border-border rounded-lg p-4 bg-card shadow-sm"
        >
            <div class="flex items-start justify-between mb-2">
                <div>
                    <Link
                        :href="orderRoutes.show(o.uuid).url"
                        class="font-medium text-indigo-600 hover:underline"
                    >
                        {{ o.reference }}
                    </Link>
                    <p class="text-sm">{{ o.title }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ o.company?.name ?? o.lead?.full_name ?? 'No client' }}
                    </p>
                </div>
                <span
                    class="text-xs px-2 py-0.5 rounded shrink-0"
                    :class="orderStatusBadge(o.status)"
                >
                    {{ o.status_label }}
                </span>
            </div>

            <dl class="space-y-1 text-sm mb-3">
                <div class="flex gap-2">
                    <dt class="text-muted-foreground w-24">Total</dt>
                    <dd class="font-medium">{{ formatMoney(o.total, o.currency) }}</dd>
                </div>
                <div class="flex gap-2">
                    <dt class="text-muted-foreground w-24">Order date</dt>
                    <dd>{{ formatDate(o.order_date) }}</dd>
                </div>
                <div v-if="o.expected_delivery" class="flex gap-2">
                    <dt class="text-muted-foreground w-24">Delivery</dt>
                    <dd :class="o.is_overdue ? 'text-red-600 font-medium' : ''">
                        {{ formatDate(o.expected_delivery) }}
                    </dd>
                </div>
                <div v-if="o.quotation" class="flex gap-2">
                    <dt class="text-muted-foreground w-24">From</dt>
                    <dd class="text-xs">{{ o.quotation.reference }}</dd>
                </div>
            </dl>

            <div class="flex items-center gap-3 pt-3 border-t border-border">
                <Link
                    :href="orderRoutes.show(o.uuid).url"
                    class="text-xs text-indigo-600 hover:underline flex items-center gap-1"
                >
                    <Eye class="w-3 h-3" /> View
                </Link>
                <Link
                    v-if="o.is_editable"
                    :href="orderRoutes.edit(o.uuid).url"
                    class="text-xs text-indigo-600 hover:underline flex items-center gap-1"
                >
                    <Pencil class="w-3 h-3" /> Edit
                </Link>
                <DeleteConfirmationDialog
                    :url="orderRoutes.destroy(o.uuid).url"
                    title="Delete Order?"
                    description="This order and its line items will be deleted permanently."
                    confirm-text="Delete Order"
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
            v-if="orders.data.length === 0"
            class="border border-border rounded-lg p-8 text-center text-muted-foreground"
        >
            No orders found.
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
                    <TableHead>Source</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead>Order date</TableHead>
                    <TableHead>Delivery</TableHead>
                    <TableHead class="text-right">Total</TableHead>
                    <TableHead class="actions">Actions</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="o in orders.data" :key="o.id">
                    <TableCell>
                        <Link
                            :href="orderRoutes.show(o.uuid).url"
                            class="font-medium text-indigo-600 hover:underline"
                        >
                            {{ o.reference }}
                        </Link>
                    </TableCell>
                    <TableCell>{{ o.title }}</TableCell>
                    <TableCell>
                        <span v-if="o.company">{{ o.company.name }}</span>
                        <span v-else-if="o.lead">{{ o.lead.full_name }}</span>
                        <span v-else class="text-muted-foreground">—</span>
                    </TableCell>
                    <TableCell>
                        <Link
                            v-if="o.quotation"
                            :href="`/sales/quotations/${o.quotation.uuid}`"
                            class="text-xs text-indigo-600 hover:underline"
                        >
                            {{ o.quotation.reference }}
                        </Link>
                        <span v-else class="text-xs text-muted-foreground">Direct</span>
                    </TableCell>
                    <TableCell>
                        <span
                            class="text-xs px-2 py-0.5 rounded"
                            :class="orderStatusBadge(o.status)"
                        >
                            {{ o.status_label }}
                        </span>
                    </TableCell>
                    <TableCell>{{ formatDate(o.order_date) }}</TableCell>
                    <TableCell :class="o.is_overdue ? 'text-red-600 font-medium' : ''">
                        {{ formatDate(o.expected_delivery) }}
                    </TableCell>
                    <TableCell class="text-right font-medium whitespace-nowrap">
                        {{ formatMoney(o.total, o.currency) }}
                    </TableCell>
                    <TableCell class="actions">
                        <div class="actions-wrapper">
                            <Link
                                :href="orderRoutes.show(o.uuid).url"
                                class="action edit"
                                title="View"
                            >
                                <Eye />
                            </Link>
                            <Link
                                v-if="o.is_editable"
                                :href="orderRoutes.edit(o.uuid).url"
                                class="action edit"
                                title="Edit"
                            >
                                <Pencil />
                            </Link>
                            <span class="divider">|</span>
                            <DeleteConfirmationDialog
                                :url="orderRoutes.destroy(o.uuid).url"
                                title="Delete Order?"
                                description="This order and its line items will be deleted permanently."
                                confirm-text="Delete Order"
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

                <TableRow v-if="orders.data.length === 0">
                    <TableCell colspan="9" class="blank-table-row">
                        No orders found.
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </div>

    <div class="table__summary">
        <div class="results-summary">
            <p class="range">
                Showing {{ getDisplayRange.start }} to {{ getDisplayRange.end }}
                of {{ getDisplayRange.total }} orders
            </p>
            <p v-if="hasActiveFilters" class="filtered-results">Filtered results</p>
        </div>
        <Pagination :meta="orders.meta" />
    </div>
</template>