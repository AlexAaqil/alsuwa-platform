<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import catalogueRoutes from '@/routes/catalogue';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import Pagination from '@/components/custom/Pagination.vue';
import { Pencil, Trash2, Loader2, AlertCircle } from '@lucide/vue';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import type {Product} from '@/types/product';
import CatalogueNav from './partials/CatalogueNav.vue';

interface CategoryOption {
    id: number;
    uuid: string;
    name: string;
}

interface Props {
    products: {
        data: Product[];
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
        category?: string;
    },
    categories: CategoryOption[],
}

const props = defineProps<Props>()

const search = ref(props.filters?.search ?? '');
const categoryFilter = ref<string | number>(props.filters?.category ?? '');
/**
 * Single source of truth for the list query.
 * Every filter change (search or category) goes through here so
 * neither param is ever dropped by the other's update.
 */
function reload() {
    router.get(
        catalogueRoutes.index().url,
        {
            search: search.value || undefined,
            category: categoryFilter.value || undefined,
        },
        {
            preserveState: true,
            replace: true,
            preserveScroll: true,
        },
    );
}
// Search — debounced by AppPageHeader, so no extra debounce here.
function handleSearch(value: string) {
    search.value = value;
    reload();
}
// Category — immediate, no debounce needed for a select.
watch(categoryFilter, reload);
function clearFilters() {
    search.value = '';
    categoryFilter.value = '';
    reload();
}

function toggleActive(item: Product) {
  router.patch(catalogueRoutes.toggleActive(item.uuid).url, {}, {
    preserveScroll: true,
  });
}

const getDisplayRange = computed(() => {
    const { current_page, per_page, total } = props.products.meta;
    const start = (current_page - 1) * per_page + 1;
    const end = Math.min(current_page * per_page, total);

    return { start, end, total };
});
const hasActiveFilters = computed(
    () => !!search.value || !!categoryFilter.value,
);
</script>

<template>
  <Head title="Catalogue" />
  
  <CatalogueNav current-page="catalogue" />

  <AppPageHeader
        resourceName="Catalogue"
        subheading="List of products and services"
        v-model="search"
        search-placeholder="Search by name..."
        :create-url="catalogueRoutes.create().url"
        create-label="Item"
        @search="handleSearch"
    />

    <section class="filters mb-4 flex flex-wrap items-center gap-3">
        <select
            v-model="categoryFilter"
            class="px-3 py-2 border rounded text-sm"
        >
            <option value="">All categories</option>
            <option v-for="category in categories" :key="category.id" :value="category.id">
                {{ category.name }}
            </option>
        </select>

        <button
            v-if="hasActiveFilters"
            type="button"
            class="text-sm text-indigo-600 hover:underline"
            @click="clearFilters"
        >
            Clear filters
        </button>
    </section>

    <section class="table__wrapper">
      <Table>
        <TableHeader>
          <TableRow>
            <TableHead>Name</TableHead>
            <TableHead>Categories</TableHead>
            <TableHead>Type</TableHead>
            <TableHead>Billing</TableHead>
            <TableHead>Pricing</TableHead>
            <TableHead>Unit price</TableHead>
            <TableHead>Status</TableHead>
            <TableHead class="actions">Actions</TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          <TableRow v-for="item in products.data" :key="item.id">
            <TableCell>
              <div class="font-medium">{{ item.name }}</div>
              <div v-if="item.sku" class="text-xs text-gray-500">{{ item.sku }}</div>
            </TableCell>
            <TableCell>
                <span
                    v-for="category in item.categories"
                    :key="category.id"
                    class="inline-block text-xs bg-gray-100 rounded px-2 py-0.5 mr-1 mb-1"
                >
                    {{ category.name }}
                </span>
            </TableCell>
            <TableCell>{{ item.type_label }}</TableCell>
            <TableCell>{{ item.billing_frequency_label }}</TableCell>
            <TableCell>{{ item.pricing_mode_label }}</TableCell>
            <TableCell>
              <span v-if="item.unit_price !== null">
                {{ item.currency }} {{ Number(item.unit_price).toLocaleString() }}
              </span>
              <span v-else class="text-gray-400">—</span>
            </TableCell>
            <TableCell>
              <button
                @click="toggleActive(item)"
                class="text-xs px-2 py-1 rounded"
                :class="item.is_active
                  ? 'bg-green-100 text-green-800'
                  : 'bg-gray-100 text-gray-600'"
              >
                {{ item.is_active ? 'Active' : 'Inactive' }}
              </button>
            </TableCell>
            <TableCell class="actions">
              <div class="actions-wrapper">
                <Link
                    :href="catalogueRoutes.edit(item.uuid).url"
                    class="text-indigo-600 hover:underline mr-3"
                >
                    <Pencil />
                </Link>

                <span class="divider">|</span>

                <DeleteConfirmationDialog
                        :url="catalogueRoutes.destroy(item.uuid).url"
                        title="Delete Catalogue Item?"
                        description="This catalogue item will be deleted permanently!"
                        confirm-text="Delete Catalogue Item"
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
          <TableRow v-if="products.data.length === 0">
            <TableCell colspan="8" class="px-4 py-8 text-center text-gray-500">
              No catalogue items yet.
              <Link :href="catalogueRoutes.create().url" class="text-indigo-600 hover:underline ml-1">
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
                of {{ getDisplayRange.total }} products
            </p>
            <p v-if="hasActiveFilters" class="filtered-results">
                Filtered results
            </p>
        </div>

        <Pagination :meta="products.meta" />
    </div>
</template>