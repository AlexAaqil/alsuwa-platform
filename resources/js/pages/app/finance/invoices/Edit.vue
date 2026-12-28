<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import InvoiceForm from './components/InvoiceForm.vue';
import invoiceRoutes from '@/routes/finance/invoices';
import type { FinanceOptions, Invoice } from '@/types/finance';

const props = defineProps<{
    invoice: Invoice;
    options: FinanceOptions;
    companies: { id: number; uuid: string; name: string }[];
}>();

const form = useForm({
    title: props.invoice.title,
    description: props.invoice.description ?? '',
    company_id: props.invoice.company?.id ?? null,
    issue_date: props.invoice.issue_date,
    due_date: props.invoice.due_date,
    tax_rate: Number(props.invoice.tax_rate),
    currency: props.invoice.currency,
    notes: props.invoice.notes ?? '',
    terms: props.invoice.terms ?? '',
    payment_instructions: props.invoice.payment_instructions ?? '',
});

function submit() {
    form.put(invoiceRoutes.update(props.invoice.uuid).url);
}
</script>

<template>
    <Head :title="`Edit ${invoice.reference}`" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="invoiceRoutes.show(invoice.uuid).url" class="text-sm text-indigo-600 hover:underline">
                ← Back to {{ invoice.reference }}
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Edit {{ invoice.reference }}</h1>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <InvoiceForm
                :form="form"
                :companies="companies"
                submit-label="Save changes"
                @submit="submit"
            >
                <template #cancel>
                    <Link :href="invoiceRoutes.show(invoice.uuid).url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </template>
            </InvoiceForm>
        </div>
    </div>
</template>