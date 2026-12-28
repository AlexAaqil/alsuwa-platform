<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import QuotationForm from './components/QuotationForm.vue';
import quotationRoutes from '@/routes/sales/quotations';
import type {
    CompanyOption,
    LeadOption,
    Quotation,
    SalesOptions,
} from '@/types/sales';

const props = defineProps<{
    quotation: Quotation;
    options: SalesOptions;
    companies: CompanyOption[];
    leads: LeadOption[];
}>();

const form = useForm({
    title: props.quotation.title,
    description: props.quotation.description ?? '',
    reference: props.quotation.reference,
    company_id: props.quotation.company?.id ?? null,
    lead_id: props.quotation.lead?.id ?? null,
    issue_date: props.quotation.issue_date,
    valid_until: props.quotation.valid_until ?? '',
    tax_rate: Number(props.quotation.tax_rate),
    currency: props.quotation.currency,
    notes: props.quotation.notes ?? '',
    terms: props.quotation.terms ?? '',
});

function submit() {
    form.put(quotationRoutes.update(props.quotation.uuid).url);
}
</script>

<template>
    <Head :title="`Edit ${quotation.reference}`" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="quotationRoutes.show(quotation.uuid).url" class="text-sm text-indigo-600 hover:underline">
                ← Back to {{ quotation.reference }}
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Edit {{ quotation.reference }}</h1>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <QuotationForm
                :form="form"
                :companies="companies"
                :leads="leads"
                submit-label="Save changes"
                @submit="submit"
            >
                <template #cancel>
                    <Link :href="quotationRoutes.show(quotation.uuid).url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </template>
            </QuotationForm>
        </div>
    </div>
</template>