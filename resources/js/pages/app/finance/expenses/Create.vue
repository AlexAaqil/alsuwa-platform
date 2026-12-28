<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import ExpenseForm from './components/ExpenseForm.vue';
import expenseRoutes from '@/routes/finance/expenses';
import type { ExpenseDefaults } from '@/types/finance';

const props = defineProps<{
    categories: { id: number; uuid: string; name: string }[];
    projects: { id: number; uuid: string; name: string }[];
    defaults: ExpenseDefaults;
}>();

const form = useForm({
    description: '',
    expense_date: props.defaults.expense_date,
    expense_category_id: null as number | null,
    vendor: '',
    project_id: null as number | null,
    amount: 0,
    currency: props.defaults.currency,
    payment_method: '',
    reference_number: '',
    notes: '',
});

function submit() {
    form.post(expenseRoutes.store().url);
}
</script>

<template>
    <Head title="Add expense" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="expenseRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to expenses
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Add expense</h1>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <ExpenseForm
                :form="form"
                :categories="categories"
                :projects="projects"
                submit-label="Record expense"
                @submit="submit"
            >
                <template #cancel>
                    <Link :href="expenseRoutes.index().url" class="px-4 py-2 border rounded">Cancel</Link>
                </template>
            </ExpenseForm>
        </div>
    </div>
</template>