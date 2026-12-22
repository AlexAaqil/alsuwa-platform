<script setup lang="ts">
interface Props {
    form: any;
    submitLabel?: string;
}

withDefaults(defineProps<Props>(), { submitLabel: 'Save' });

const emit = defineEmits<{ (e: 'submit'): void }>();
</script>

<template>
    <form @submit.prevent="emit('submit')" class="space-y-5 max-w-2xl">
        <div>
            <label class="block text-sm font-medium mb-1">Name</label>
            <input
                v-model="form.name"
                type="text"
                class="w-full border rounded px-3 py-2"
                placeholder="e.g. Nairobi Coffee Co."
            />
            <div v-if="form.errors.name" class="text-red-600 text-xs mt-1">
                {{ form.errors.name }}
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Industry</label>
                <input
                    v-model="form.industry"
                    type="text"
                    class="w-full border rounded px-3 py-2"
                    placeholder="e.g. Retail"
                />
                <div v-if="form.errors.industry" class="text-red-600 text-xs mt-1">
                    {{ form.errors.industry }}
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Website</label>
                <input
                    v-model="form.website"
                    type="url"
                    class="w-full border rounded px-3 py-2"
                    placeholder="https://example.com"
                />
                <div v-if="form.errors.website" class="text-red-600 text-xs mt-1">
                    {{ form.errors.website }}
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Phone</label>
                <input
                    v-model="form.phone"
                    type="text"
                    class="w-full border rounded px-3 py-2"
                />
                <div v-if="form.errors.phone" class="text-red-600 text-xs mt-1">
                    {{ form.errors.phone }}
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Email</label>
                <input
                    v-model="form.email"
                    type="email"
                    class="w-full border rounded px-3 py-2"
                />
                <div v-if="form.errors.email" class="text-red-600 text-xs mt-1">
                    {{ form.errors.email }}
                </div>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Address</label>
            <input
                v-model="form.address"
                type="text"
                class="w-full border rounded px-3 py-2"
            />
            <div v-if="form.errors.address" class="text-red-600 text-xs mt-1">
                {{ form.errors.address }}
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">City</label>
                <input
                    v-model="form.city"
                    type="text"
                    class="w-full border rounded px-3 py-2"
                />
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Country</label>
                <input
                    v-model="form.country"
                    type="text"
                    class="w-full border rounded px-3 py-2"
                />
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Notes</label>
            <textarea
                v-model="form.notes"
                rows="3"
                class="w-full border rounded px-3 py-2"
                placeholder="Anything worth remembering about this company"
            />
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