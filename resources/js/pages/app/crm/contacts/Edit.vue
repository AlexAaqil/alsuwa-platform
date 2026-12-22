<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import ContactForm from './components/ContactForm.vue';
import contactRoutes from '@/routes/crm/contacts';
import type { Company, Contact } from '@/types/crm';

const props = defineProps<{
    contact: Contact,
    companies: Company[],
}>();

const form = useForm({
    company_id: props.contact.company_id,
    first_name: props.contact.first_name,
    last_name: props.contact.last_name ?? '',
    email: props.contact.email ?? '',
    phone: props.contact.phone ?? '',
    mobile: props.contact.mobile ?? '',
    position: props.contact.position ?? '',
    is_primary: props.contact.is_primary,
});

function submit() {
    form.put(contactRoutes.update(props.contact.uuid).url);
}
</script>

<template>
    <Head :title="`Edit ${contact.first_name}`" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="contactRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to contacts
            </Link>
            <h1 class="text-2xl font-semibold mt-2">
                Edit “{{ contact.first_name }} {{ contact.last_name }}”
            </h1>
        </div>

        <div class="bg-white rounded shadow p-6">
            <ContactForm :form="form" :companies="companies" submit-label="Save changes" @submit="submit">
                <template #cancel>
                    <Link :href="contactRoutes.index().url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </template>
            </ContactForm>
        </div>
    </div>
</template>