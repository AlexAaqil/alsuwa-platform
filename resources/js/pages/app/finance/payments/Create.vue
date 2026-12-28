<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import PaymentForm from './components/PaymentForm.vue';
import paymentRoutes from '@/routes/finance/payments';
import type { InvoiceOption, PaymentDefaults, PaymentMethodOption } from '@/types/finance';

const props = defineProps<{
    methods: PaymentMethodOption[];
    companies: { id: number; uuid: string; name: string }[];
    invoices: InvoiceOption[];
    defaults: PaymentDefaults;
}>();

const form = useForm({
    invoice_id: props.defaults.invoice_id,
    company_id: props.defaults.company_id,
    amount: 0,
    currency: props.defaults.currency,
    payment_date: props.defaults.payment_date,
    method: props.defaults.method,
    reference_number: '',
    notes: '',
});

function submit() {
    form.post(paymentRoutes.store().url);
}
</script>

<template>
    <Head title="Record payment" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="paymentRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to payments
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Record payment</h1>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <PaymentForm
                :form="form"
                :methods="methods"
                :companies="companies"
                :invoices="invoices"
                submit-label="Record payment"
                @submit="submit"
            >
                <template #cancel>
                    <Link :href="paymentRoutes.index().url" class="px-4 py-2 border rounded">Cancel</Link>
                </template>
            </PaymentForm>
        </div>
    </div>
</template>