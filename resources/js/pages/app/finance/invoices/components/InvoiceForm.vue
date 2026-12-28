<script setup lang="ts">
interface Props {
    form: any;
    companies: { id: number; uuid: string; name: string }[];
    submitLabel?: string;
}

withDefaults(defineProps<Props>(), { submitLabel: 'Save' });

const emit = defineEmits<{ (e: 'submit'): void }>();
</script>

<template>
    <form @submit.prevent="emit('submit')" class="space-y-5 max-w-3xl">
        <div>
            <label class="block text-sm font-medium mb-1">Title</label>
            <input v-model="form.title" type="text" class="w-full border rounded px-3 py-2" placeholder="e.g. Consulting services — December" />
            <div v-if="form.errors.title" class="text-red-600 text-xs mt-1">{{ form.errors.title }}</div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Description</label>
            <textarea v-model="form.description" rows="2" class="w-full border rounded px-3 py-2" />
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Client</label>
            <select v-model="form.company_id" class="w-full border rounded px-3 py-2">
                <option :value="null">— None —</option>
                <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <div v-if="form.errors.company_id" class="text-red-600 text-xs mt-1">{{ form.errors.company_id }}</div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Issue date</label>
                <input v-model="form.issue_date" type="date" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.issue_date" class="text-red-600 text-xs mt-1">{{ form.errors.issue_date }}</div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Due date</label>
                <input v-model="form.due_date" type="date" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.due_date" class="text-red-600 text-xs mt-1">{{ form.errors.due_date }}</div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Currency</label>
                <input v-model="form.currency" type="text" maxlength="3" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.currency" class="text-red-600 text-xs mt-1">{{ form.errors.currency }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Tax rate (%)</label>
                <input
                    v-model.number="form.tax_rate"
                    type="number"
                    min="0"
                    max="100"
                    step="0.01"
                    class="w-full border rounded px-3 py-2"
                />
                <div v-if="form.errors.tax_rate" class="text-red-600 text-xs mt-1">{{ form.errors.tax_rate }}</div>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Notes</label>
            <textarea v-model="form.notes" rows="2" class="w-full border rounded px-3 py-2" />
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Terms</label>
            <textarea v-model="form.terms" rows="2" class="w-full border rounded px-3 py-2" />
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Payment instructions</label>
            <textarea
                v-model="form.payment_instructions"
                rows="3"
                class="w-full border rounded px-3 py-2"
                placeholder="How clients should pay this invoice"
            />
        </div>

        <div class="flex gap-2 pt-2">
            <button
                type="submit"
                :disabled="form.processing"
                class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 disabled:opacity-50"
            >
                {{ form.processing ? 'Saving…' : submitLabel }}
            </button>
            <slot name="cancel" />
        </div>
    </form>
</template>