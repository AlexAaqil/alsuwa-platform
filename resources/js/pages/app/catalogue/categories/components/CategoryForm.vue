<script setup lang="ts">
interface Props {
    form: any;
    submitLabel?: string;
}

withDefaults(defineProps<Props>(), {
    submitLabel: 'Save',
});

const emit = defineEmits<{ (e: 'submit'): void }>();
</script>

<template>
    <form @submit.prevent="emit('submit')" class="space-y-5 max-w-xl">
        <div>
            <label class="block text-sm font-medium mb-1">Name</label>
            <input
                v-model="form.name"
                type="text"
                class="w-full border rounded px-3 py-2"
                placeholder="e.g. Web Development"
            />
            <div v-if="form.errors.name" class="text-red-600 text-xs mt-1">
                {{ form.errors.name }}
            </div>
            <p class="text-xs text-muted-foreground mt-1">
                The URL slug is generated from this name automatically.
            </p>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Description</label>
            <textarea
                v-model="form.description"
                rows="3"
                class="w-full border rounded px-3 py-2"
                placeholder="Optional — what belongs in this category?"
            />
            <div v-if="form.errors.description" class="text-red-600 text-xs mt-1">
                {{ form.errors.description }}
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