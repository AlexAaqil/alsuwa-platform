<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import OrderForm from './components/OrderForm.vue';
import orderRoutes from '@/routes/sales/orders';
import type {
    CompanyOption,
    LeadOption,
    OrderDefaults,
    OrderOptions,
} from '@/types/sales';

const props = defineProps<{
    options: OrderOptions;
    companies: CompanyOption[];
    leads: LeadOption[];
    defaults: OrderDefaults;
}>();

const form = useForm({
    title: '',
    description: '',
    company_id: props.defaults.company_id,
    lead_id: props.defaults.lead_id,
    order_date: props.defaults.order_date,
    expected_delivery: props.defaults.expected_delivery,
    tax_rate: props.defaults.tax_rate,
    currency: props.defaults.currency,
    notes: '',
    terms: '',
});

function submit() {
    form.post(orderRoutes.store().url);
}
</script>

<template>
    <Head title="Add order" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="orderRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to orders
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Add order</h1>
            <p class="text-sm text-gray-600">
                Create the order header first. Add line items on the next screen.
            </p>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <OrderForm
                :form="form"
                :companies="companies"
                :leads="leads"
                submit-label="Create order"
                @submit="submit"
            >
                <template #cancel>
                    <Link :href="orderRoutes.index().url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </template>
            </OrderForm>
        </div>
    </div>
</template>