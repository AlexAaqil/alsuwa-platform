<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import CategoryForm from './components/CategoryForm.vue';
import catalogueCategoryRoutes from '@/routes/catalogue/categories';

interface Props {
    category: {
        id: number;
        uuid: string;
        name: string;
        slug: string;
        description: string | null;
        is_active: boolean;
    };
}

const props = defineProps<Props>();

const form = useForm({
    name: props.category.name,
    description: props.category.description ?? '',
    is_active: props.category.is_active,
});

function submit() {
    form.put(catalogueCategoryRoutes.update(props.category.uuid).url);
}
</script>

<template>
    <Head :title="`Edit ${category.name}`" />

    <div class="p-6">
        <div class="mb-6">
            <Link
                :href="catalogueCategoryRoutes.index().url"
                class="text-sm text-indigo-600 hover:underline"
            >
                ← Back to categories
            </Link>
            <h1 class="text-2xl font-semibold mt-2">Edit “{{ category.name }}”</h1>
            <p class="text-sm text-muted-foreground">
                Slug:
                <code class="text-xs bg-gray-100 rounded px-1.5 py-0.5">{{ category.slug }}</code>
                — changes to the name do not change the slug.
            </p>
        </div>

        <div class="bg-white rounded shadow p-6">
            <CategoryForm :form="form" submit-label="Save changes" @submit="submit">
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