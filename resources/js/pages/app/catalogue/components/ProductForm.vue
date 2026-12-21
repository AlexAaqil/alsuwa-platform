<script setup>
defineProps({
  form: { type: Object, required: true },
  options: { type: Object, required: true },
  categories: { type: Array, default: () => [] },
  submitLabel: { type: String, default: 'Save' },
})

const emit = defineEmits(['submit'])
</script>

<template>
  <form @submit.prevent="emit('submit')" class="space-y-4 max-w-xl">
    <div>
      <label class="block text-sm font-medium">Name</label>
      <input v-model="form.name" type="text" class="w-full border rounded px-3 py-2" />
      <div v-if="form.errors.name" class="text-red-600 text-xs mt-1">{{ form.errors.name }}</div>
    </div>

    <div>
      <label class="block text-sm font-medium">SKU</label>
      <input v-model="form.sku" type="text" class="w-full border rounded px-3 py-2" />
      <div v-if="form.errors.sku" class="text-red-600 text-xs mt-1">{{ form.errors.sku }}</div>
    </div>

    <div>
      <label class="block text-sm font-medium">Description</label>
      <textarea v-model="form.description" rows="3" class="w-full border rounded px-3 py-2" />
      <div v-if="form.errors.description" class="text-red-600 text-xs mt-1">{{ form.errors.description }}</div>
    </div>

    <div class="grid grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium">Type</label>
        <select v-model="form.type" class="w-full border rounded px-3 py-2">
          <option v-for="o in options.types" :key="o.value" :value="o.value">{{ o.label }}</option>
        </select>
        <div v-if="form.errors.type" class="text-red-600 text-xs mt-1">{{ form.errors.type }}</div>
      </div>
      <div>
        <label class="block text-sm font-medium">Billing frequency</label>
        <select v-model="form.billing_frequency" class="w-full border rounded px-3 py-2">
          <option v-for="o in options.frequencies" :key="o.value" :value="o.value">{{ o.label }}</option>
        </select>
        <div v-if="form.errors.billing_frequency" class="text-red-600 text-xs mt-1">{{ form.errors.billing_frequency }}</div>
      </div>
    </div>

    <div class="grid grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium">Pricing mode</label>
        <select v-model="form.pricing_mode" class="w-full border rounded px-3 py-2">
          <option v-for="o in options.pricing_modes" :key="o.value" :value="o.value">{{ o.label }}</option>
        </select>
        <div v-if="form.errors.pricing_mode" class="text-red-600 text-xs mt-1">{{ form.errors.pricing_mode }}</div>
      </div>
      <div>
        <label class="block text-sm font-medium">Currency</label>
        <input v-model="form.currency" type="text" maxlength="3" class="w-full border rounded px-3 py-2" />
        <div v-if="form.errors.currency" class="text-red-600 text-xs mt-1">{{ form.errors.currency }}</div>
      </div>
    </div>

    <div v-if="form.pricing_mode === 'fixed'">
      <label class="block text-sm font-medium">Unit price</label>
      <input
        v-model.number="form.unit_price"
        type="number"
        min="0"
        step="0.01"
        class="w-full border rounded px-3 py-2"
      />
      <div v-if="form.errors.unit_price" class="text-red-600 text-xs mt-1">{{ form.errors.unit_price }}</div>
    </div>
    <p v-else class="text-sm text-gray-500 italic">
      This item is quotation-based — no unit price is stored. Price it per quotation in Sales.
    </p>

    <div>
      <label class="block text-sm font-medium mb-1">Categories</label>
      <div class="flex flex-wrap gap-2">
        <label
          v-for="category in categories"
          :key="category.id"
          class="flex items-center gap-2 px-3 py-1 border rounded cursor-pointer"
          :class="form.category_ids.includes(category.id)
            ? 'bg-indigo-50 border-indigo-500 text-indigo-700'
            : 'bg-white border-gray-300'"
        >
          <input
            type="checkbox"
            :value="category.id"
            v-model="form.category_ids"
            class="sr-only"
          />
          {{ category.name }}
        </label>
      </div>
      <div v-if="form.errors.category_ids" class="text-red-600 text-xs mt-1">
        {{ form.errors.category_ids }}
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