<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import ProjectForm from './components/ProjectForm.vue';
import projectRoutes from '@/routes/projects';
import type { CompanyOption, Project, ProjectOptions, UserOption } from '@/types/project';

const props = defineProps<{
    project: Project;
    options: ProjectOptions;
    companies: CompanyOption[];
    users: UserOption[];
}>();

const form = useForm({
    name: props.project.name,
    description: props.project.description ?? '',
    project_type: props.project.project_type,
    status: props.project.status,
    delivery_status: props.project.delivery_status,
    company_id: props.project.company?.id ?? null,
    lead_id: props.project.lead?.id ?? null,
    start_date: props.project.start_date ?? '',
    deadline: props.project.deadline ?? '',
    project_value: props.project.project_value !== null ? Number(props.project.project_value) : null,
    project_cost: props.project.project_cost !== null ? Number(props.project.project_cost) : null,
    currency: props.project.currency,
    billable: props.project.billable,
    notes: '',
    is_active: props.project.is_active,
});

function submit() {
    form.put(projectRoutes.update(props.project.uuid).url);
}
</script>

<template>
    <Head :title="`Edit ${project.name}`" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="projectRoutes.show(project.uuid).url" class="text-sm text-indigo-600 hover:underline">
                ← Back to project
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Edit “{{ project.name }}”</h1>
        </div>

        <div class="rounded shadow p-6 border border-border">
            <ProjectForm
                :form="form"
                :options="options"
                :companies="companies"
                :users="users"
                submit-label="Save changes"
                @submit="submit"
            >
                <template #cancel>
                    <Link :href="projectRoutes.show(project.uuid).url" class="px-4 py-2 border rounded">
                        Cancel
                    </Link>
                </template>
            </ProjectForm>
        </div>
    </div>
</template>