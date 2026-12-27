<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import ProjectForm from './components/ProjectForm.vue';
import projectRoutes from '@/routes/projects';
import type { CompanyOption, ProjectOptions, UserOption } from '@/types/project';

const props = defineProps<{
    options: ProjectOptions;
    companies: CompanyOption[];
    users: UserOption[];
    defaults: {
        project_type: string;
        status: string;
        currency: string;
        billable: boolean;
        is_active: boolean;
        lead_id: number | null;
    };
}>();

const form = useForm({
    name: '',
    description: '',
    project_type: props.defaults.project_type,
    status: props.defaults.status,
    delivery_status: null as string | null,
    company_id: null as number | null,
    lead_id: props.defaults.lead_id,
    start_date: '' as string | null,
    deadline: '' as string | null,
    project_value: null as number | null,
    project_cost: null as number | null,
    currency: props.defaults.currency,
    billable: props.defaults.billable,
    notes: '',
    is_active: props.defaults.is_active,
});

function submit() {
    form.post(projectRoutes.store().url);
}
</script>

<template>
    <Head title="Add project" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="projectRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to projects
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Add project</h1>
            <p class="text-sm text-gray-600">
                Track a client delivery, an internal build, or a pitch. Milestones, tasks, and time logs come next.
            </p>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <ProjectForm
                :form="form"
                :options="options"
                :companies="companies"
                :users="users"
                submit-label="Create project"
                @submit="submit"
            >
                <template #cancel>
                    <Link :href="projectRoutes.index().url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </template>
            </ProjectForm>
        </div>
    </div>
</template>