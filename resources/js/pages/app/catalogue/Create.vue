<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import ProductForm from './components/ProductForm.vue';
import catalogueRoutes from '@/routes/catalogue';

const props = defineProps({
  options: Object,
  defaults: Object,
  categories: { type: Array, default: () => [] },
})

const form = useForm({
  name: '',
  sku: '',
  description: '',
  type: props.defaults?.type ?? 'service',
  billing_frequency: props.defaults?.billing_frequency ?? 'one_off',
  pricing_mode: props.defaults?.pricing_mode ?? 'fixed',
  unit_price: props.defaults?.unit_price ?? null,
  currency: props.defaults?.currency ?? 'KES',
  is_active: props.defaults?.is_active ?? true,
  category_ids: props.defaults.category_ids ?? [],
})

function submit() {
  form.post(catalogueRoutes.store().url)
}
</script>

<template>
  <Head title="Add catalogue item" />

  <div class="p-6">
    <div class="mb-6">
      <Link :href="catalogueRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
        ← Back to catalogue
      </Link>
      <h1 class="text-2xl font-semibold mt-2">Add catalogue item</h1>
      <p class="text-sm text-gray-600">
        Define a product or service Alsuwa sells. This is what Sales and Finance will pull from.
      </p>
    </div>

    <div class="bg-white rounded shadow p-6">
      <ProductForm :form="form" :options="options" :categories="categories" submit-label="Create item" @submit="submit">
        <template #cancel>
          <Link :href="catalogueRoutes.index().url" class="px-4 py-2 border rounded">
            Cancel
          </Link>
        </template>
      </ProductForm>
    </div>
  </div>
</template>