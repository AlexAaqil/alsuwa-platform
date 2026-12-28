<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import invoiceRoutes from '@/routes/finance/invoices';
import paymentRoutes from '@/routes/finance/payments';
import expenseRoutes from '@/routes/finance/expenses';
import expenseCategoryRoutes from '@/routes/finance/expense-categories';

interface Props {
    currentPage: 'invoices' | 'payments' | 'expenses' | 'expense-categories';
}
const props = defineProps<Props>();

const allLinks = [
    {
        name: 'Invoices',
        href: invoiceRoutes.index().url,
        key: 'invoices',
    },
    {
        name: 'Payments',
        href: paymentRoutes.index().url,
        key: 'payments',
    },
    {
        name: 'Expenses',
        href: expenseRoutes.index().url,
        key: 'expenses',
    },
    {
        name: 'Expense Categories',
        href: expenseCategoryRoutes.index().url,
        key: 'expense-categories',
    },
] as const;
</script>

<template>
    <div class="users__breadcrumbs pb-4 w-full border-b border-sidebar-border/80" aria-label="Breadcrumb">
        <ol class="flex items-center gap-2 text-sm">
            <li
                v-for="(item, idx) in allLinks"
                :key="item.key"
                class="flex items-center gap-2"
            >
                <Link
                    :href="item.href"
                    class="transition-colors"
                    :class="{
                        'text-foreground font-semibold pointer-events-none': currentPage === item.key,
                        'text-muted-foreground hover:text-foreground': currentPage !== item.key,
                    }"
                >
                    {{ item.name }}
                </Link>

                <span
                    v-if="idx < allLinks.length - 1"
                    class="text-muted-foreground"
                >
                    /
                </span>
            </li>
        </ol>
    </div>
</template>