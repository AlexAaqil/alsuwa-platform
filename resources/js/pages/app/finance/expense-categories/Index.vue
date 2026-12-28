<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import expenseCategoryRoutes from '@/routes/finance/expense-categories';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Pencil, Trash2 } from '@lucide/vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import type { ExpenseCategory } from '@/types/finance';
import FinanceBreadcrumbs from '../components/FinanceBreadcrumbs.vue'

interface Props {
    categories: { data: ExpenseCategory[]; links: any[]; meta: any };
    filters: { search?: string };
}

const props = defineProps<Props>();

const search = ref(props.filters?.search ?? '');

function handleSearch(v: string) {
    search.value = v;
    router.get(
        expenseCategoryRoutes.index().url,
        { search: v || undefined },
        { preserveState: true, replace: true, preserveScroll: true },
    );
}

const getDisplayRange = computed(() => {
    const { current_page, per_page, total } = props.categories.meta;
    return { start: total === 0 ? 0 : (current_page - 1) * per_page + 1, end: Math.min(current_page * per_page, total), total };
});
</script>

<template>
    <Head title="Expense Categories" />

    <FinanceBreadcrumbs current-page="expense-categories" />

    <AppPageHeader
        resourceName="Expense Categories"
        subheading="Group expenses for reporting"
        v-model="search"
        search-placeholder="Search..."
        :create-url="expenseCategoryRoutes.create().url"
        create-label="Category"
        @search="handleSearch"
    />

    <div class="hidden md:block table-wrapper">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Name</TableHead>
                    <TableHead>Slug</TableHead>
                    <TableHead>Expenses</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead class="actions">Actions</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="c in categories.data" :key="c.id">
                    <TableCell>
                        <div class="font-medium">{{ c.name }}</div>
                        <div v-if="c.description" class="text-xs text-muted-foreground">{{ c.description }}</div>
                    </TableCell>
                    <TableCell>{{ c.slug }}</TableCell>
                    <TableCell>
                        <span class="text-xs px-2 py-0.5 rounded" :class="c.expenses_count && c.expenses_count > 0 ? 'bg-indigo-100 dark:bg-indigo-800 text-indigo-800 dark:text-indigo-100' : 'bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-100'">
                            {{ c.expenses_count ?? 0 }}
                        </span>
                    </TableCell>
                    <TableCell>
                        <span class="text-xs px-2 py-1 rounded" :class="c.is_active ? 'bg-green-100 dark:bg-green-800 text-green-800 dark:text-green-100' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-100'">
                            {{ c.is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </TableCell>
                    <TableCell class="actions">
                        <div class="actions-wrapper">
                            <Link :href="expenseCategoryRoutes.edit(c.uuid).url" class="action edit"><Pencil /></Link>
                            <span class="divider">|</span>
                            <DeleteConfirmationDialog
                                :url="expenseCategoryRoutes.destroy(c.uuid).url"
                                title="Delete Category?"
                                :description="c.expenses_count && c.expenses_count > 0 ? `This category is used by ${c.expenses_count} expense(s). Deleting it will unlink them.` : 'This category will be deleted.'"
                                confirm-text="Delete Category"
                            >
                                <template #trigger>
                                    <button class="action delete"><Trash2 /></button>
                                </template>
                            </DeleteConfirmationDialog>
                        </div>
                    </TableCell>
                </TableRow>
                <TableRow v-if="categories.data.length === 0">
                    <TableCell colspan="5" class="blank-table-row">No categories yet.</TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </div>

    <div class="table__summary">
        <div class="results-summary">
            <p class="range">Showing {{ getDisplayRange.start }} to {{ getDisplayRange.end }} of {{ getDisplayRange.total }} categories</p>
        </div>
        <Pagination :meta="categories.meta" />
    </div>
</template>