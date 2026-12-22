<script setup lang="ts">
import type { LeadOptions, UserOption } from '@/types/crm';

interface Props {
    form: any;
    options: LeadOptions;
    users: UserOption[];
    showStage?: boolean;
    submitLabel?: string;
}

withDefaults(defineProps<Props>(), {
    showStage: true,
    submitLabel: 'Save',
});

const emit = defineEmits<{ (e: 'submit'): void }>();
</script>

<template>
    <form @submit.prevent="emit('submit')" class="space-y-5 max-w-2xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">First name</label>
                <input v-model="form.first_name" type="text" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.first_name" class="text-red-600 text-xs mt-1">
                    {{ form.errors.first_name }}
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Last name</label>
                <input v-model="form.last_name" type="text" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.last_name" class="text-red-600 text-xs mt-1">
                    {{ form.errors.last_name }}
                </div>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Position / role</label>
            <input v-model="form.position" type="text" class="w-full border rounded px-3 py-2" placeholder="e.g. Managing Director" />
            <div v-if="form.errors.position" class="text-red-600 text-xs mt-1">
                {{ form.errors.position }}
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Email</label>
                <input v-model="form.email" type="email" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.email" class="text-red-600 text-xs mt-1">
                    {{ form.errors.email }}
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Phone</label>
                <input v-model="form.phone" type="text" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.phone" class="text-red-600 text-xs mt-1">
                    {{ form.errors.phone }}
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Mobile</label>
                <input v-model="form.mobile" type="text" class="w-full border rounded px-3 py-2" />
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Company name</label>
                <input v-model="form.company_name" type="text" class="w-full border rounded px-3 py-2" placeholder="e.g. Savannah Retail" />
                <div v-if="form.errors.company_name" class="text-red-600 text-xs mt-1">
                    {{ form.errors.company_name }}
                </div>
            </div>
        </div>

        <div v-if="showStage" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Initial stage</label>
                <select v-model="form.pipeline_stage" class="w-full border rounded px-3 py-2">
                    <option v-for="s in options.active_stages" :key="s.value" :value="s.value">
                        {{ s.label }}
                    </option>
                </select>
                <div v-if="form.errors.pipeline_stage" class="text-red-600 text-xs mt-1">
                    {{ form.errors.pipeline_stage }}
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Source</label>
                <select v-model="form.source" class="w-full border rounded px-3 py-2">
                    <option v-for="s in options.sources" :key="s.value" :value="s.value">
                        {{ s.label }}
                    </option>
                </select>
                <div v-if="form.errors.source" class="text-red-600 text-xs mt-1">
                    {{ form.errors.source }}
                </div>
            </div>
        </div>

        <div v-else>
            <label class="block text-sm font-medium mb-1">Source</label>
            <select v-model="form.source" class="w-full border rounded px-3 py-2">
                <option v-for="s in options.sources" :key="s.value" :value="s.value">
                    {{ s.label }}
                </option>
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Estimated value</label>
                <input v-model.number="form.estimated_value" type="number" min="0" step="0.01" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.estimated_value" class="text-red-600 text-xs mt-1">
                    {{ form.errors.estimated_value }}
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Currency</label>
                <input v-model="form.currency" type="text" maxlength="3" class="w-full border rounded px-3 py-2" />
                <div v-if="form.errors.currency" class="text-red-600 text-xs mt-1">
                    {{ form.errors.currency }}
                </div>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Owner</label>
            <select v-model="form.owner_id" class="w-full border rounded px-3 py-2">
                <option :value="null">— Unassigned —</option>
                <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
            </select>
            <div v-if="form.errors.owner_id" class="text-red-600 text-xs mt-1">
                {{ form.errors.owner_id }}
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Notes</label>
            <textarea v-model="form.notes" rows="3" class="w-full border rounded px-3 py-2" />
            <div v-if="form.errors.notes" class="text-red-600 text-xs mt-1">
                {{ form.errors.notes }}
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input v-model="form.is_active" type="checkbox" />
            Active
        </label>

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