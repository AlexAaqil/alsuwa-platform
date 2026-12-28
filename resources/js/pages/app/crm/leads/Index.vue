<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import leadRoutes from '@/routes/crm/leads';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Pencil, Trash2, Eye } from '@lucide/vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import type { Lead, LeadOptions, LeadStage, LeadSource } from '@/types/crm';
import CrmBreadcrumbs from '../components/CrmBreadcrumbs.vue';

interface Props {
    leads: {
        data: Lead[];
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
        stage?: string;
        source?: string;
        owner?: number | string;
    };
    options: LeadOptions;
}

const props = defineProps<Props>();

const search = ref(props.filters?.search ?? '');
const stage = ref<LeadStage | ''>((props.filters?.stage as LeadStage) ?? '');
const source = ref<LeadSource | ''>((props.filters?.source as LeadSource) ?? '');
const owner = ref<number | ''>(props.filters?.owner ? Number(props.filters.owner) : '');

function reload() {
    router.get(
        leadRoutes.index().url,
        {
            search: search.value || undefined,
            stage: stage.value || undefined,
            source: source.value || undefined,
            owner: owner.value || undefined,
        },
        { preserveState: true, replace: true, preserveScroll: true },
    );
}

function handleSearch(value: string) {
    search.value = value;
    reload();
}

watch([stage, source, owner], reload);

function clearFilters() {
    search.value = '';
    stage.value = '';
    source.value = '';
    owner.value = '';
    reload();
}

const hasActiveFilters = computed(
    () => !!search.value || !!stage.value || !!source.value || !!owner.value,
);

const getDisplayRange = computed(() => {
    const { current_page, per_page, total } = props.leads.meta;
    const start = total === 0 ? 0 : (current_page - 1) * per_page + 1;
    const end = Math.min(current_page * per_page, total);
    return { start, end, total };
});

function stageBadgeClass(stage: LeadStage): string {
    switch (stage) {
        case 'lead': return 'bg-gray-100 text-gray-800';
        case 'qualified': return 'bg-blue-100 text-blue-800';
        case 'proposal': return 'bg-indigo-100 text-indigo-800';
        case 'negotiation': return 'bg-amber-100 text-amber-800';
        case 'customer': return 'bg-green-100 text-green-800';
        case 'lost': return 'bg-red-100 text-red-800';
    }
}

function formatMoney(amount: string | null, currency: string): string {
    if (!amount) return '—';
    return `${currency} ${Number(amount).toLocaleString()}`;
}
</script>

<template>
    <Head title="Leads" />

    <CrmBreadcrumbs current-page="contacts" />

    <AppPageHeader
        resourceName="Leads"
        subheading="Prospects moving through the pipeline"
        v-model="search"
        search-placeholder="Search name, company, email, phone..."
        :create-url="leadRoutes.create().url"
        create-label="Lead"
        @search="handleSearch"
    />

    <div class="filters mb-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        <select v-model="stage" class="px-3 py-2 border rounded text-sm">
            <option value="">All stages</option>
            <option v-for="s in options.stages" :key="s.value" :value="s.value">
                {{ s.label }}
            </option>
        </select>

        <select v-model="source" class="px-3 py-2 border rounded text-sm">
            <option value="">All sources</option>
            <option v-for="s in options.sources" :key="s.value" :value="s.value">
                {{ s.label }}
            </option>
        </select>

        <button
            v-if="hasActiveFilters"
            type="button"
            class="md:col-start-4 justify-self-end text-sm text-indigo-600 hover:underline"
            @click="clearFilters"
        >
            Clear filters
        </button>
    </div>

    <!-- Mobile cards -->
    <div class="md:hidden space-y-3">
        <div
            v-for="lead in leads.data"
            :key="lead.id"
            class="border border-border rounded-lg p-4 bg-card shadow-sm"
        >
            <div class="flex items-start justify-between mb-3">
                <div>
                    <Link
                        :href="leadRoutes.show(lead.uuid).url"
                        class="font-semibold text-base text-indigo-600 hover:underline"
                    >
                        {{ lead.full_name }}
                    </Link>
                    <p v-if="lead.company_name || lead.company" class="text-xs text-muted-foreground">
                        {{ lead.company?.name ?? lead.company_name }}
                    </p>
                </div>
                <span
                    class="text-xs px-2 py-1 rounded shrink-0"
                    :class="stageBadgeClass(lead.pipeline_stage)"
                >
                    {{ lead.pipeline_stage_label }}
                </span>
            </div>

            <dl class="space-y-1 text-sm mb-3">
                <div v-if="lead.email" class="flex gap-2">
                    <dt class="text-muted-foreground w-20">Email</dt>
                    <dd class="truncate">{{ lead.email }}</dd>
                </div>
                <div v-if="lead.phone || lead.mobile" class="flex gap-2">
                    <dt class="text-muted-foreground w-20">Phone</dt>
                    <dd>{{ lead.phone || lead.mobile }}</dd>
                </div>
                <div v-if="lead.estimated_value" class="flex gap-2">
                    <dt class="text-muted-foreground w-20">Value</dt>
                    <dd class="font-medium">{{ formatMoney(lead.estimated_value, lead.currency) }}</dd>
                </div>
                <div v-if="lead.source_label" class="flex gap-2">
                    <dt class="text-muted-foreground w-20">Source</dt>
                    <dd>{{ lead.source_label }}</dd>
                </div>
                <div v-if="lead.owner" class="flex gap-2">
                    <dt class="text-muted-foreground w-20">Owner</dt>
                    <dd>{{ lead.owner.name }}</dd>
                </div>
            </dl>

            <div class="flex items-center gap-2 pt-3 border-t border-border">
                <Link
                    :href="leadRoutes.show(lead.uuid).url"
                    class="text-xs text-indigo-600 hover:underline flex items-center gap-1"
                >
                    <Eye class="w-3 h-3" /> View
                </Link>
                <Link
                    v-if="!lead.is_terminal"
                    :href="leadRoutes.edit(lead.uuid).url"
                    class="text-xs text-indigo-600 hover:underline flex items-center gap-1"
                >
                    <Pencil class="w-3 h-3" /> Edit
                </Link>
                <DeleteConfirmationDialog
                    :url="leadRoutes.destroy(lead.uuid).url"
                    title="Delete Lead?"
                    description="This lead will be deleted permanently!"
                    confirm-text="Delete Lead"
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
            v-if="leads.data.length === 0"
            class="border border-border rounded-lg p-8 text-center text-muted-foreground"
        >
            No leads found.
        </div>
    </div>

    <!-- Desktop table -->
    <div class="hidden md:block table-wrapper">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Name</TableHead>
                    <TableHead>Company</TableHead>
                    <TableHead>Stage</TableHead>
                    <TableHead>Source</TableHead>
                    <TableHead>Value</TableHead>
                    <TableHead>Owner</TableHead>
                    <TableHead>Contact</TableHead>
                    <TableHead class="actions">Actions</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow
                    v-for="lead in leads.data"
                    :key="lead.id"
                    :class="lead.is_terminal ? 'opacity-70' : ''"
                >
                    <TableCell>
                        <Link
                            :href="leadRoutes.show(lead.uuid).url"
                            class="font-medium text-indigo-600 hover:underline"
                        >
                            {{ lead.full_name }}
                        </Link>
                        <div v-if="lead.position" class="text-xs text-muted-foreground">
                            {{ lead.position }}
                        </div>
                    </TableCell>
                    <TableCell>
                        <span v-if="lead.company?.name">{{ lead.company.name }}</span>
                        <span v-else-if="lead.company_name">{{ lead.company_name }}</span>
                        <span v-else class="text-gray-400">—</span>
                    </TableCell>
                    <TableCell>
                        <span
                            class="text-xs px-2 py-1 rounded"
                            :class="stageBadgeClass(lead.pipeline_stage)"
                        >
                            {{ lead.pipeline_stage_label }}
                        </span>
                    </TableCell>
                    <TableCell>{{ lead.source_label }}</TableCell>
                    <TableCell class="whitespace-nowrap">
                        {{ formatMoney(lead.estimated_value, lead.currency) }}
                    </TableCell>
                    <TableCell>{{ lead.owner?.name ?? '—' }}</TableCell>
                    <TableCell>
                        <div class="text-xs">
                            <div v-if="lead.email" class="truncate">{{ lead.email }}</div>
                            <div v-if="lead.phone" class="text-muted-foreground">{{ lead.phone }}</div>
                        </div>
                        <span v-if="!lead.email && !lead.phone" class="text-gray-400">—</span>
                    </TableCell>
                    <TableCell class="actions">
                        <div class="actions-wrapper">
                            <Link
                                :href="leadRoutes.show(lead.uuid).url"
                                class="action edit"
                                title="View"
                            >
                                <Eye />
                            </Link>
                            <Link
                                v-if="!lead.is_terminal"
                                :href="leadRoutes.edit(lead.uuid).url"
                                class="action edit"
                                title="Edit"
                            >
                                <Pencil />
                            </Link>
                            <span class="divider">|</span>
                            <DeleteConfirmationDialog
                                :url="leadRoutes.destroy(lead.uuid).url"
                                title="Delete Lead?"
                                description="This lead will be deleted permanently!"
                                confirm-text="Delete Lead"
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

                <TableRow v-if="leads.data.length === 0">
                    <TableCell colspan="8" class="blank-table-row">
                        No leads found.
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </div>

    <div class="table__summary">
        <div class="results-summary">
            <p class="range">
                Showing {{ getDisplayRange.start }} to {{ getDisplayRange.end }}
                of {{ getDisplayRange.total }} leads
            </p>
            <p v-if="hasActiveFilters" class="filtered-results">Filtered results</p>
        </div>
        <Pagination :meta="leads.meta" />
    </div>
</template>