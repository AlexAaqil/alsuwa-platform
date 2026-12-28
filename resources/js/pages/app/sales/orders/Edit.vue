<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import OrderForm from './components/OrderForm.vue';
import orderRoutes from '@/routes/sales/orders';
import type {
    CompanyOption,
    LeadOption,
    Order,
    OrderOptions,
} from '@/types/sales';

const props = defineProps<{
    order: Order;
    options: OrderOptions;
    companies: CompanyOption[];
    leads: LeadOption[];
}>();

const form = useForm({
    title: props.order.title,
    description: props.order.description ?? '',
    company_id: props.order.company?.id ?? null,
    lead_id: props.order.lead?.id ?? null,
    order_date: props.order.order_date,
    expected_delivery: props.order.expected_delivery ?? '',
    tax_rate: Number(props.order.tax_rate),
    currency: props.order.currency,
    notes: props.order.notes ?? '',
    terms: props.order.terms ?? '',
});

function submit() {
    form.put(orderRoutes.update(props.order.uuid).url);
}
</script>

<template>
    <Head :title="`Edit ${order.reference}`" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="orderRoutes.show(order.uuid).url" class="text-sm text-indigo-600 hover:underline">
                ← Back to {{ order.reference }}
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Edit {{ order.reference }}</h1>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <OrderForm
                :form="form"
                :companies="companies"
                :leads="leads"
                submit-label="Save changes"
                @submit="submit"
            >
                <template #cancel>
                    <Link :href="orderRoutes.show(order.uuid).url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </template>
            </OrderForm>
        </div>
    </div>
</template>