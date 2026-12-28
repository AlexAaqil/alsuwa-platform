<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import projectRoutes from '@/routes/projects';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Pencil, Trash2, Eye, Archive, ArchiveRestore } from '@lucide/vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import type {
    Project,
    ProjectOptions,
    ProjectStatus,
    ProjectType,
    UserOption,
    CompanyOption,
} from '@/types/project';
import {
    projectTypeBadge,
    projectStatusBadge,
    deliveryStatusBadge,
    formatMoney,
    formatDate,
} from './components/helpers';

interface Props {
    projects: {
        data: Project[];
        links: any[];
        meta: {
            current_page: number;
            last_page: number;
            per_page: number;
            total: number;
            links: any[];
        };
    };
    filters: {
        search?: string;
        type?: string;
        status?: string;
        lead?: number | string;
        company?: number | string;
        archived?: boolean;
    };
    options: ProjectOptions;
    companies: CompanyOption[];
    users: UserOption[];
}

const props = defineProps<Props>();

const search = ref(props.filters?.search ?? '');
const typeFilter = ref<ProjectType | ''>((props.filters?.type as ProjectType) ?? '');
const statusFilter = ref<ProjectStatus | ''>((props.filters?.status as ProjectStatus) ?? '');
const leadFilter = ref<number | ''>(props.filters?.lead ? Number(props.filters.lead) : '');
const companyFilter = ref<number | ''>(props.filters?.company ? Number(props.filters.company) : '');
const showArchived = ref<boolean>(!!props.filters?.archived);

function reload() {
    router.get(
        projectRoutes.index().url,
        {
            search: search.value || undefined,
            type: typeFilter.value || undefined,
            status: statusFilter.value || undefined,
            lead: leadFilter.value || undefined,
            company: companyFilter.value || undefined,
            archived: showArchived.value || undefined,
        },
        { preserveState: true, replace: true, preserveScroll: true },
    );
}

function handleSearch(value: string) {
    search.value = value;
    reload();
}

watch([typeFilter, statusFilter, leadFilter, companyFilter, showArchived], reload);

function clearFilters() {
    search.value = '';
    typeFilter.value = '';
    statusFilter.value = '';
    leadFilter.value = '';
    companyFilter.value = '';
    showArchived.value = false;
    reload();
}

function toggleActive(project: Project) {
    router.patch(projectRoutes.toggleActive(project.uuid).url, {}, { preserveScroll: true });
}

const hasActiveFilters = computed(
    () =>
        !!search.value ||
        !!typeFilter.value ||
        !!statusFilter.value ||
        !!leadFilter.value ||
        !!companyFilter.value ||
        showArchived.value,
);

const getDisplayRange = computed(() => {
    const { current_page, per_page, total } = props.projects.meta;
    const start = total === 0 ? 0 : (current_page - 1) * per_page + 1;
    const end = Math.min(current_page * per_page, total);
    return { start, end, total };
});
</script>

<template>
    <Head title="Projects" />

    <AppPageHeader
        resourceName="Projects"
        subheading="Client deliveries, internal builds and pitches"
        v-model="search"
        search-placeholder="Search by name or description..."
        :create-url="projectRoutes.create().url"
        create-label="Project"
        @search="handleSearch"
    />

    <div class="filters mb-4 grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-6">
        <select v-model="typeFilter" class="px-3 py-2 border rounded text-sm">
            <option value="">All types</option>
            <option v-for="t in options.project_types" :key="t.value" :value="t.value">
                {{ t.label }}
            </option>
        </select>

        <select v-model="statusFilter" class="px-3 py-2 border rounded text-sm">
            <option value="">All statuses</option>
            <option v-for="s in options.statuses" :key="s.value" :value="s.value">
                {{ s.label }}
            </option>
        </select>

        <select v-model="companyFilter" class="px-3 py-2 border rounded text-sm">
            <option value="">All clients</option>
            <option v-for="c in companies" :key="c.id" :value="c.id">
                {{ c.name }}
            </option>
        </select>

        <select v-model="leadFilter" class="px-3 py-2 border rounded text-sm">
            <option value="">All leads</option>
            <option v-for="u in users" :key="u.id" :value="u.id">
                {{ u.name }}
            </option>
        </select>

        <label class="flex items-center gap-2 text-sm px-2">
            <input type="checkbox" v-model="showArchived" />
            Show archived
        </label>

        <button
            v-if="hasActiveFilters"
            type="button"
            class="text-sm text-indigo-600 dark:text-indigo-200 hover:underline justify-self-end"
            @click="clearFilters"
        >
            Clear filters
        </button>
    </div>

    <!-- Mobile cards -->
    <div class="md:hidden space-y-3">
        <div
            v-for="project in projects.data"
            :key="project.id"
            class="border border-border rounded-lg p-4 bg-card shadow-sm"
        >
            <div class="flex items-start justify-between mb-3">
                <div>
                    <Link
                        :href="projectRoutes.show(project.uuid).url"
                        class="font-semibold text-base text-indigo-600 dark:text-indigo-200 hover:underline"
                    >
                        {{ project.name }}
                    </Link>
                    <p class="text-xs text-muted-foreground">
                        <span v-if="project.company">{{ project.company.name }}</span>
                        <span v-else>Internal</span>
                    </p>
                </div>
                <span
                    class="text-xs px-2 py-0.5 rounded shrink-0"
                    :class="projectTypeBadge(project.project_type)"
                >
                    {{ project.project_type_label }}
                </span>
            </div>

            <div class="flex flex-wrap gap-2 mb-3">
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

            <dl class="space-y-1 text-sm mb-3">
                <div v-if="project.lead" class="flex gap-2">
                    <dt class="text-muted-foreground w-20">Lead</dt>
                    <dd>{{ project.lead.name }}</dd>
                </div>
                <div class="flex gap-2">
                    <dt class="text-muted-foreground w-20">Deadline</dt>
                    <dd :class="project.is_overdue ? 'text-red-600 font-medium' : ''">
                        {{ formatDate(project.deadline) }}
                    </dd>
                </div>
                <div v-if="project.project_value" class="flex gap-2">
                    <dt class="text-muted-foreground w-20">Value</dt>
                    <dd class="font-medium">{{ formatMoney(project.project_value, project.currency) }}</dd>
                </div>
            </dl>

            <div class="flex items-center gap-3 pt-3 border-t border-border">
                <Link
                    :href="projectRoutes.show(project.uuid).url"
                    class="text-xs text-indigo-600 dark:text-indigo-200 hover:underline flex items-center gap-1"
                >
                    <Eye class="w-3 h-3" /> View
                </Link>
                <Link
                    :href="projectRoutes.edit(project.uuid).url"
                    class="text-xs text-indigo-600 dark:text-indigo-200 hover:underline flex items-center gap-1"
                >
                    <Pencil class="w-3 h-3" /> Edit
                </Link>
                <button
                    @click="toggleActive(project)"
                    class="text-xs text-amber-700 hover:underline flex items-center gap-1"
                >
                    <Archive class="w-3 h-3" />
                    {{ project.is_active ? 'Archive' : 'Restore' }}
                </button>
                <DeleteConfirmationDialog
                    :url="projectRoutes.destroy(project.uuid).url"
                    title="Delete Project?"
                    description="This will delete the project and its milestones, tasks, and time logs."
                    confirm-text="Delete Project"
                >
                    <template #trigger>
                        <button class="text-xs text-red-600 hover:underline flex items-center gap-1">
                            <Trash2 class="w-3 h-3" /> Delete
                        </button>
                    </template>
                </DeleteConfirmationDialog>
            </div>
        </div>

        <div
            v-if="projects.data.length === 0"
            class="border border-border rounded-lg p-8 text-center text-muted-foreground"
        >
            No projects found.
        </div>
    </div>

    <!-- Desktop table -->
    <div class="hidden md:block table__wrapper">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Name</TableHead>
                    <TableHead>Type</TableHead>
                    <TableHead>Client</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead>Delivery</TableHead>
                    <TableHead>Lead</TableHead>
                    <TableHead>Deadline</TableHead>
                    <TableHead>Value</TableHead>
                    <TableHead>Progress</TableHead>
                    <TableHead class="actions">Actions</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow
                    v-for="project in projects.data"
                    :key="project.id"
                    :class="!project.is_active ? 'opacity-60' : ''"
                >
                    <TableCell>
                        <Link
                            :href="projectRoutes.show(project.uuid).url"
                            class="font-medium text-indigo-600 dark:text-indigo-200 hover:underline"
                        >
                            {{ project.name }}
                        </Link>
                        <span
                            v-if="!project.is_active"
                            class="ml-2 text-xs bg-gray-200 text-gray-700 px-1.5 py-0.5 rounded"
                        >
                            Archived
                        </span>
                    </TableCell>
                    <TableCell>
                        <span
                            class="text-xs px-2 py-0.5 rounded"
                            :class="projectTypeBadge(project.project_type)"
                        >
                            {{ project.project_type_label }}
                        </span>
                    </TableCell>
                    <TableCell>
                        <span v-if="project.company">{{ project.company.name }}</span>
                        <span v-else class="text-muted-foreground">—</span>
                    </TableCell>
                    <TableCell>
                        <span
                            class="text-xs px-2 py-0.5 rounded"
                            :class="projectStatusBadge(project.status)"
                        >
                            {{ project.status_label }}
                        </span>
                    </TableCell>
                    <TableCell>
                        <span
                            v-if="project.delivery_status"
                            class="text-xs px-2 py-0.5 rounded"
                            :class="deliveryStatusBadge(project.delivery_status)"
                        >
                            {{ project.delivery_status_label }}
                        </span>
                        <span v-else class="text-muted-foreground">—</span>
                    </TableCell>
                    <TableCell>{{ project.lead?.name ?? '—' }}</TableCell>
                    <TableCell :class="project.is_overdue ? 'text-red-600 font-medium' : ''">
                        {{ formatDate(project.deadline) }}
                    </TableCell>
                    <TableCell class="whitespace-nowrap">
                        {{ formatMoney(project.project_value, project.currency) }}
                    </TableCell>
                    <TableCell class="text-xs text-muted-foreground">
                        <div v-if="project.milestones_count !== undefined">
                            {{ project.milestones_count }} milestone(s)
                        </div>
                        <div v-if="project.tasks_count !== undefined">
                            {{ project.tasks_count }} task(s)
                        </div>
                    </TableCell>
                    <TableCell class="actions">
                        <div class="actions-buttons">
                            <Link
                                :href="projectRoutes.show(project.uuid).url"
                                class="action edit"
                                title="View"
                            >
                                <Eye />
                            </Link>
                            <Link
                                :href="projectRoutes.edit(project.uuid).url"
                                class="action edit"
                                title="Edit"
                            >
                                <Pencil />
                            </Link>
                            <button
                                type="button"
                                class="action"
                                :title="project.is_active ? 'Archive' : 'Restore'"
                                @click="toggleActive(project)"
                            >
                                <ArchiveRestore v-if="!project.is_active" />
                                <Archive v-else />
                            </button>
                            <DeleteConfirmationDialog
                                :url="projectRoutes.destroy(project.uuid).url"
                                title="Delete Project?"
                                description="This will delete the project and its milestones, tasks, and time logs."
                                confirm-text="Delete Project"
                            >
                                <template #trigger>
                                    <button class="action delete">
                                        <Trash2 />
                                    </button>
                                </template>
                            </DeleteConfirmationDialog>
                        </div>
                    </TableCell>
                </TableRow>

                <TableRow v-if="projects.data.length === 0">
                    <TableCell colspan="10" class="blank-table-row">
                        No projects found.
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </div>

    <div class="table__summary">
        <div class="results-summary">
            <p class="range">
                Showing {{ getDisplayRange.start }} to {{ getDisplayRange.end }}
                of {{ getDisplayRange.total }} projects
            </p>
            <p v-if="hasActiveFilters" class="filtered-results">Filtered results</p>
        </div>
        <Pagination :meta="projects.meta" />
    </div>
</template>