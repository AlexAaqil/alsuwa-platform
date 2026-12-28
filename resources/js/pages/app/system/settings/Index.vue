<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import settingsRoutes from '@/routes/settings';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import { Save } from '@lucide/vue';
import type { Settings } from '@/types/system';

const props = defineProps<{
    settings: Settings;
}>();

const form = useForm({
    company_name: props.settings.company_name,
    company_tagline: props.settings.company_tagline,
    company_address: props.settings.company_address,
    company_email: props.settings.company_email,
    company_phone: props.settings.company_phone,
    company_website: props.settings.company_website,

    currency: props.settings.currency,
    tax_rate: props.settings.tax_rate,
    internal_cost_per_hour: props.settings.internal_cost_per_hour,

    quotation_terms: props.settings.quotation_terms,
    invoice_terms: props.settings.invoice_terms,
    invoice_payment_instructions: props.settings.invoice_payment_instructions,

    payroll_deductions_percent: props.settings.payroll_deductions_percent,
    annual_leave_days: props.settings.annual_leave_days,
});

function submit() {
    form.put(settingsRoutes.update().url, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Settings" />

    <AppPageHeader
        resourceName="Settings"
        subheading="Company info, defaults and document terms"
    />

    <form @submit.prevent="submit" class="space-y-8 max-w-3xl">
        <!-- Company info -->
        <section class="bg-white dark:bg-gray-900 rounded shadow p-6">
            <h2 class="text-lg font-semibold mb-4">Company information</h2>

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Company name</label>
                    <input v-model="form.company_name" type="text" class="w-full border rounded px-3 py-2" />
                    <div v-if="form.errors.company_name" class="text-red-600 text-xs mt-1">{{ form.errors.company_name }}</div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Tagline</label>
                    <input v-model="form.company_tagline" type="text" class="w-full border rounded px-3 py-2" placeholder="Optional — short description under the name" />
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Address</label>
                    <textarea v-model="form.company_address" rows="2" class="w-full border rounded px-3 py-2" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Email</label>
                        <input v-model="form.company_email" type="email" class="w-full border rounded px-3 py-2" />
                        <div v-if="form.errors.company_email" class="text-red-600 text-xs mt-1">{{ form.errors.company_email }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Phone</label>
                        <input v-model="form.company_phone" type="text" class="w-full border rounded px-3 py-2" />
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Website</label>
                    <input v-model="form.company_website" type="text" class="w-full border rounded px-3 py-2" placeholder="e.g. alsuwa.co.ke" />
                </div>
            </div>
        </section>

        <!-- Defaults -->
        <section class="bg-white dark:bg-gray-900 rounded shadow p-6">
            <h2 class="text-lg font-semibold mb-4">Defaults</h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Currency</label>
                    <input v-model="form.currency" type="text" maxlength="3" class="w-full border rounded px-3 py-2" />
                    <div v-if="form.errors.currency" class="text-red-600 text-xs mt-1">{{ form.errors.currency }}</div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">VAT rate (%)</label>
                    <input
                        v-model.number="form.tax_rate"
                        type="number"
                        min="0"
                        max="100"
                        step="0.01"
                        class="w-full border rounded px-3 py-2"
                    />
                    <p class="text-xs text-muted-foreground mt-1">
                        Default VAT applied to new quotations, orders and invoices.
                    </p>
                    <div v-if="form.errors.tax_rate" class="text-red-600 text-xs mt-1">{{ form.errors.tax_rate }}</div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Internal cost / hour</label>
                    <input
                        v-model.number="form.internal_cost_per_hour"
                        type="number"
                        min="0"
                        step="0.01"
                        class="w-full border rounded px-3 py-2"
                        placeholder="e.g. 1500"
                    />
                    <p class="text-xs text-muted-foreground mt-1">
                        Used for internal project costing. Not client-facing.
                    </p>
                </div>
            </div>
        </section>

        <!-- Document terms -->
        <section class="bg-white dark:bg-gray-900 rounded shadow p-6">
            <h2 class="text-lg font-semibold mb-4">Document terms</h2>

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Quotation terms</label>
                    <textarea
                        v-model="form.quotation_terms"
                        rows="3"
                        class="w-full border rounded px-3 py-2"
                        placeholder="e.g. This quotation is valid for 30 days from the issue date."
                    />
                    <p class="text-xs text-muted-foreground mt-1">
                        Default terms shown on quotation PDFs. Can be overridden per quotation.
                    </p>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Invoice terms</label>
                    <textarea
                        v-model="form.invoice_terms"
                        rows="3"
                        class="w-full border rounded px-3 py-2"
                        placeholder="e.g. Payment due within 30 days of invoice date."
                    />
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Payment instructions</label>
                    <textarea
                        v-model="form.invoice_payment_instructions"
                        rows="4"
                        class="w-full border rounded px-3 py-2"
                        placeholder="e.g. Payment via bank transfer to: Alsuwa Ltd, Equity Bank, Account 0123456789. Please include the invoice reference."
                    />
                    <p class="text-xs text-muted-foreground mt-1">
                        Shown on invoice PDFs so clients know how to pay.
                    </p>
                </div>
            </div>
        </section>

        <!-- HR defaults -->
        <section class="bg-white dark:bg-gray-900 rounded shadow p-6">
            <h2 class="text-lg font-semibold mb-4">HR defaults</h2>
            <p class="text-sm text-muted-foreground mb-4">
                These will be used by the HR module once it's built.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Payroll deductions (%)</label>
                    <input
                        v-model.number="form.payroll_deductions_percent"
                        type="number"
                        min="0"
                        max="100"
                        step="0.01"
                        class="w-full border rounded px-3 py-2"
                    />
                    <p class="text-xs text-muted-foreground mt-1">
                        Flat percentage for PAYE, NSSF, SHIF, housing levy — combined.
                    </p>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Annual leave days</label>
                    <input
                        v-model.number="form.annual_leave_days"
                        type="number"
                        min="0"
                        max="365"
                        step="1"
                        class="w-full border rounded px-3 py-2"
                        placeholder="e.g. 21"
                    />
                    <p class="text-xs text-muted-foreground mt-1">
                        Standard allowance per employee per year.
                    </p>
                </div>
            </div>
        </section>

        <div class="flex gap-2">
            <button
                type="submit"
                :disabled="form.processing"
                class="px-5 py-2.5 bg-indigo-600 text-white rounded hover:bg-indigo-700 disabled:opacity-50 flex items-center gap-2"
            >
                <Save class="w-4 h-4" />
                {{ form.processing ? 'Saving…' : 'Save settings' }}
            </button>
        </div>
    </form>
</template>