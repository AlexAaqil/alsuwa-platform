<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import PaymentForm from './components/PaymentForm.vue';
import paymentRoutes from '@/routes/finance/payments';
import type { InvoiceOption, Payment, PaymentMethodOption } from '@/types/finance';

const props = defineProps<{
    payment: Payment;
    methods: PaymentMethodOption[];
    companies: { id: number; uuid: string; name: string }[];
    invoices: InvoiceOption[];
}>();

const form = useForm({
    invoice_id: props.payment.invoice_id,
    company_id: props.payment.company_id,
    amount: Number(props.payment.amount),
    currency: props.payment.currency,
    payment_date: props.payment.payment_date,
    method: props.payment.method,
    reference_number: props.payment.reference_number ?? '',
    notes: props.payment.notes ?? '',
});

function submit() {
    form.put(paymentRoutes.update(props.payment.uuid).url);
}
</script>

<template>
    <Head :title="`Edit ${payment.reference}`" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="paymentRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to payments
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Edit {{ payment.reference }}</h1>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <PaymentForm
                :form="form"
                :methods="methods"
                :companies="companies"
                :invoices="invoices"
                submit-label="Save changes"
                @submit="submit"
            >
                <template #cancel>
                    <Link :href="paymentRoutes.index().url" class="px-4 py-2 border rounded">Cancel</Link>
                </template>
            </PaymentForm>
        </div>
    </div>
</template>