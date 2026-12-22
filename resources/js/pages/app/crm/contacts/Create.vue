<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import ContactForm from './components/ContactForm.vue';
import contactRoutes from '@/routes/crm/contacts';
import type { Company } from '@/types/crm';

interface ContactDefaults {
    company_id: number | null;
    is_primary: boolean;
}

const props = defineProps<{
    companies: Company[],
    defaults: ContactDefaults,
}>();

const form = useForm({
    company_id: props.defaults?.company_id ?? null,
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    mobile: '',
    position: '',
    is_primary: props.defaults?.is_primary ?? false,
});

function submit() {
    form.post(contactRoutes.store().url);
}
</script>

<template>
    <Head title="Add contact" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="contactRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to contacts
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Add contact</h1>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <ContactForm :form="form" :companies="companies" submit-label="Create contact" @submit="submit">
                <template #cancel>
                    <Link :href="contactRoutes.index().url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </template>
            </ContactForm>
        </div>
    </div>
</template>