<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import CompanyForm from './components/CompanyForm.vue';
import companyRoutes from '@/routes/crm/companies';

const props = defineProps({
    defaults: Object,
});

const form = useForm({
    name: '',
    industry: '',
    website: '',
    phone: '',
    email: '',
    address: '',
    city: '',
    country: '',
    notes: '',
    is_active: props.defaults?.is_active ?? true,
});

function submit() {
    form.post(companyRoutes.store().url);
}
</script>

<template>
    <Head title="Add company" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="companyRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to companies
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Add company</h1>
            <p class="text-sm text-gray-600">
                Add a company you work with. You'll add contacts on the next screen.
            </p>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <CompanyForm :form="form" submit-label="Create company" @submit="submit">
                <template #cancel>
                    <Link :href="companyRoutes.index().url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </template>
            </CompanyForm>
        </div>
    </div>
</template>