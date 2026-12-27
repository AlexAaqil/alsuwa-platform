<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import milestoneRoutes from '@/routes/projects/milestones';
import projectRoutes from '@/routes/projects';

const props = defineProps<{
    project: { id: number; uuid: string; name: string };
}>();

const form = useForm({
    name: '',
    description: '',
    due_date: '' as string | null,
    is_completed: false,
    is_billable: false,
    amount: null as number | null,
    sort_order: 0,
});

function submit() {
    form.post(milestoneRoutes.store(props.project.uuid).url);
}
</script>

<template>
    <Head title="Add milestone" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="projectRoutes.show(project.uuid).url" class="text-sm text-indigo-600 hover:underline">
                ← Back to {{ project.name }}
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Add milestone</h1>
        </div>

        <div class="rounded shadow p-6 border border-border max-w-2xl">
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

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Due date</label>
                        <input v-model="form.due_date" type="date" class="w-full border rounded px-3 py-2" />
                        <div v-if="form.errors.due_date" class="text-red-600 text-xs mt-1">{{ form.errors.due_date }}</div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Sort order</label>
                        <input v-model.number="form.sort_order" type="number" min="0" class="w-full border rounded px-3 py-2" />
                    </div>
                </div>

                <div class="flex flex-wrap gap-6">
                    <label class="flex items-center gap-2 text-sm">
                        <input v-model="form.is_completed" type="checkbox" />
                        Completed
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        <input v-model="form.is_billable" type="checkbox" />
                        Billable
                    </label>
                </div>

                <div v-if="form.is_billable">
                    <label class="block text-sm font-medium mb-1">Amount</label>
                    <input v-model.number="form.amount" type="number" min="0" step="0.01" class="w-full border rounded px-3 py-2" />
                </div>

                <div class="flex gap-2 pt-2">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving…' : 'Create milestone' }}
                    </button>
                    <Link :href="projectRoutes.show(project.uuid).url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </div>
            </form>
        </div>
    </div>
</template>