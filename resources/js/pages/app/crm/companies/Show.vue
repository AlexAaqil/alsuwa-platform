<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import companyRoutes from '@/routes/crm/companies';
import contactRoutes from '@/routes/crm/contacts';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import { Pencil, Trash2, Plus, Star } from '@lucide/vue';
import type { Company, Contact } from '@/types/crm';

const props = defineProps<{
    company: Company & { contacts: Contact[] };
}>();

function setPrimary(contact: Contact) {
    router.patch(contactRoutes.setPrimary(contact.uuid).url, {}, { preserveScroll: true });
}
</script>

<template>
    <Head :title="company.name" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="companyRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to companies
            </Link>

            <div class="flex items-start justify-between mt-2">
                <div>
                    <h1 class="text-2xl font-semibold">{{ company.name }}</h1>
                    <p class="text-sm text-gray-600">
                        <span v-if="company.industry">{{ company.industry }}</span>
                        <span v-if="company.industry && company.city"> · </span>
                        <span v-if="company.city">{{ company.city }}</span>
                        <span v-if="company.country">, {{ company.country }}</span>
                    </p>
                </div>
                <div class="flex gap-2">
                    <Link
                        :href="companyRoutes.edit(company.uuid).url"
                        class="px-4 py-2 border rounded hover:bg-gray-50"
                    >
                        <Pencil class="inline w-4 h-4 mr-1" />
                        Edit
                    </Link>
                    <DeleteConfirmationDialog
                        :url="companyRoutes.destroy(company.uuid).url"
                        title="Delete Company?"
                        description="This company will be deleted. Its contacts will remain but lose the link."
                        confirm-text="Delete Company"
                    >
                        <template #trigger>
                            <button class="px-4 py-2 border border-red-300 text-red-600 rounded hover:bg-red-50">
                                <Trash2 class="inline w-4 h-4 mr-1" />
                                Delete
                            </button>
                        </template>
                    </DeleteConfirmationDialog>
                </div>
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-6 mb-8">
            <div class="bg-white rounded shadow p-5">
                <h2 class="font-semibold mb-3">Details</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex gap-2"><dt class="text-gray-500 w-24">Email</dt><dd>{{ company.email || '—' }}</dd></div>
                    <div class="flex gap-2"><dt class="text-gray-500 w-24">Phone</dt><dd>{{ company.phone || '—' }}</dd></div>
                    <div class="flex gap-2"><dt class="text-gray-500 w-24">Website</dt>
                        <dd>
                            <a v-if="company.website" :href="company.website" target="_blank" class="text-indigo-600 hover:underline">
                                {{ company.website }}
                            </a>
                            <span v-else>—</span>
                        </dd>
                    </div>
                    <div class="flex gap-2"><dt class="text-gray-500 w-24">Address</dt><dd>{{ company.address || '—' }}</dd></div>
                    <div class="flex gap-2"><dt class="text-gray-500 w-24">Status</dt>
                        <dd>
                            <span :class="company.is_active ? 'text-green-700' : 'text-gray-500'">
                                {{ company.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="bg-white rounded shadow p-5">
                <h2 class="font-semibold mb-3">Notes</h2>
                <p class="text-sm whitespace-pre-line text-gray-700">
                    {{ company.notes || 'No notes yet.' }}
                </p>
            </div>
        </div>

        <div class="bg-white rounded shadow">
            <div class="flex items-center justify-between p-5 border-b">
                <h2 class="font-semibold">Contacts ({{ company.contacts.length }})</h2>
                <Link
                    :href="contactRoutes.create().url + `?company=${company.id}`"
                    class="text-sm text-indigo-600 hover:underline flex items-center gap-1"
                >
                    <Plus class="w-4 h-4" />
                    Add contact
                </Link>
            </div>

            <table v-if="company.contacts.length > 0" class="w-full text-sm">
                <thead class="bg-gray-50 text-left">
                    <tr>
                        <th class="px-4 py-2">Name</th>
                        <th class="px-4 py-2">Position</th>
                        <th class="px-4 py-2">Email</th>
                        <th class="px-4 py-2">Phone</th>
                        <th class="px-4 py-2">Mobile</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="contact in company.contacts" :key="contact.id" class="border-t">
                        <td class="px-4 py-2">
                            <span class="font-medium">{{ contact.full_name }}</span>
                            <button
                                v-if="!contact.is_primary"
                                type="button"
                                @click="setPrimary(contact)"
                                class="ml-1 text-gray-300 hover:text-yellow-500"
                                title="Set as primary contact"
                            >
                                <Star class="inline w-3 h-3" />
                            </button>
                            <Star
                                v-else
                                class="inline w-3 h-3 text-yellow-500 ml-1"
                                title="Primary contact"
                            />
                        </td>
                        <td class="px-4 py-2">{{ contact.position || '—' }}</td>
                        <td class="px-4 py-2">{{ contact.email || '—' }}</td>
                        <td class="px-4 py-2">{{ contact.phone || '—' }}</td>
                        <td class="px-4 py-2">{{ contact.mobile || '—' }}</td>
                        <td class="px-4 py-2 text-right">
                            <Link
                                :href="contactRoutes.edit(contact.uuid).url"
                                class="text-indigo-600 hover:underline mr-3"
                            >
                                Edit
                            </Link>
                            <DeleteConfirmationDialog
                                :url="contactRoutes.destroy(contact.uuid).url"
                                title="Delete Contact?"
                                description="This contact will be removed from the company."
                                confirm-text="Delete Contact"
                            >
                                <template #trigger>
                                    <button class="text-red-600 hover:underline">Delete</button>
                                </template>
                            </DeleteConfirmationDialog>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div v-else class="p-8 text-center text-gray-500 text-sm">
                No contacts yet.
                <Link
                    :href="contactRoutes.create().url + `?company=${company.id}`"
                    class="text-indigo-600 hover:underline ml-1"
                >
                    Add the first one.
                </Link>
            </div>
        </div>
    </div>
</template>