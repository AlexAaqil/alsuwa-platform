<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import LeadForm from './components/LeadForm.vue';
import leadRoutes from '@/routes/crm/leads';
import type { LeadOptions, UserOption } from '@/types/crm';

const props = defineProps<{
    lead: {
        id: number;
        uuid: string;
        first_name: string;
        last_name: string | null;
        email: string | null;
        phone: string | null;
        mobile: string | null;
        position: string | null;
        company_name: string | null;
        company_id: number | null;
        source: string;
        estimated_value: number | null;
        currency: string;
        notes: string | null;
        owner_id: number | null;
        is_active: boolean;
        is_terminal: boolean;
    };
    options: LeadOptions;
    users: UserOption[];
}>();

const form = useForm({
    first_name: props.lead.first_name,
    last_name: props.lead.last_name ?? '',
    position: props.lead.position ?? '',
    email: props.lead.email ?? '',
    phone: props.lead.phone ?? '',
    mobile: props.lead.mobile ?? '',
    company_name: props.lead.company_name ?? '',
    source: props.lead.source,
    estimated_value: props.lead.estimated_value,
    currency: props.lead.currency,
    owner_id: props.lead.owner_id,
    notes: props.lead.notes ?? '',
    is_active: props.lead.is_active,
});

function submit() {
    form.put(leadRoutes.update(props.lead.uuid).url);
}
</script>

<template>
    <Head :title="`Edit ${lead.first_name}`" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="leadRoutes.show(lead.uuid).url" class="text-sm text-indigo-600 hover:underline">
                ← Back to lead
            </Link>
            <h1 class="text-2xl font-semibold mt-2">
                Edit “{{ lead.first_name }} {{ lead.last_name ?? '' }}”
            </h1>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <LeadForm
                :form="form"
                :options="options"
                :users="users"
                :show-stage="false"
                submit-label="Save changes"
                @submit="submit"
            >
                <template #cancel>
                    <Link :href="leadRoutes.show(lead.uuid).url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </template>
            </LeadForm>
        </div>
    </div>
</template>