<script setup lang="ts">
import type { InvoiceOption, PaymentMethodOption } from '@/types/finance';

interface Props {
    form: any;
    methods: PaymentMethodOption[];
    companies: { id: number; uuid: string; name: string }[];
    invoices: InvoiceOption[];
    submitLabel?: string;
}

withDefaults(defineProps<Props>(), { submitLabel: 'Save' });

const emit = defineEmits<{ (e: 'submit'): void }>();
</script>

<template>
    <form @submit.prevent="emit('submit')" class="space-y-5 max-w-2xl">
        <div>
            <label class="block text-sm font-medium mb-1">Invoice (optional)</label>
            <select v-model="form.invoice_id" class="w-full border rounded px-3 py-2">
                <option :value="null">— Standalone payment (no invoice) —</option>
                <option v-for="i in invoices" :key="i.id" :value="i.id">
                    {{ i.reference }} — {{ i.title }} (balance {{ i.currency }} {{ Number(i.balance_due).toLocaleString() }})
                </option>
            </select>
            <p class="text-xs text-muted-foreground mt-1">
                Leave empty to record a payment that isn't tied to any invoice (legacy, off-system payments).
            </p>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Company (for standalone payments)</label>
            <select v-model="form.company_id" class="w-full border rounded px-3 py-2">
                <option :value="null">— None —</option>
                <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <p class="text-xs text-muted-foreground mt-1">
                Who paid. Auto-fills from the invoice if attached.
            </p>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Amount</label>
                <input v-model.number="form.amount" type="number" min="0.01" step="0.01" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.amount" class="text-red-600 text-xs mt-1">{{ form.errors.amount }}</div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Currency</label>
                <input v-model="form.currency" type="text" maxlength="3" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.currency" class="text-red-600 text-xs mt-1">{{ form.errors.currency }}</div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Payment date</label>
                <input v-model="form.payment_date" type="date" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.payment_date" class="text-red-600 text-xs mt-1">{{ form.errors.payment_date }}</div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Method</label>
                <select v-model="form.method" class="w-full border rounded px-3 py-2">
                    <option v-for="m in methods" :key="m.value" :value="m.value">{{ m.label }}</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Reference number</label>
            <input v-model="form.reference_number" type="text" class="w-full border rounded px-3 py-2" placeholder="e.g. bank transaction code, M-Pesa code" />
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Notes</label>
            <textarea v-model="form.notes" rows="2" class="w-full border rounded px-3 py-2" />
        </div>

        <div class="flex gap-2 pt-2">
            <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 disabled:opacity-50">
                {{ form.processing ? 'Saving…' : submitLabel }}
            </button>
            <slot name="cancel" />
        </div>
    </form>
</template>