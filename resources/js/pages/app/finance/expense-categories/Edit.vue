<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import expenseCategoryRoutes from '@/routes/finance/expense-categories';
import type { ExpenseCategory } from '@/types/finance';

const props = defineProps<{ category: ExpenseCategory }>();

const form = useForm({
    name: props.category.name,
    description: props.category.description ?? '',
    is_active: props.category.is_active,
});

function submit() {
    form.put(expenseCategoryRoutes.update(props.category.uuid).url);
}
</script>

<template>
    <Head :title="`Edit ${category.name}`" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="expenseCategoryRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to categories
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Edit {{ category.name }}</h1>
        </div>

        <div class="rounded shadow p-6 border border-border max-w-xl">
            <form @submit.prevent="submit" class="space-y-5">
                <div>
                    <label class="block text-sm font-medium mb-1">Name</label>
                    <input v-model="form.name" type="text" class="w-full border rounded px-3 py-2" />
                    <div v-if="form.errors.name" class="text-red-600 text-xs mt-1">{{ form.errors.name }}</div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Description</label>
                    <textarea v-model="form.description" rows="2" class="w-full border rounded px-3 py-2" />
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="form.is_active" type="checkbox" />
                    Active
                </label>
                <div class="flex gap-2">
                    <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 disabled:opacity-50">
                        {{ form.processing ? 'Saving…' : 'Save changes' }}
                    </button>
                    <Link :href="expenseCategoryRoutes.index().url" class="px-4 py-2 border rounded">Cancel</Link>
                </div>
            </form>
        </div>
    </div>
</template>