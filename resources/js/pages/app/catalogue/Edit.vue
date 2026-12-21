<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import ProductForm from './components/ProductForm.vue';
import catalogueRoutes from '@/routes/catalogue';

const props = defineProps({
  product: Object,
  options: Object,
  categories: { type: Array, default: () => [] },
})

const form = useForm({
  name: props.product.name,
  sku: props.product.sku ?? '',
  description: props.product.description ?? '',
  type: props.product.type,
  billing_frequency: props.product.billing_frequency,
  pricing_mode: props.product.pricing_mode,
  unit_price: props.product.unit_price,
  currency: props.product.currency,
  is_active: props.product.is_active,
  category_ids: props.product.category_ids ?? [],
})

function submit() {
  form.put(catalogueRoutes.update(props.product.uuid).url)
}
</script>

<template>
  <Head :title="`Edit ${product.name}`" />

  <div class="p-6"> 
    <div class="mb-6">
      <Link :href="catalogueRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
        ← Back to catalogue
      </Link>
      <h1 class="text-2xl font-semibold mt-2">Edit “{{ product.name }}”</h1>
    </div>

    <div class="bg-white rounded shadow p-6">
      <ProductForm :form="form" :options="options" :categories="categories" submit-label="Save changes" @submit="submit">
        <template #cancel>
          <Link :href="catalogueRoutes.index().url" class="px-4 py-2 border rounded">
            Cancel
          </Link>
        </template>
      </ProductForm>
    </div>
  </div>
</template>