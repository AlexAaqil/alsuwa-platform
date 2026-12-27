<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import taskRoutes from '@/routes/projects/tasks';
import projectRoutes from '@/routes/projects';
import type { Task, UserOption } from '@/types/project';

const props = defineProps<{
    project: { id: number; uuid: string; name: string };
    task: Task;
    milestones: { id: number; uuid: string; name: string }[];
    users: UserOption[];
}>();

const form = useForm({
    milestone_id: props.task.milestone_id,
    title: props.task.title,
    description: props.task.description ?? '',
    assignee_id: props.task.assignee?.id ?? null,
    due_date: props.task.due_date ?? '',
    status: props.task.status,
    priority: props.task.priority,
});

function submit() {
    form.put(taskRoutes.update({ project: props.project.uuid, task: props.task.uuid }).url);
}
</script>

<template>
    <Head :title="`Edit ${task.title}`" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="projectRoutes.show(project.uuid).url" class="text-sm text-indigo-600 hover:underline">
                ← Back to {{ project.name }}
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Edit “{{ task.title }}”</h1>
        </div>

        <div class="rounded shadow p-6 border border-border max-w-2xl">
            <form @submit.prevent="submit" class="space-y-5">
                <div>
                    <label class="block text-sm font-medium mb-1">Title</label>
                    <input v-model="form.title" type="text" class="w-full border rounded px-3 py-2" />
                    <div v-if="form.errors.title" class="text-red-600 text-xs mt-1">{{ form.errors.title }}</div>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Description</label>
                    <textarea v-model="form.description" rows="3" class="w-full border rounded px-3 py-2" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Milestone (optional)</label>
                        <select v-model="form.milestone_id" class="w-full border rounded px-3 py-2">
                            <option :value="null">— No milestone —</option>
                            <option v-for="m in milestones" :key="m.id" :value="m.id">{{ m.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Assignee</label>
                        <select v-model="form.assignee_id" class="w-full border rounded px-3 py-2">
                            <option :value="null">— Unassigned —</option>
                            <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Due date</label>
                        <input v-model="form.due_date" type="date" class="w-full border rounded px-3 py-2" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Status</label>
                        <select v-model="form.status" class="w-full border rounded px-3 py-2">
                            <option value="todo">To do</option>
                            <option value="in_progress">In progress</option>
                            <option value="done">Done</option>
                            <option value="blocked">Blocked</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Priority</label>
                        <select v-model="form.priority" class="w-full border rounded px-3 py-2">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                </div>

                <div class="flex gap-2 pt-2">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving…' : 'Save changes' }}
                    </button>
                    <Link :href="projectRoutes.show(project.uuid).url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </div>
            </form>
        </div>
    </div>
</template>