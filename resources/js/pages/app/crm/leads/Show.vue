<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import leadRoutes from '@/routes/crm/leads';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import { Pencil, Trash2, Trophy, X, RotateCcw } from '@lucide/vue';
import type { LeadOptions } from '@/types/crm';

interface ShowLead {
    id: number;
    uuid: string;
    first_name: string;
    last_name: string | null;
    full_name: string;
    email: string | null;
    phone: string | null;
    mobile: string | null;
    position: string | null;
    company_name: string | null;
    pipeline_stage: string;
    pipeline_stage_label: string;
    pipeline_stage_color: string;
    source: string;
    source_label: string;
    estimated_value: string | null;
    currency: string;
    notes: string | null;
    lost_reason: string | null;
    is_active: boolean;
    is_terminal: boolean;
    created_at: string | null;
    owner: { id: number; name: string } | null;
    company: { id: number; uuid: string; name: string } | null;
}

const props = defineProps<{
    lead: ShowLead;
    options: LeadOptions;
    companies: { id: number; uuid: string; name: string }[];
}>();

const showWinModal = ref(false);
const showLoseModal = ref(false);

const winForm = ref({
    company_mode: 'existing' as 'existing' | 'new',
    company_id: '' as number | '',
    company_name: '',
});

const loseForm = ref({
    lost_reason: '',
});

function stageBadgeClass(stage: string): string {
    switch (stage) {
        case 'lead': return 'bg-gray-100 text-gray-800';
        case 'qualified': return 'bg-blue-100 text-blue-800';
        case 'proposal': return 'bg-indigo-100 text-indigo-800';
        case 'negotiation': return 'bg-amber-100 text-amber-800';
        case 'customer': return 'bg-green-100 text-green-800';
        case 'lost': return 'bg-red-100 text-red-800';
        default: return 'bg-gray-100 text-gray-800';
    }
}

function formatMoney(amount: string | null, currency: string): string {
    if (!amount) return '—';
    return `${currency} ${Number(amount).toLocaleString()}`;
}

function updateStage(newStage: string) {
    router.patch(
        leadRoutes.updateStage(props.lead.uuid).url,
        { stage: newStage },
        { preserveScroll: true },
    );
}

function submitWin() {
    router.post(
        leadRoutes.win(props.lead.uuid).url,
        {
            company_mode: winForm.value.company_mode,
            company_id: winForm.value.company_mode === 'existing' ? winForm.value.company_id : null,
            company_name: winForm.value.company_mode === 'new' ? winForm.value.company_name : null,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                showWinModal.value = false;
            },
        },
    );
}

function submitLose() {
    router.post(
        leadRoutes.lose(props.lead.uuid).url,
        { lost_reason: loseForm.value.lost_reason },
        {
            preserveScroll: true,
            onSuccess: () => {
                showLoseModal.value = false;
            },
        },
    );
}

function reopen() {
    if (confirm('Reopen this lead? It will move back to "Qualified".')) {
        router.post(leadRoutes.reopen(props.lead.uuid).url, {}, { preserveScroll: true });
    }
}

const activeStages = computed(() => props.options.active_stages);
</script>

<template>
    <Head :title="lead.full_name" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="leadRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to leads
            </Link>

            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mt-2">
                <div>
                    <div class="flex items-center gap-3">
                        <h1 class="text-2xl font-semibold">{{ lead.full_name }}</h1>
                        <span
                            class="text-xs px-2 py-1 rounded"
                            :class="stageBadgeClass(lead.pipeline_stage)"
                        >
                            {{ lead.pipeline_stage_label }}
                        </span>
                    </div>
                    <p v-if="lead.company_name || lead.company" class="text-sm text-gray-600 mt-1">
                        {{ lead.company?.name ?? lead.company_name }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link
                        v-if="!lead.is_terminal"
                        :href="leadRoutes.edit(lead.uuid).url"
                        class="px-4 py-2 border rounded hover:bg-gray-50 flex items-center gap-1"
                    >
                        <Pencil class="w-4 h-4" /> Edit
                    </Link>
                    <DeleteConfirmationDialog
                        :url="leadRoutes.destroy(lead.uuid).url"
                        title="Delete Lead?"
                        description="This lead will be deleted permanently!"
                        confirm-text="Delete Lead"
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

        <!-- Stage flow (active leads only) -->
        <div v-if="!lead.is_terminal" class="mb-8">
            <div class="bg-white rounded shadow p-5">
                <h2 class="font-semibold mb-3">Pipeline stage</h2>
                <div class="flex flex-wrap gap-2 mb-4">
                    <button
                        v-for="s in activeStages"
                        :key="s.value"
                        type="button"
                        @click="updateStage(s.value)"
                        :disabled="s.value === lead.pipeline_stage"
                        class="px-3 py-1.5 text-sm rounded border transition"
                        :class="s.value === lead.pipeline_stage
                            ? 'bg-indigo-600 text-white border-indigo-600 cursor-default'
                            : 'bg-white hover:bg-gray-50'"
                    >
                        {{ s.label }}
                    </button>
                </div>

                <div class="flex flex-wrap gap-2 pt-4 border-t">
                    <button
                        type="button"
                        @click="showWinModal = true"
                        class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 flex items-center gap-1"
                    >
                        <Trophy class="w-4 h-4" /> Mark as Won
                    </button>
                    <button
                        type="button"
                        @click="showLoseModal = true"
                        class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 flex items-center gap-1"
                    >
                        <X class="w-4 h-4" /> Mark as Lost
                    </button>
                </div>
            </div>
        </div>

        <!-- Terminal state banner -->
        <div
            v-else
            class="mb-8 rounded shadow p-5"
            :class="lead.pipeline_stage === 'customer' ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200'"
        >
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p
                        class="font-semibold"
                        :class="lead.pipeline_stage === 'customer' ? 'text-green-900' : 'text-red-900'"
                    >
                        {{ lead.pipeline_stage === 'customer' ? 'Won' : 'Lost' }}
                    </p>
                    <p
                        v-if="lead.pipeline_stage === 'lost' && lead.lost_reason"
                        class="text-sm mt-1"
                        :class="lead.pipeline_stage === 'lost' ? 'text-red-700' : ''"
                    >
                        Reason: {{ lead.lost_reason }}
                    </p>
                    <p
                        v-if="lead.company"
                        class="text-sm mt-1"
                        :class="lead.pipeline_stage === 'customer' ? 'text-green-700' : ''"
                    >
                        Linked company:
                        <Link
                            :href="`/crm/companies/${lead.company.uuid}`"
                            class="underline"
                        >
                            {{ lead.company.name }}
                        </Link>
                    </p>
                </div>
                <button
                    type="button"
                    @click="reopen"
                    class="px-4 py-2 bg-white border rounded hover:bg-gray-50 flex items-center gap-1"
                >
                    <RotateCcw class="w-4 h-4" /> Reopen
                </button>
            </div>
        </div>

        <!-- Details -->
        <div class="grid md:grid-cols-2 gap-6 mb-8">
            <div class="bg-white rounded shadow p-5">
                <h2 class="font-semibold mb-3">Contact details</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex gap-2"><dt class="text-gray-500 w-24">Position</dt><dd>{{ lead.position || '—' }}</dd></div>
                    <div class="flex gap-2"><dt class="text-gray-500 w-24">Email</dt><dd>{{ lead.email || '—' }}</dd></div>
                    <div class="flex gap-2"><dt class="text-gray-500 w-24">Phone</dt><dd>{{ lead.phone || '—' }}</dd></div>
                    <div class="flex gap-2"><dt class="text-gray-500 w-24">Mobile</dt><dd>{{ lead.mobile || '—' }}</dd></div>
                </dl>
            </div>

            <div class="bg-white rounded shadow p-5">
                <h2 class="font-semibold mb-3">Opportunity</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex gap-2"><dt class="text-gray-500 w-24">Value</dt>
                        <dd class="font-medium">{{ formatMoney(lead.estimated_value, lead.currency) }}</dd>
                    </div>
                    <div class="flex gap-2"><dt class="text-gray-500 w-24">Source</dt><dd>{{ lead.source_label }}</dd></div>
                    <div class="flex gap-2"><dt class="text-gray-500 w-24">Owner</dt><dd>{{ lead.owner?.name ?? 'Unassigned' }}</dd></div>
                    <div class="flex gap-2"><dt class="text-gray-500 w-24">Status</dt>
                        <dd>{{ lead.is_active ? 'Active' : 'Archived' }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="bg-white rounded shadow p-5">
            <h2 class="font-semibold mb-3">Notes</h2>
            <p class="text-sm whitespace-pre-line text-gray-700">
                {{ lead.notes || 'No notes yet.' }}
            </p>
        </div>

        <!-- Win modal -->
        <div
            v-if="showWinModal"
            class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4"
            @click.self="showWinModal = false"
        >
            <div class="bg-white rounded shadow-lg w-full max-w-md p-6">
                <h2 class="text-lg font-semibold mb-4">Mark lead as won</h2>
                <p class="text-sm text-gray-600 mb-4">
                    Link this lead to a company. This is the final stage — the lead becomes a client.
                </p>

                <div class="space-y-3">
                    <label class="flex items-center gap-2 text-sm">
                        <input type="radio" value="existing" v-model="winForm.company_mode" />
                        Link to an existing company
                    </label>
                    <select
                        v-if="winForm.company_mode === 'existing'"
                        v-model="winForm.company_id"
                        class="w-full border rounded px-3 py-2"
                    >
                        <option value="">— Pick a company —</option>
                        <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>

                    <label class="flex items-center gap-2 text-sm">
                        <input type="radio" value="new" v-model="winForm.company_mode" />
                        Create a new company
                    </label>
                    <input
                        v-if="winForm.company_mode === 'new'"
                        v-model="winForm.company_name"
                        type="text"
                        class="w-full border rounded px-3 py-2"
                        placeholder="Company name"
                    />
                </div>

                <div class="flex justify-end gap-2 mt-6">
                    <button
                        type="button"
                        @click="showWinModal = false"
                        class="px-4 py-2 border rounded"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="submitWin"
                        class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700"
                    >
                        Mark as Won
                    </button>
                </div>
            </div>
        </div>

        <!-- Lose modal -->
        <div
            v-if="showLoseModal"
            class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4"
            @click.self="showLoseModal = false"
        >
            <div class="bg-white rounded shadow-lg w-full max-w-md p-6">
                <h2 class="text-lg font-semibold mb-4">Mark lead as lost</h2>
                <p class="text-sm text-gray-600 mb-4">
                    Record why we lost this opportunity. This is final unless you reopen it later.
                </p>
                <textarea
                    v-model="loseForm.lost_reason"
                    rows="3"
                    class="w-full border rounded px-3 py-2"
                    placeholder="e.g. Chose a cheaper vendor."
                />

                <div class="flex justify-end gap-2 mt-6">
                    <button
                        type="button"
                        @click="showLoseModal = false"
                        class="px-4 py-2 border rounded"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="submitLose"
                        class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700"
                    >
                        Mark as Lost
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>