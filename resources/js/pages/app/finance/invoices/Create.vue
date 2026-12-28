<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import InvoiceForm from './components/InvoiceForm.vue';
import invoiceRoutes from '@/routes/finance/invoices';
import type { FinanceOptions, InvoiceDefaults } from '@/types/finance';

const props = defineProps<{
    options: FinanceOptions;
    companies: { id: number; uuid: string; name: string }[];
    defaults: InvoiceDefaults;
}>();

const form = useForm({
    title: '',
    description: '',
    company_id: props.defaults.company_id,
    issue_date: props.defaults.issue_date,
    due_date: props.defaults.due_date,
    tax_rate: props.defaults.tax_rate,
    currency: props.defaults.currency,
    notes: '',
    terms: '',
    payment_instructions: '',
});

function submit() {
    form.post(invoiceRoutes.store().url);
}
</script>

<template>
    <Head title="Add invoice" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="invoiceRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to invoices
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Add invoice</h1>
            <p class="text-sm text-gray-600">
                Create the invoice header first. Add line items on the next screen.
            </p>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <InvoiceForm
                :form="form"
                :companies="companies"
                submit-label="Create invoice"
                @submit="submit"
            >
                <template #cancel>
                    <Link :href="invoiceRoutes.index().url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </template>
            </InvoiceForm>
        </div>
    </div>
</template>