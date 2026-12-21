<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import catalogueCategoryRoutes from '@/routes/catalogue/categories';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Pencil, Trash2 } from '@lucide/vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import CatalogueNav from '../partials/CatalogueNav.vue';

interface Category {
    id: number;
    uuid: string;
    name: string;
    slug: string;
    description: string | null;
    is_active: boolean;
    products_count: number;
}

interface Props {
    categories: {
        data: Category[];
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
    };
}

const props = defineProps<Props>();

const search = ref(props.filters?.search ?? '');

function reload() {
    router.get(
        catalogueCategoryRoutes.index().url,
        { search: search.value || undefined },
        { preserveState: true, replace: true, preserveScroll: true },
    );
}

function handleSearch(value: string) {
    search.value = value;
    reload();
}

const getDisplayRange = computed(() => {
    const { current_page, per_page, total } = props.categories.meta;
    const start = total === 0 ? 0 : (current_page - 1) * per_page + 1;
    const end = Math.min(current_page * per_page, total);
    return { start, end, total };
});

const hasActiveFilters = computed(() => !!search.value);
</script>

<template>
    <Head title="Categories" />

    <CatalogueNav current-page="categories" />

    <AppPageHeader
        resourceName="Categories"
        subheading="Group catalogue items by product line or service type"
        v-model="search"
        search-placeholder="Search categories..."
        :create-url="catalogueCategoryRoutes.create().url"
        create-label="Category"
        @search="handleSearch"
    />

    <section class="table__wrapper">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Name</TableHead>
                    <TableHead>Slug</TableHead>
                    <TableHead>Items</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead class="actions">Actions</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="category in categories.data" :key="category.id">
                    <TableCell>
                        <div class="font-medium">{{ category.name }}</div>
                        <div v-if="category.description" class="text-xs text-gray-500">
                            {{ category.description }}
                        </div>
                    </TableCell>
                    <TableCell>
                        <code class="text-xs bg-gray-100 rounded px-1.5 py-0.5">
                            {{ category.slug }}
                        </code>
                    </TableCell>
                    <TableCell>
                        <span
                            class="text-xs px-2 py-0.5 rounded"
                            :class="category.products_count > 0
                                ? 'bg-indigo-100 text-indigo-800'
                                : 'bg-gray-100 text-gray-500'"
                        >
                            {{ category.products_count }}
                        </span>
                    </TableCell>
                    <TableCell>
                        <span
                            class="text-xs px-2 py-1 rounded"
                            :class="category.is_active
                                ? 'bg-green-100 text-green-800'
                                : 'bg-gray-100 text-gray-600'"
                        >
                            {{ category.is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </TableCell>
                    <TableCell class="actions">
                        <div class="actions-wrapper">
                            <Link
                                :href="catalogueCategoryRoutes.edit(category.uuid).url"
                                class="text-indigo-600 hover:underline mr-3"
                            >
                                <Pencil />
                            </Link>

                            <span class="divider">|</span>

                            <DeleteConfirmationDialog
                                :url="catalogueCategoryRoutes.destroy(category.uuid).url"
                                title="Delete Category?"
                                :description="category.products_count > 0
                                    ? `This category is used by ${category.products_count} item(s). Deleting it will remove those links.`
                                    : 'This category will be deleted permanently!'"
                                confirm-text="Delete Category"
                            >
                                <template #trigger>
                                    <button class="action delete p-2">
                                        <Trash2 />
                                    </button>
                                </template>
                            </DeleteConfirmationDialog>
                        </div>
                    </TableCell>
                </TableRow>

                <TableRow v-if="categories.data.length === 0">
                    <TableCell colspan="5" class="px-4 py-8 text-center text-gray-500">
                        No categories yet.
                        <Link
                            :href="catalogueCategoryRoutes.create().url"
                            class="text-indigo-600 hover:underline ml-1"
                        >
                            Add the first one.
                        </Link>
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </section>

    <div class="table__summary">
        <div class="results-summary">
            <p class="range">
                Showing {{ getDisplayRange.start }} to {{ getDisplayRange.end }}
                of {{ getDisplayRange.total }} categories
            </p>
            <p v-if="hasActiveFilters" class="filtered-results">
                Filtered results
            </p>
        </div>

        <Pagination :meta="categories.meta" />
    </div>
</template>