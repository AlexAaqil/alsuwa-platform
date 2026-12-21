<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import CategoryForm from './components/CategoryForm.vue';
import catalogueCategoryRoutes from '@/routes/catalogue/categories';

interface Props {
    defaults: {
        is_active: boolean;
    };
}

const props = defineProps<Props>();

const form = useForm({
    name: '',
    description: '',
    is_active: props.defaults?.is_active ?? true,
});

function submit() {
    form.post(catalogueCategoryRoutes.store().url);
}
</script>

<template>
    <Head title="Add category" />

    <div class="p-6">
        <div class="mb-6">
            <Link
                :href="catalogueCategoryRoutes.index().url"
                class="text-sm text-indigo-600 hover:underline"
            >
                ← Back to categories
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Add category</h1>
            <p class="text-sm text-muted-foreground">
                Categories group catalogue items so Sales can filter and Finance can report on them.
            </p>
        </div>

        <div class="bg-white rounded shadow p-6">
            <CategoryForm :form="form" submit-label="Create category" @submit="submit">
                <template #cancel>
                    <Link
                        :href="catalogueCategoryRoutes.index().url"
                        class="px-4 py-2 border rounded"
                    >
                        Cancel
                    </Link>
                </template>
            </CategoryForm>
        </div>
    </div>
</template>