<script setup lang="ts">
interface Props {
    form: any;
    companies: { id: number; uuid: string; name: string }[];
    submitLabel?: string;
}

withDefaults(defineProps<Props>(), { submitLabel: 'Save' });

const emit = defineEmits<{ (e: 'submit'): void }>();
</script>

<template>
    <form @submit.prevent="emit('submit')" class="space-y-5 max-w-xl">
        <div>
            <label class="block text-sm font-medium mb-1">Company</label>
            <select v-model="form.company_id" class="w-full border rounded px-3 py-2">
                <option :value="null">— No company —</option>
                <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <div v-if="form.errors.company_id" class="text-red-600 text-xs mt-1">
                {{ form.errors.company_id }}
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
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

        <div class="grid grid-cols-3 gap-4">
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
            <div>
                <label class="block text-sm font-medium mb-1">Mobile</label>
                <input v-model="form.mobile" type="text" class="w-full border rounded px-3 py-2" placeholder="Personal mobile" />
                <div v-if="form.errors.mobile" class="text-red-600 text-xs mt-1">
                    {{ form.errors.mobile }}
                </div>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Position / role</label>
            <input
                v-model="form.position"
                type="text"
                class="w-full border rounded px-3 py-2"
                placeholder="e.g. PA, Secretary, Accounts"
            />
            <div v-if="form.errors.position" class="text-red-600 text-xs mt-1">
                {{ form.errors.position }}
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input v-model="form.is_primary" type="checkbox" />
            Primary contact for this company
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