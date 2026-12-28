<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import ExpenseForm from './components/ExpenseForm.vue';
import expenseRoutes from '@/routes/finance/expenses';
import type { Expense } from '@/types/finance';

const props = defineProps<{
    expense: Expense;
    categories: { id: number; uuid: string; name: string }[];
    projects: { id: number; uuid: string; name: string }[];
}>();

const form = useForm({
    description: props.expense.description,
    expense_date: props.expense.expense_date,
    expense_category_id: props.expense.expense_category_id,
    vendor: props.expense.vendor ?? '',
    project_id: props.expense.project?.id ?? null,
    amount: Number(props.expense.amount),
    currency: props.expense.currency,
    payment_method: props.expense.payment_method ?? '',
    reference_number: props.expense.reference_number ?? '',
    notes: props.expense.notes ?? '',
});

function submit() {
    form.put(expenseRoutes.update(props.expense.uuid).url);
}
</script>

<template>
    <Head :title="`Edit ${expense.reference}`" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="expenseRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to expenses
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Edit {{ expense.reference }}</h1>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <ExpenseForm
                :form="form"
                :categories="categories"
                :projects="projects"
                submit-label="Save changes"
                @submit="submit"
            >
                <template #cancel>
                    <Link :href="expenseRoutes.index().url" class="px-4 py-2 border rounded">Cancel</Link>
                </template>
            </ExpenseForm>
        </div>
    </div>
</template>