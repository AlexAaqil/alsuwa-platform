<script setup lang="ts">
interface Props {
    form: any;
    categories: { id: number; uuid: string; name: string }[];
    projects: { id: number; uuid: string; name: string }[];
    submitLabel?: string;
}

withDefaults(defineProps<Props>(), { submitLabel: 'Save' });

const emit = defineEmits<{ (e: 'submit'): void }>();
</script>

<template>
    <form @submit.prevent="emit('submit')" class="space-y-5 max-w-2xl">
        <div>
            <label class="block text-sm font-medium mb-1">Description</label>
            <input v-model="form.description" type="text" class="w-full border rounded px-3 py-2" placeholder="What was this expense for?" />
            <div v-if="form.errors.description" class="text-red-600 text-xs mt-1">{{ form.errors.description }}</div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Date</label>
                <input v-model="form.expense_date" type="date" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.expense_date" class="text-red-600 text-xs mt-1">{{ form.errors.expense_date }}</div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Category</label>
                <select v-model="form.expense_category_id" class="w-full border rounded px-3 py-2">
                    <option :value="null">— Uncategorized —</option>
                    <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Vendor</label>
            <input v-model="form.vendor" type="text" class="w-full border rounded px-3 py-2" placeholder="Who was paid?" />
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Project (optional)</label>
            <select v-model="form.project_id" class="w-full border rounded px-3 py-2">
                <option :value="null">— Not project-related —</option>
                <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option>
            </select>
            <p class="text-xs text-muted-foreground mt-1">
                Link this expense to a project for project-level profitability.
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
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Payment method</label>
                <input v-model="form.payment_method" type="text" class="w-full border rounded px-3 py-2" placeholder="e.g. cash, bank transfer" />
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Reference #</label>
                <input v-model="form.reference_number" type="text" class="w-full border rounded px-3 py-2" />
            </div>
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