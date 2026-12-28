<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import QuotationForm from './components/QuotationForm.vue';
import quotationRoutes from '@/routes/sales/quotations';
import type {
    CompanyOption,
    LeadOption,
    QuotationDefaults,
    SalesOptions,
} from '@/types/sales';

const props = defineProps<{
    options: SalesOptions;
    companies: CompanyOption[];
    leads: LeadOption[];
    defaults: QuotationDefaults;
}>();

const form = useForm({
    title: '',
    description: '',
    reference: '',
    company_id: props.defaults.company_id,
    lead_id: props.defaults.lead_id,
    issue_date: props.defaults.issue_date,
    valid_until: props.defaults.valid_until,
    tax_rate: props.defaults.tax_rate,
    currency: props.defaults.currency,
    notes: '',
    terms: '',
});

function submit() {
    form.post(quotationRoutes.store().url);
}
</script>

<template>
    <Head title="Add quotation" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="quotationRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to quotations
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Add quotation</h1>
            <p class="text-sm text-gray-600">
                Create the quotation header first. You'll add line items on the next screen.
            </p>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <QuotationForm
                :form="form"
                :companies="companies"
                :leads="leads"
                submit-label="Create quotation"
                @submit="submit"
            >
                <template #cancel>
                    <Link :href="quotationRoutes.index().url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </template>
            </QuotationForm>
        </div>
    </div>
</template>