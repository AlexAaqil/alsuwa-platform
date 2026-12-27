<script setup lang="ts">
import type { CompanyOption, ProjectOptions, UserOption } from '@/types/project';

interface Props {
    form: any;
    options: ProjectOptions;
    companies: CompanyOption[];
    users: UserOption[];
    submitLabel?: string;
}

withDefaults(defineProps<Props>(), { submitLabel: 'Save' });

const emit = defineEmits<{ (e: 'submit'): void }>();
</script>

<template>
    <form @submit.prevent="emit('submit')" class="space-y-5 max-w-3xl">
        <div>
            <label class="block text-sm font-medium mb-1">Name</label>
            <input v-model="form.name" type="text" class="w-full border rounded px-3 py-2" placeholder="e.g. Nairobi Coffee — POS Rollout" />
            <div v-if="form.errors.name" class="text-red-600 text-xs mt-1">{{ form.errors.name }}</div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Description</label>
            <textarea v-model="form.description" rows="3" class="w-full border rounded px-3 py-2" />
            <div v-if="form.errors.description" class="text-red-600 text-xs mt-1">{{ form.errors.description }}</div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Type</label>
                <select v-model="form.project_type" class="w-full border rounded px-3 py-2">
                    <option v-for="t in options.project_types" :key="t.value" :value="t.value">
                        {{ t.label }}
                    </option>
                </select>
                <div v-if="form.errors.project_type" class="text-red-600 text-xs mt-1">{{ form.errors.project_type }}</div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Status</label>
                <select v-model="form.status" class="w-full border rounded px-3 py-2">
                    <option v-for="s in options.statuses" :key="s.value" :value="s.value">
                        {{ s.label }}
                    </option>
                </select>
                <div v-if="form.errors.status" class="text-red-600 text-xs mt-1">{{ form.errors.status }}</div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Delivery status</label>
                <select v-model="form.delivery_status" class="w-full border rounded px-3 py-2">
                    <option :value="null">— Not set —</option>
                    <option v-for="s in options.delivery_statuses" :key="s.value" :value="s.value">
                        {{ s.label }}
                    </option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div v-if="form.project_type !== 'internal'">
                <label class="block text-sm font-medium mb-1">Client</label>
                <select v-model="form.company_id" class="w-full border rounded px-3 py-2">
                    <option :value="null">— No client —</option>
                    <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <div v-if="form.errors.company_id" class="text-red-600 text-xs mt-1">{{ form.errors.company_id }}</div>
                <p v-if="form.project_type === 'pitch'" class="text-xs text-muted-foreground mt-1">
                    Optional — leave empty if the pitch is for a company not yet in the system.
                </p>
            </div>
            <div v-else>
                <label class="block text-sm font-medium mb-1">Client</label>
                <div class="w-full border rounded px-3 py-2 bg-gray-50 text-muted-foreground text-sm">
                    Internal project — no client
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Project lead</label>
                <select v-model="form.lead_id" class="w-full border rounded px-3 py-2">
                    <option :value="null">— Unassigned —</option>
                    <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
                </select>
                <div v-if="form.errors.lead_id" class="text-red-600 text-xs mt-1">{{ form.errors.lead_id }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Start date</label>
                <input v-model="form.start_date" type="date" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.start_date" class="text-red-600 text-xs mt-1">{{ form.errors.start_date }}</div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Deadline</label>
                <input v-model="form.deadline" type="date" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.deadline" class="text-red-600 text-xs mt-1">{{ form.errors.deadline }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Project value</label>
                <input v-model.number="form.project_value" type="number" min="0" step="0.01" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.project_value" class="text-red-600 text-xs mt-1">{{ form.errors.project_value }}</div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Project cost</label>
                <input v-model.number="form.project_cost" type="number" min="0" step="0.01" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.project_cost" class="text-red-600 text-xs mt-1">{{ form.errors.project_cost }}</div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Currency</label>
                <input v-model="form.currency" type="text" maxlength="3" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.currency" class="text-red-600 text-xs mt-1">{{ form.errors.currency }}</div>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Notes</label>
            <textarea v-model="form.notes" rows="3" class="w-full border rounded px-3 py-2" />
            <div v-if="form.errors.notes" class="text-red-600 text-xs mt-1">{{ form.errors.notes }}</div>
        </div>

        <div class="flex flex-wrap items-center gap-6">
            <label class="flex items-center gap-2 text-sm">
                <input v-model="form.billable" type="checkbox" />
                Billable (hours logged can be billed)
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input v-model="form.is_active" type="checkbox" />
                Active
            </label>
        </div>

        <div class="flex gap-2 pt-2">
            <button
                type="submit"
                :disabled="form.processing"
                class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 disabled:opacity-50"
            >
                {{ form.processing ? 'Saving…' : submitLabel }}
            </button>
            <slot name="cancel" />
        </div>
    </form>
</template>