<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import CompanyForm from './components/CompanyForm.vue';
import companyRoutes from '@/routes/crm/companies';
import type { Company } from '@/types/crm';

const props = defineProps<{
    company: Company,
}>();

const form = useForm({
    name: props.company.name,
    industry: props.company.industry ?? '',
    website: props.company.website ?? '',
    phone: props.company.phone ?? '',
    email: props.company.email ?? '',
    address: props.company.address ?? '',
    city: props.company.city ?? '',
    country: props.company.country ?? '',
    notes: props.company.notes ?? '',
    is_active: props.company.is_active,
});

function submit() {
    form.put(companyRoutes.update(props.company.uuid).url);
}
</script>

<template>
    <Head :title="`Edit ${company.name}`" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="companyRoutes.show(company.uuid).url" class="text-sm text-indigo-600 hover:underline">
                ← Back to company
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Edit “{{ company.name }}”</h1>
        </div>

        <div class="bg-white rounded shadow p-6">
            <CompanyForm :form="form" submit-label="Save changes" @submit="submit">
                <template #cancel>
                    <Link :href="companyRoutes.show(company.uuid).url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </template>
            </CompanyForm>
        </div>
    </div>
</template>