<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import expenseRoutes from '@/routes/finance/expenses';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Pencil, Trash2 } from '@lucide/vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import type { Expense } from '@/types/finance';
import { formatMoney, formatDate } from '@/pages/app/finance/invoices/components/helpers';
import FinanceBreadcrumbs from '../components/FinanceBreadcrumbs.vue'

interface Props {
    expenses: { data: Expense[]; links: any[]; meta: any };
    filters: { search?: string; category?: number | string; project?: number | string };
    categories: { id: number; uuid: string; name: string }[];
    projects: { id: number; uuid: string; name: string }[];
}

const props = defineProps<Props>();

const search = ref(props.filters?.search ?? '');
const category = ref<number | ''>(props.filters?.category ? Number(props.filters.category) : '');
const project = ref<number | ''>(props.filters?.project ? Number(props.filters.project) : '');

function reload() {
    router.get(
        expenseRoutes.index().url,
        {
            search: search.value || undefined,
            category: category.value || undefined,
            project: project.value || undefined,
        },
        { preserveState: true, replace: true, preserveScroll: true },
    );
}

function handleSearch(v: string) { search.value = v; reload(); }

watch([category, project], reload);

function clearFilters() {
    search.value = ''; category.value = ''; project.value = '';
    reload();
}

const hasActiveFilters = computed(() => !!search.value || !!category.value || !!project.value);

const getDisplayRange = computed(() => {
    const { current_page, per_page, total } = props.expenses.meta;
    return {
        start: total === 0 ? 0 : (current_page - 1) * per_page + 1,
        end: Math.min(current_page * per_page, total),
        total,
    };
});
</script>

<template>
    <Head title="Expenses" />

    <FinanceBreadcrumbs current-page="expenses" />

    <AppPageHeader
        resourceName="Expenses"
        subheading="Money spent — hosting, marketing, office, and more"
        v-model="search"
        search-placeholder="Search description, vendor..."
        :create-url="expenseRoutes.create().url"
        create-label="Expense"
        @search="handleSearch"
    />

    <div class="filters mb-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        <select v-model="category" class="px-3 py-2 border rounded text-sm">
            <option value="">All categories</option>
            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
        <select v-model="project" class="px-3 py-2 border rounded text-sm">
            <option value="">All projects</option>
            <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option>
        </select>
        <button v-if="hasActiveFilters" @click="clearFilters" class="text-sm text-indigo-600 hover:underline justify-self-end">
            Clear filters
        </button>
    </div>

    <div class="hidden md:block table-wrapper">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Reference</TableHead>
                    <TableHead>Date</TableHead>
                    <TableHead>Description</TableHead>
                    <TableHead>Category</TableHead>
                    <TableHead>Vendor</TableHead>
                    <TableHead>Project</TableHead>
                    <TableHead class="text-right">Amount</TableHead>
                    <TableHead class="actions">Actions</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="e in expenses.data" :key="e.id">
                    <TableCell class="font-medium">{{ e.reference }}</TableCell>
                    <TableCell>{{ formatDate(e.expense_date) }}</TableCell>
                    <TableCell>{{ e.description }}</TableCell>
                    <TableCell>
                        <span class="text-xs px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-700">
                            {{ e.category?.name ?? 'Uncategorized' }}
                        </span>
                    </TableCell>
                    <TableCell>{{ e.vendor ?? '—' }}</TableCell>
                    <TableCell>
                        <span v-if="e.project" class="text-sm">{{ e.project.name }}</span>
                        <span v-else class="text-muted-foreground">—</span>
                    </TableCell>
                    <TableCell class="text-right font-medium whitespace-nowrap text-red-700">
                        {{ formatMoney(e.amount, e.currency) }}
                    </TableCell>
                    <TableCell class="actions">
                        <div class="actions-wrapper">
                            <Link :href="expenseRoutes.edit(e.uuid).url" class="action edit" title="Edit">
                                <Pencil />
                            </Link>
                            <span class="divider">|</span>
                            <DeleteConfirmationDialog
                                :url="expenseRoutes.destroy(e.uuid).url"
                                title="Delete Expense?"
                                description="This expense will be deleted permanently."
                                confirm-text="Delete Expense"
                            >
                                <template #trigger>
                                    <button class="action delete"><Trash2 /></button>
                                </template>
                            </DeleteConfirmationDialog>
                        </div>
                    </TableCell>
                </TableRow>
                <TableRow v-if="expenses.data.length === 0">
                    <TableCell colspan="8" class="blank-table-row">No expenses found.</TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </div>

    <!-- Mobile -->
    <div class="md:hidden space-y-3">
        <div v-for="e in expenses.data" :key="e.id" class="border border-border rounded-lg p-4 bg-card shadow-sm">
            <div class="flex justify-between mb-2">
                <div>
                    <p class="font-medium">{{ e.description }}</p>
                    <p class="text-xs text-muted-foreground">{{ e.reference }} · {{ formatDate(e.expense_date) }}</p>
                </div>
                <p class="font-semibold text-red-700">{{ formatMoney(e.amount, e.currency) }}</p>
            </div>
            <p class="text-xs text-muted-foreground mb-3">
                {{ e.category?.name ?? 'Uncategorized' }} · {{ e.vendor ?? '—' }}
            </p>
            <div class="flex gap-3 pt-3 border-t">
                <Link :href="expenseRoutes.edit(e.uuid).url" class="text-xs text-indigo-600 hover:underline">Edit</Link>
                <DeleteConfirmationDialog
                    :url="expenseRoutes.destroy(e.uuid).url"
                    title="Delete Expense?"
                    description="This expense will be deleted permanently."
                    confirm-text="Delete Expense"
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
                of {{ getDisplayRange.total }} expenses
            </p>
            <p v-if="hasActiveFilters" class="filtered-results">Filtered results</p>
        </div>
        <Pagination :meta="expenses.meta" />
    </div>
</template>