<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import LeadForm from './components/LeadForm.vue';
import leadRoutes from '@/routes/crm/leads';
import type { LeadDefaults, LeadOptions, UserOption } from '@/types/crm';

const props = defineProps<{
    options: LeadOptions;
    users: UserOption[];
    defaults: LeadDefaults;
}>();

const form = useForm({
    first_name: '',
    last_name: '',
    position: '',
    email: '',
    phone: '',
    mobile: '',
    company_name: '',
    pipeline_stage: props.defaults.pipeline_stage,
    source: props.defaults.source,
    estimated_value: null as number | null,
    currency: props.defaults.currency,
    owner_id: props.defaults.owner_id,
    notes: '',
    is_active: props.defaults.is_active,
});

function submit() {
    form.post(leadRoutes.store().url);
}
</script>

<template>
    <Head title="Add lead" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="leadRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to leads
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Add lead</h1>
            <p class="text-sm text-gray-600">
                Record a prospect. When they convert, you'll promote them to a company.
            </p>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <LeadForm
                :form="form"
                :options="options"
                :users="users"
                submit-label="Create lead"
                @submit="submit"
            >
                <template #cancel>
                    <Link :href="leadRoutes.index().url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </template>
            </LeadForm>
        </div>
    </div>
</template>