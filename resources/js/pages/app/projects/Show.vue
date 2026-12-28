<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import projectRoutes from '@/routes/projects';
import milestoneRoutes from '@/routes/projects/milestones';
import taskRoutes from '@/routes/projects/tasks';
import timeLogRoutes from '@/routes/projects/time-logs';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import { Pencil, Trash2, Plus, CheckCircle2, Circle, Clock, AlertTriangle } from '@lucide/vue';
import type { ProjectDetail, ProjectOptions, UserOption } from '@/types/project';
import {
    projectTypeBadge,
    projectStatusBadge,
    deliveryStatusBadge,
    taskStatusBadge,
    taskPriorityBadge,
    formatMoney,
    formatDate,
    formatDuration,
} from './components/helpers';

const props = defineProps<{
    project: ProjectDetail;
    options: ProjectOptions;
    users: UserOption[];
}>();

const showTimeLogModal = ref(false);
const timeLogForm = ref({
    task_id: '' as number | '',
    user_id: '' as number | '',
    log_date: new Date().toISOString().slice(0, 10),
    minutes: 30,
    notes: '',
    is_billable: props.project.billable,
});

function openTimeLogModal() {
    timeLogForm.value = {
        task_id: '',
        user_id: '',
        log_date: new Date().toISOString().slice(0, 10),
        minutes: 30,
        notes: '',
        is_billable: props.project.billable,
    };
    showTimeLogModal.value = true;
}

function submitTimeLog() {
    router.post(
        timeLogRoutes.store(props.project.uuid).url,
        {
            task_id: timeLogForm.value.task_id || null,
            user_id: timeLogForm.value.user_id || null,
            log_date: timeLogForm.value.log_date,
            minutes: timeLogForm.value.minutes,
            notes: timeLogForm.value.notes || null,
            is_billable: timeLogForm.value.is_billable,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                showTimeLogModal.value = false;
            },
        },
    );
}

function deleteTimeLog(logUuid: string) {
    router.delete(
        timeLogRoutes.destroy({ project: props.project.uuid, timeLog: logUuid }).url,
        { preserveScroll: true },
    );
}

function toggleMilestone(milestoneUuid: string) {
    router.patch(
        milestoneRoutes.toggleComplete({ project: props.project.uuid, milestone: milestoneUuid }).url,
        {},
        { preserveScroll: true },
    );
}

function toggleTaskStatus(taskUuid: string, currentStatus: string) {
    const nextStatus = currentStatus === 'done' ? 'todo' : 'done';
    router.patch(
        taskRoutes.updateStatus({ project: props.project.uuid, task: taskUuid }).url,
        { status: nextStatus },
        { preserveScroll: true },
    );
}

const tasksByMilestone = computed(() => {
    const groups: { milestone: any | null; tasks: any[] }[] = [];

    for (const milestone of props.project.milestones) {
        groups.push({
            milestone,
            tasks: props.project.tasks.filter((t) => t.milestone_id === milestone.id),
        });
    }

    const unassigned = props.project.tasks.filter((t) => t.milestone_id === null);
    if (unassigned.length > 0) {
        groups.push({ milestone: null, tasks: unassigned });
    }

    return groups;
});

const totalMinutes = computed(() =>
    props.project.time_logs.reduce((sum, log) => sum + Number(log.minutes), 0),
);
</script>

<template>
    <Head :title="project.name" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="projectRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to projects
            </Link>

            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mt-2">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-semibold">{{ project.name }}</h1>
                        <span
                            class="text-xs px-2 py-0.5 rounded"
                            :class="projectTypeBadge(project.project_type)"
                        >
                            {{ project.project_type_label }}
                        </span>
                        <span
                            class="text-xs px-2 py-0.5 rounded"
                            :class="projectStatusBadge(project.status)"
                        >
                            {{ project.status_label }}
                        </span>
                        <span
                            v-if="project.delivery_status"
                            class="text-xs px-2 py-0.5 rounded"
                            :class="deliveryStatusBadge(project.delivery_status)"
                        >
                            {{ project.delivery_status_label }}
                        </span>
                    </div>
                    <p v-if="project.company || project.lead" class="text-sm text-gray-600 mt-1">
                        <span v-if="project.company">{{ project.company.name }}</span>
                        <span v-if="project.company && project.lead"> · </span>
                        <span v-if="project.lead">Lead: {{ project.lead.name }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Link
                        :href="projectRoutes.edit(project.uuid).url"
                        class="px-4 py-2 border rounded hover:bg-gray-50 flex items-center gap-1"
                    >
                        <Pencil class="w-4 h-4" /> Edit
                    </Link>
                    <DeleteConfirmationDialog
                        :url="projectRoutes.destroy(project.uuid).url"
                        title="Delete Project?"
                        description="This will delete the project and its milestones, tasks, and time logs."
                        confirm-text="Delete Project"
                    >
                        <template #trigger>
                            <button class="px-4 py-2 border border-red-300 text-red-600 rounded hover:bg-red-50 flex items-center gap-1">
                                <Trash2 class="w-4 h-4" /> Delete
                            </button>
                        </template>
                    </DeleteConfirmationDialog>
                </div>
            </div>
        </div>

        <!-- Details -->
        <div class="grid md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <div class="dark:bg-gray-800 rounded shadow p-4">
                <div class="text-xs text-muted-foreground uppercase tracking-wide">Start</div>
                <div class="font-medium mt-1">{{ formatDate(project.start_date) }}</div>
            </div>
            <div class="dark:bg-gray-800 rounded shadow p-4">
                <div class="text-xs text-muted-foreground uppercase tracking-wide">Deadline</div>
                <div class="font-medium mt-1" :class="project.is_overdue ? 'text-red-600' : ''">
                    {{ formatDate(project.deadline) }}
                    <span v-if="project.is_overdue" class="text-xs ml-1">(overdue)</span>
                </div>
            </div>
            <div class="dark:bg-gray-800 rounded shadow p-4">
                <div class="text-xs text-muted-foreground uppercase tracking-wide">Value</div>
                <div class="font-medium mt-1">{{ formatMoney(project.project_value, project.currency) }}</div>
            </div>
            <div class="dark:bg-gray-800 rounded shadow p-4">
                <div class="text-xs text-muted-foreground uppercase tracking-wide">Hours logged</div>
                <div class="font-medium mt-1">{{ totalMinutes }}</div>
            </div>
        </div>

        <!-- Description / notes -->
        <div v-if="project.description || project.notes" class="grid md:grid-cols-2 gap-4 mb-8">
            <div v-if="project.description" class="bg-white dark:bg-gray-800 rounded shadow p-5">
                <h2 class="font-semibold mb-2">Description</h2>
                <p class="text-sm whitespace-pre-line text-gray-700 dark:text-gray-400">{{ project.description }}</p>
            </div>
            <div v-if="project.notes" class="bg-white dark:bg-gray-800 rounded shadow p-5">
                <h2 class="font-semibold mb-2">Notes</h2>
                <p class="text-sm whitespace-pre-line text-gray-700">{{ project.notes }}</p>
            </div>
        </div>

        <!-- Milestones + Tasks -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-semibold">Milestones & tasks</h2>
                <div class="flex gap-2">
                    <Link
                        :href="milestoneRoutes.create(project.uuid).url"
                        class="text-sm px-3 py-1.5 border rounded hover:bg-gray-50 flex items-center gap-1"
                    >
                        <Plus class="w-3 h-3" /> Milestone
                    </Link>
                    <Link
                        :href="taskRoutes.create(project.uuid).url"
                        class="text-sm px-3 py-1.5 border rounded hover:bg-gray-50 flex items-center gap-1"
                    >
                        <Plus class="w-3 h-3" /> Task
                    </Link>
                </div>
            </div>

            <div v-if="tasksByMilestone.length === 0" class="bg-white dark:bg-gray-800 rounded shadow p-8 text-center text-muted-foreground">
                No milestones or tasks yet.
            </div>

            <div v-for="(group, groupIndex) in tasksByMilestone" :key="groupIndex" class="bg-white dark:bg-gray-800 rounded shadow mb-4">
                <!-- Milestone header -->
                <div
                    v-if="group.milestone"
                    class="flex items-center justify-between p-4 border-b"
                    :class="group.milestone.is_completed ? 'bg-green-50 dark:bg-gray-800' : ''"
                >
                    <div class="flex items-start gap-3">
                        <button
                            type="button"
                            @click="toggleMilestone(group.milestone.uuid)"
                            class="mt-0.5 text-gray-400 hover:text-green-600"
                            :title="group.milestone.is_completed ? 'Reopen milestone' : 'Mark milestone complete'"
                        >
                            <CheckCircle2 v-if="group.milestone.is_completed" class="w-5 h-5 text-green-600" />
                            <Circle v-else class="w-5 h-5" />
                        </button>
                        <div>
                            <div class="font-medium">{{ group.milestone.name }}</div>
                            <div class="text-xs text-muted-foreground flex flex-wrap gap-3 mt-1">
                                <span v-if="group.milestone.due_date">
                                    Due {{ formatDate(group.milestone.due_date) }}
                                </span>
                                <span
                                    v-if="group.milestone.is_overdue"
                                    class="text-red-600 font-medium"
                                >
                                    <AlertTriangle class="inline w-3 h-3" /> Overdue
                                </span>
                                <span v-if="group.milestone.completed_at" class="text-green-700 dark:text-green-400">
                                    Completed {{ formatDate(group.milestone.completed_at) }}
                                </span>
                                <span v-if="group.milestone.is_billable && group.milestone.amount">
                                    Billable: {{ formatMoney(group.milestone.amount, project.currency) }}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <Link
                            :href="taskRoutes.create(project.uuid).url + `?milestone=${group.milestone.id}`"
                            class="text-xs text-indigo-600 dark:text-indigo-200 hover:underline"
                        >
                            + task
                        </Link>
                        <Link
                            :href="milestoneRoutes.edit({ project: project.uuid, milestone: group.milestone.uuid }).url"
                            class="text-xs text-indigo-600 dark:text-indigo-200 hover:underline"
                        >
                            Edit
                        </Link>
                        <DeleteConfirmationDialog
                            :url="milestoneRoutes.destroy({ project: project.uuid, milestone: group.milestone.uuid }).url"
                            title="Delete Milestone?"
                            description="The milestone will be deleted. Its tasks will remain, unassigned."
                            confirm-text="Delete Milestone"
                        >
                            <template #trigger>
                                <button class="text-xs text-red-600 hover:underline">Delete</button>
                            </template>
                        </DeleteConfirmationDialog>
                    </div>
                </div>
                <div v-else class="p-4 border-b text-sm text-muted-foreground italic">
                    Unassigned tasks
                </div>

                <!-- Tasks list -->
                <div v-if="group.tasks.length === 0" class="p-4 text-sm text-muted-foreground">
                    No tasks under this milestone.
                </div>
                <table v-else class="w-full text-sm">
                    <tbody>
                        <tr v-for="task in group.tasks" :key="task.id" class="border-t bg-gray-100 dark:bg-gray-700">
                            <td class="px-4 py-2 w-8">
                                <button
                                    type="button"
                                    @click="toggleTaskStatus(task.uuid, task.status)"
                                    class="text-gray-400 hover:text-green-600"
                                    :title="task.status === 'done' ? 'Reopen task' : 'Mark task done'"
                                >
                                    <CheckCircle2 v-if="task.status === 'done'" class="w-4 h-4 text-green-600" />
                                    <Circle v-else class="w-4 h-4" />
                                </button>
                            </td>
                            <td class="px-4 py-2">
                                <div
                                    class="font-medium"
                                    :class="task.status === 'done' ? 'line-through text-muted-foreground' : ''"
                                >
                                    {{ task.title }}
                                </div>
                                <div class="text-xs text-muted-foreground flex flex-wrap gap-2 mt-0.5">
                                    <span
                                        v-if="task.assignee"
                                        class="inline-flex items-center gap-1"
                                    >
                                        {{ task.assignee.name }}
                                    </span>
                                    <span
                                        v-if="task.due_date"
                                        :class="task.is_overdue ? 'text-red-600 font-medium' : ''"
                                    >
                                        Due {{ formatDate(task.due_date) }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-2 whitespace-nowrap">
                                <span
                                    class="text-xs px-2 py-0.5 rounded"
                                    :class="taskStatusBadge(task.status)"
                                >
                                    {{ task.status_label }}
                                </span>
                            </td>
                            <td class="px-4 py-2 whitespace-nowrap">
                                <span
                                    class="text-xs px-2 py-0.5 rounded"
                                    :class="taskPriorityBadge(task.priority)"
                                >
                                    {{ task.priority_label }}
                                </span>
                            </td>
                            <td class="px-4 py-2 text-right whitespace-nowrap">
                                <Link
                                    :href="taskRoutes.edit({ project: project.uuid, task: task.uuid }).url"
                                    class="text-xs text-indigo-600 dark:text-indigo-200 hover:underline mr-2"
                                >
                                    Edit
                                </Link>
                                <DeleteConfirmationDialog
                                    :url="taskRoutes.destroy({ project: project.uuid, task: task.uuid}).url"
                                    title="Delete Task?"
                                    description="This task will be removed."
                                    confirm-text="Delete Task"
                                >
                                    <template #trigger>
                                        <button class="text-xs text-red-600 hover:underline">Delete</button>
                                    </template>
                                </DeleteConfirmationDialog>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Time logs -->
        <div>
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-semibold">
                    Time logs
                    <span class="text-sm font-normal text-muted-foreground ml-2">
                        ({{ formatDuration(totalMinutes) }} total)
                    </span>
                </h2>
                <button
                    type="button"
                    @click="openTimeLogModal"
                    class="text-sm px-3 py-1.5 bg-indigo-600 text-white rounded hover:bg-indigo-700 flex items-center gap-1"
                >
                    <Clock class="w-3 h-3" /> Log time
                </button>
            </div>

            <div v-if="project.time_logs.length === 0" class="bg-white dark:bg-gray-800 rounded shadow p-8 text-center text-muted-foreground">
                No time logged yet.
            </div>

            <div v-else class="bg-white dark:bg-gray-800 rounded shadow">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700 text-left">
                        <tr>
                            <th class="px-4 py-2">Date</th>
                            <th class="px-4 py-2">Person</th>
                            <th class="px-4 py-2">Task</th>
                            <th class="px-4 py-2">Notes</th>
                            <th class="px-4 py-2 text-right">Hours</th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="log in project.time_logs" :key="log.id" class="border-t">
                            <td class="px-4 py-2 whitespace-nowrap">{{ formatDate(log.log_date) }}</td>
                            <td class="px-4 py-2">{{ log.user?.name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ log.task?.title ?? '—' }}</td>
                            <td class="px-4 py-2 text-xs text-muted-foreground">{{ log.notes || '—' }}</td>
                            <td class="px-4 py-2 text-right font-medium">{{ formatDuration(log.minutes) }}</td>
                            <td class="px-4 py-2 text-right">
                                <button
                                    type="button"
                                    class="text-xs text-red-600 hover:underline"
                                    @click="deleteTimeLog(log.uuid)"
                                >
                                    Delete
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Time log modal -->
        <div
            v-if="showTimeLogModal"
            class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4"
            @click.self="showTimeLogModal = false"
        >
            <div class="bg-white dark:bg-gray-800 rounded shadow-lg w-full max-w-md p-6">
                <h2 class="text-lg font-semibold mb-4">Log time</h2>

                <div class="space-y-3">
                    <div>
                        <label class="block text-sm font-medium mb-1">Date</label>
                        <input v-model="timeLogForm.log_date" type="date" class="w-full border rounded px-3 py-2" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Duration</label>
                        <div class="flex gap-2">
                            <input
                                v-model.number="timeLogForm.minutes"
                                type="number"
                                min="1"
                                max="1440"
                                step="1"
                                class="w-full border rounded px-3 py-2"
                            />
                            <span class="self-center text-sm text-muted-foreground">minutes</span>
                        </div>
                        <p class="text-xs text-muted-foreground mt-1">
                            {{ formatDuration(timeLogForm.minutes) }}
                        </p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Task (optional)</label>
                        <select v-model="timeLogForm.task_id" class="w-full border rounded px-3 py-2">
                            <option value="">— No specific task —</option>
                            <option v-for="task in project.tasks" :key="task.id" :value="task.id">
                                {{ task.title }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Notes</label>
                        <textarea v-model="timeLogForm.notes" rows="2" class="w-full border rounded px-3 py-2" />
                    </div>
                    <label class="flex items-center gap-2 text-sm">
                        <input v-model="timeLogForm.is_billable" type="checkbox" />
                        Billable
                    </label>
                </div>

                <div class="flex justify-end gap-2 mt-6">
                    <button
                        type="button"
                        @click="showTimeLogModal = false"
                        class="px-4 py-2 border rounded"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="submitTimeLog"
                        class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700"
                    >
                        Log time
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>