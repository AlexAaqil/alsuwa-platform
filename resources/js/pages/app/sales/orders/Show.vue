<script setup lang="ts">
import { ref, computed, nextTick } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import orderRoutes from '@/routes/sales/orders';
import orderItemRoutes from '@/routes/sales/orders/items';
import quotationRoutes from '@/routes/sales/quotations';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import {
    Pencil, Trash2, Plus, Check, X, RotateCcw, Play, PackageCheck, FolderPlus, Download, Send, FileText
} from '@lucide/vue';
import type {
    OrderDetail,
    OrderItem,
    OrderOptions,
    ProductOption,
} from '@/types/sales';
import {
    orderStatusBadge,
    formatMoney,
    formatDate,
    formatQty,
} from './components/helpers';
import invoiceRoutes from '@/routes/finance/invoices';

const props = defineProps<{
    order: OrderDetail;
    options: OrderOptions;
    products: ProductOption[];
    invoice: { id: number; uuid: string; reference: string; status: string; status_label: string } | null;
}>();

/* ---------- Status actions ---------- */

function markInProgress() {
    router.patch(orderRoutes.markInProgress(props.order.uuid).url, {}, {
        preserveScroll: true,
        preserveState: true,
        only: ['order'],
    });
}

function markDelivered() {
    router.patch(orderRoutes.markDelivered(props.order.uuid).url, {}, {
        preserveScroll: true,
        preserveState: true,
        only: ['order'],
    });
}

const showCancelModal = ref(false);
const cancelReason = ref('');

function openCancelModal() {
    cancelReason.value = '';
    showCancelModal.value = true;
}

function submitCancel() {
    if (!cancelReason.value.trim()) return;

    router.patch(
        orderRoutes.cancel(props.order.uuid).url,
        { cancellation_reason: cancelReason.value },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['order'],
            onSuccess: () => {
                showCancelModal.value = false;
            },
        },
    );
}

function reopen() {
    if (!confirm('Reopen this order? It will move back to Pending.')) return;

    router.patch(orderRoutes.reopen(props.order.uuid).url, {}, {
        preserveScroll: true,
        preserveState: true,
        only: ['order'],
    });
}

function createProject() {
    if (!confirm('Create a new project from this order? A project will be created with this order\'s title, client, value and expected delivery date.')) return;

    router.post(orderRoutes.createProject(props.order.uuid).url, {}, {
        preserveScroll: false,
    });
}

/* ---------- Line items ---------- */

const newItem = ref({
    product_id: '' as number | '',
    description: '',
    quantity: 1,
    unit: '',
    unit_price: 0,
    discount_percent: 0,
});

function onProductSelect() {
    const product = props.products.find((p) => p.id === newItem.value.product_id);
    if (!product) return;
    if (!newItem.value.description) newItem.value.description = product.name;
    if (product.unit_price) newItem.value.unit_price = Number(product.unit_price);
}

const addingItem = ref(false);

function addItem() {
    if (!newItem.value.description.trim() || newItem.value.quantity <= 0 || addingItem.value) return;

    addingItem.value = true;

    router.post(
        orderItemRoutes.store(props.order.uuid).url,
        {
            product_id: newItem.value.product_id || null,
            description: newItem.value.description,
            quantity: newItem.value.quantity,
            unit: newItem.value.unit || null,
            unit_price: newItem.value.unit_price,
            discount_percent: newItem.value.discount_percent,
        },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['order'],
            onSuccess: () => {
                newItem.value = {
                    product_id: '',
                    description: '',
                    quantity: 1,
                    unit: '',
                    unit_price: 0,
                    discount_percent: 0,
                };
            },
            onFinish: () => {
                addingItem.value = false;
            },
        },
    );
}

const editingItemId = ref<number | null>(null);
const editDraft = ref<Partial<OrderItem>>({});

function startEditItem(item: OrderItem) {
    editingItemId.value = item.id;
    editDraft.value = {
        description: item.description,
        quantity: item.quantity as any,
        unit: item.unit,
        unit_price: item.unit_price as any,
        discount_percent: item.discount_percent as any,
    };
    nextTick(() => {
        document.getElementById(`item-${item.id}-description`)?.focus();
    });
}

function cancelEditItem() {
    editingItemId.value = null;
    editDraft.value = {};
}

function saveEditItem(item: OrderItem) {
    const draft = editDraft.value;

    router.put(
        orderItemRoutes.update({
            order: props.order.uuid,
            item: item.id,
        }).url,
        {
            product_id: item.product_id,
            description: draft.description,
            quantity: Number(draft.quantity),
            unit: draft.unit || null,
            unit_price: Number(draft.unit_price),
            discount_percent: Number(draft.discount_percent),
            sort_order: item.sort_order,
        },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['order'],
            onSuccess: () => {
                editingItemId.value = null;
                editDraft.value = {};
            },
        },
    );
}

function deleteItem(item: OrderItem) {
    if (!confirm(`Remove "${item.description}"?`)) return;

    router.delete(
        orderItemRoutes.destroy({
            order: props.order.uuid,
            item: item.id,
        }).url,
        {
            preserveScroll: true,
            preserveState: true,
            only: ['order'],
        },
    );
}

/* ---------- Preview of the add-item line total ---------- */

const addLinePreview = computed(() => {
    const qty = Number(newItem.value.quantity) || 0;
    const price = Number(newItem.value.unit_price) || 0;
    const disc = Number(newItem.value.discount_percent) || 0;
    return qty * price * (1 - disc / 100);
});

/* ---------- Eligibility flags ---------- */

const canMarkInProgress = computed(() => props.order.status === 'pending');
const canMarkDelivered = computed(
    () => props.order.status === 'pending' || props.order.status === 'in_progress',
);
const canCancel = computed(
    () => props.order.status === 'pending' || props.order.status === 'in_progress',
);
const canReopen = computed(() => props.order.status === 'delivered' || props.order.status === 'cancelled');
const canCreateProject = computed(() => props.order.status !== 'cancelled');

const showSendModal = ref(false);
const sendTo = ref('');

function openSendModal() {
    sendTo.value = props.order.company?.email ?? props.order.lead?.email ?? '';
    showSendModal.value = true;
}

function submitSend() {
    if (!sendTo.value.trim()) return;

    router.post(
        orderRoutes.send(props.order.uuid).url,
        { to_email: sendTo.value },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                showSendModal.value = false;
            },
        },
    );
}

function generateInvoice() {
    if (!confirm('Generate an invoice from this order?')) return;
    router.post(invoiceRoutes.fromOrder(props.order.uuid).url, {}, { preserveScroll: false });
}
</script>

<template>
    <Head :title="order.reference" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="orderRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to orders
            </Link>

            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mt-2">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-semibold">{{ order.reference }}</h1>
                        <span
                            class="text-xs px-2 py-0.5 rounded"
                            :class="orderStatusBadge(order.status)"
                        >
                            {{ order.status_label }}
                        </span>
                        <span
                            v-if="order.is_overdue"
                            class="text-xs px-2 py-0.5 rounded bg-red-100 text-red-800"
                        >
                            Overdue
                        </span>
                    </div>
                    <p class="text-sm text-gray-700 mt-1">{{ order.title }}</p>
                    <p v-if="order.company || order.lead" class="text-sm text-gray-600 mt-1">
                        <span v-if="order.company">{{ order.company.name }}</span>
                        <span v-else-if="order.lead">{{ order.lead.full_name }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        @click="openSendModal"
                        class="px-3 py-1.5 bg-blue-600 text-white rounded hover:bg-blue-700 flex items-center gap-1 text-sm"
                    >
                        <Send class="w-4 h-4" /> Send to Client
                    </button>

                    <a
                        :href="orderRoutes.downloadPdf(order.uuid).url"
                        target="_blank"
                        rel="noopener"
                        class="px-4 py-2 border rounded hover:bg-gray-50 flex items-center gap-1"
                    >
                        <Download class="w-4 h-4" /> Download PDF
                    </a>

                    <button
                        v-if="order.status !== 'cancelled' && !invoice"
                        @click="generateInvoice"
                        class="px-3 py-1.5 bg-indigo-600 text-white rounded hover:bg-indigo-700 flex items-center gap-1 text-sm"
                    >
                        <FileText class="w-4 h-4" /> Generate Invoice
                    </button>

                    <Link
                        v-if="invoice"
                        :href="invoiceRoutes.show(invoice.uuid).url"
                        class="px-3 py-1.5 border rounded hover:bg-gray-50 flex items-center gap-1 text-sm"
                    >
                        <FileText class="w-4 h-4" /> View Invoice {{ invoice.reference }}
                    </Link>

                    <Link
                        v-if="order.is_editable"
                        :href="orderRoutes.edit(order.uuid).url"
                        class="px-4 py-2 border rounded hover:bg-gray-50 flex items-center gap-1"
                    >
                        <Pencil class="w-4 h-4" /> Edit
                    </Link>
                    <DeleteConfirmationDialog
                        :url="orderRoutes.destroy(order.uuid).url"
                        title="Delete Order?"
                        description="This order and its line items will be deleted permanently."
                        confirm-text="Delete Order"
                    >
                        <template #trigger>
                            <button class="px-4 py-2 border border-red-300 text-red-600 rounded hover:bg-red-50 flex items-center gap-1">
                                <Trash2 class="w-4 h-4" /> Delete
                            </button>
                        </template>
                    </DeleteConfirmationDialog>
                </div>
            </div>
        </div>

        <!-- Status actions -->
        <div
            v-if="canMarkInProgress || canMarkDelivered || canCancel || canReopen || canCreateProject"
            class="mb-6 flex flex-wrap gap-2"
        >
            <button
                v-if="canMarkInProgress"
                @click="markInProgress"
                class="px-3 py-1.5 bg-blue-600 text-white rounded hover:bg-blue-700 flex items-center gap-1 text-sm"
            >
                <Play class="w-4 h-4" /> Start
            </button>
            <button
                v-if="canMarkDelivered"
                @click="markDelivered"
                class="px-3 py-1.5 bg-green-600 text-white rounded hover:bg-green-700 flex items-center gap-1 text-sm"
            >
                <PackageCheck class="w-4 h-4" /> Mark Delivered
            </button>
            <button
                v-if="canCancel"
                @click="openCancelModal"
                class="px-3 py-1.5 bg-red-600 text-white rounded hover:bg-red-700 flex items-center gap-1 text-sm"
            >
                <X class="w-4 h-4" /> Cancel
            </button>
            <button
                v-if="canReopen"
                @click="reopen"
                class="px-3 py-1.5 border rounded hover:bg-gray-50 flex items-center gap-1 text-sm"
            >
                <RotateCcw class="w-4 h-4" /> Reopen
            </button>
            <button
                v-if="canCreateProject"
                @click="createProject"
                class="px-3 py-1.5 bg-indigo-600 text-white rounded hover:bg-indigo-700 flex items-center gap-1 text-sm"
            >
                <FolderPlus class="w-4 h-4" /> Create Project
            </button>
        </div>

        <!-- Cancellation info if cancelled -->
        <div
            v-if="order.status === 'cancelled'"
            class="mb-6 rounded shadow p-5 bg-red-50 border border-red-200"
        >
            <p class="font-semibold text-red-900">Cancelled</p>
            <p v-if="order.cancellation_reason" class="text-sm text-red-700 mt-1">
                Reason: {{ order.cancellation_reason }}
            </p>
            <p v-if="order.cancelled_at" class="text-xs text-red-600 mt-1">
                Cancelled {{ formatDate(order.cancelled_at) }}
                <span v-if="order.cancelled_by"> by {{ order.cancelled_by.name }}</span>
            </p>
        </div>

        <!-- Details + totals -->
        <div class="grid md:grid-cols-3 gap-4 mb-8">
            <div class="md:col-span-2 grid grid-cols-2 gap-4">
                <div class="bg-white dark:bg-gray-800 rounded shadow p-4">
                    <div class="text-xs text-muted-foreground uppercase tracking-wide">Order date</div>
                    <div class="font-medium mt-1">{{ formatDate(order.order_date) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-800 rounded shadow p-4">
                    <div class="text-xs text-muted-foreground uppercase tracking-wide">Expected delivery</div>
                    <div class="font-medium mt-1" :class="order.is_overdue ? 'text-red-600' : ''">
                        {{ formatDate(order.expected_delivery) }}
                    </div>
                </div>
                <div v-if="order.quotation" class="bg-white dark:bg-gray-800 rounded shadow p-4 col-span-2">
                    <div class="text-xs text-muted-foreground uppercase tracking-wide">Source quotation</div>
                    <Link
                        :href="quotationRoutes.show(order.quotation.uuid).url"
                        class="font-medium mt-1 text-indigo-600 hover:underline"
                    >
                        {{ order.quotation.reference }}
                    </Link>
                </div>
                <div v-if="order.description" class="col-span-2 bg-white dark:bg-gray-800 rounded shadow p-4">
                    <div class="text-xs text-muted-foreground uppercase tracking-wide">Description</div>
                    <p class="text-sm mt-1 whitespace-pre-line">{{ order.description }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded shadow p-4">
                <dl class="space-y-1 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Subtotal</dt>
                        <dd>{{ formatMoney(order.subtotal, order.currency) }}</dd>
                    </div>
                    <div v-if="Number(order.discount_total) > 0" class="flex justify-between">
                        <dt class="text-muted-foreground">Discount</dt>
                        <dd>− {{ formatMoney(order.discount_total, order.currency) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">
                            VAT ({{ Number(order.tax_rate).toFixed(0) }}%)
                        </dt>
                        <dd>{{ formatMoney(order.tax_amount, order.currency) }}</dd>
                    </div>
                    <div class="border-t pt-1 mt-2 flex justify-between font-semibold">
                        <dt>Total</dt>
                        <dd>{{ formatMoney(order.total, order.currency) }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <!-- Line items -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-semibold">
                    Line items ({{ order.items.length }})
                </h2>
                <div v-if="order.is_editable" class="text-xs text-muted-foreground">
                    Edit inline — click any cell to change
                </div>
            </div>

            <div v-if="order.items.length === 0" class="bg-white dark:bg-gray-800 rounded shadow p-8 text-center text-muted-foreground mb-3">
                No line items yet. Add one below.
            </div>

            <div v-else class="bg-white dark:bg-gray-800 rounded shadow overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700 text-left">
                        <tr>
                            <th class="px-4 py-2">Description</th>
                            <th class="px-4 py-2 text-right">Qty</th>
                            <th class="px-4 py-2">Unit</th>
                            <th class="px-4 py-2 text-right">Unit price</th>
                            <th class="px-4 py-2 text-right">Disc %</th>
                            <th class="px-4 py-2 text-right">Line total</th>
                            <th class="px-4 py-2" v-if="order.is_editable"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in order.items" :key="item.id" class="border-t">
                            <template v-if="editingItemId === item.id">
                                <td class="px-4 py-2">
                                    <input
                                        :id="`item-${item.id}-description`"
                                        v-model="editDraft.description"
                                        type="text"
                                        class="w-full border rounded px-2 py-1 text-sm"
                                    />
                                </td>
                                <td class="px-4 py-2">
                                    <input
                                        v-model.number="editDraft.quantity"
                                        type="number"
                                        min="0.01"
                                        step="0.01"
                                        class="w-20 border rounded px-2 py-1 text-sm text-right"
                                    />
                                </td>
                                <td class="px-4 py-2">
                                    <input
                                        v-model="editDraft.unit"
                                        type="text"
                                        class="w-20 border rounded px-2 py-1 text-sm"
                                    />
                                </td>
                                <td class="px-4 py-2">
                                    <input
                                        v-model.number="editDraft.unit_price"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="w-28 border rounded px-2 py-1 text-sm text-right"
                                    />
                                </td>
                                <td class="px-4 py-2">
                                    <input
                                        v-model.number="editDraft.discount_percent"
                                        type="number"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        class="w-20 border rounded px-2 py-1 text-sm text-right"
                                    />
                                </td>
                                <td class="px-4 py-2 text-right text-muted-foreground">—</td>
                                <td class="px-4 py-2 text-right whitespace-nowrap">
                                    <button
                                        @click="saveEditItem(item)"
                                        class="text-xs text-green-600 hover:underline mr-2"
                                    >
                                        Save
                                    </button>
                                    <button
                                        @click="cancelEditItem"
                                        class="text-xs text-muted-foreground hover:underline"
                                    >
                                        Cancel
                                    </button>
                                </td>
                            </template>
                            <template v-else>
                                <td class="px-4 py-2">
                                    <div class="font-medium">{{ item.description }}</div>
                                    <div v-if="item.product" class="text-xs text-muted-foreground">
                                        {{ item.product.name }}
                                    </div>
                                </td>
                                <td class="px-4 py-2 text-right">{{ formatQty(item.quantity) }}</td>
                                <td class="px-4 py-2">{{ item.unit ?? '—' }}</td>
                                <td class="px-4 py-2 text-right whitespace-nowrap">
                                    {{ formatMoney(item.unit_price, order.currency) }}
                                </td>
                                <td class="px-4 py-2 text-right">
                                    {{ Number(item.discount_percent) > 0 ? `${Number(item.discount_percent).toFixed(2)}%` : '—' }}
                                </td>
                                <td class="px-4 py-2 text-right font-medium whitespace-nowrap">
                                    {{ formatMoney(item.line_total, order.currency) }}
                                </td>
                                <td class="px-4 py-2 text-right whitespace-nowrap" v-if="order.is_editable">
                                    <button
                                        @click="startEditItem(item)"
                                        class="text-xs text-indigo-600 hover:underline mr-2"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        @click="deleteItem(item)"
                                        class="text-xs text-red-600 hover:underline"
                                    >
                                        Delete
                                    </button>
                                </td>
                            </template>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Add item form -->
            <div v-if="order.is_editable" class="bg-white dark:bg-gray-800 rounded shadow mt-3">
                <div class="px-4 py-2 border-b text-sm font-medium">Add a line item</div>
                <div class="p-4 grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                    <div class="sm:col-span-5">
                        <label class="block text-xs text-muted-foreground mb-1">Description</label>
                        <input
                            v-model="newItem.description"
                            type="text"
                            class="w-full border rounded px-2 py-1 text-sm"
                            placeholder="Item description"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-muted-foreground mb-1">Qty</label>
                        <input
                            v-model.number="newItem.quantity"
                            type="number"
                            min="0.01"
                            step="0.01"
                            class="w-full border rounded px-2 py-1 text-sm text-right"
                        />
                    </div>
                    <div class="sm:col-span-1">
                        <label class="block text-xs text-muted-foreground mb-1">Unit</label>
                        <input
                            v-model="newItem.unit"
                            type="text"
                            class="w-full border rounded px-2 py-1 text-sm"
                            placeholder="pcs"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-muted-foreground mb-1">Unit price</label>
                        <input
                            v-model.number="newItem.unit_price"
                            type="number"
                            min="0"
                            step="0.01"
                            class="w-full border rounded px-2 py-1 text-sm text-right"
                        />
                    </div>
                    <div class="sm:col-span-1">
                        <label class="block text-xs text-muted-foreground mb-1">Disc %</label>
                        <input
                            v-model.number="newItem.discount_percent"
                            type="number"
                            min="0"
                            max="100"
                            step="0.01"
                            class="w-full border rounded px-2 py-1 text-sm text-right"
                        />
                    </div>
                    <div class="sm:col-span-1">
                        <button
                            @click="addItem"
                            :disabled="addingItem || !newItem.description.trim()"
                            class="w-full px-3 py-1.5 bg-indigo-600 text-white rounded hover:bg-indigo-700 text-sm disabled:opacity-50 flex items-center justify-center gap-1"
                        >
                            <Plus class="w-3 h-3" />
                            Add
                        </button>
                    </div>
                </div>
                <div class="px-4 pb-3 text-xs text-muted-foreground">
                    Select a product to pre-fill:
                    <select
                        v-model="newItem.product_id"
                        @change="onProductSelect"
                        class="ml-2 border rounded px-2 py-1 text-xs"
                    >
                        <option value="">— none —</option>
                        <option v-for="p in products" :key="p.id" :value="p.id">
                            {{ p.name }}
                        </option>
                    </select>
                    <span class="ml-3">
                        Line total preview:
                        <strong>{{ formatMoney(addLinePreview, order.currency) }}</strong>
                    </span>
                </div>
            </div>
        </div>

        <!-- Notes / terms -->
        <div v-if="order.notes || order.terms" class="grid md:grid-cols-2 gap-4">
            <div v-if="order.notes" class="bg-white dark:bg-gray-800 rounded shadow p-5">
                <h2 class="font-semibold mb-2">Notes</h2>
                <p class="text-sm whitespace-pre-line text-gray-700 dark:text-gray-400">{{ order.notes }}</p>
            </div>
            <div v-if="order.terms" class="bg-white dark:bg-gray-800 rounded shadow p-5">
                <h2 class="font-semibold mb-2">Terms</h2>
                <p class="text-sm whitespace-pre-line text-gray-700 dark:text-gray-400">{{ order.terms }}</p>
            </div>
        </div>

        <!-- Cancel modal -->
        <div
            v-if="showCancelModal"
            class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4"
            @click.self="showCancelModal = false"
        >
            <div class="bg-white dark:bg-gray-800 rounded shadow-lg w-full max-w-md p-6">
                <h2 class="text-lg font-semibold mb-4">Cancel order</h2>
                <p class="text-sm text-muted-foreground mb-3">
                    Record why this order is being cancelled.
                </p>
                <textarea
                    v-model="cancelReason"
                    rows="3"
                    class="w-full border rounded px-3 py-2"
                    placeholder="e.g. Customer changed their mind."
                />
                <div class="flex justify-end gap-2 mt-4">
                    <button
                        type="button"
                        @click="showCancelModal = false"
                        class="px-4 py-2 border rounded"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="submitCancel"
                        :disabled="!cancelReason.trim()"
                        class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 disabled:opacity-50"
                    >
                        Cancel order
                    </button>
                </div>
            </div>
        </div>

        <!-- Send modal -->
        <div
            v-if="showSendModal"
            class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4"
            @click.self="showSendModal = false"
        >
            <div class="bg-white dark:bg-gray-800 rounded shadow-lg w-full max-w-md p-6">
                <h2 class="text-lg font-semibold mb-4">Send quotation to client</h2>
                <p class="text-sm text-muted-foreground mb-4">
                    The quotation will be attached as a PDF. The client will receive an email from
                    {{ /* company email */ 'your company address' }}.
                </p>

                <div>
                    <label class="block text-sm font-medium mb-1">Send to</label>
                    <input
                        v-model="sendTo"
                        type="email"
                        class="w-full border rounded px-3 py-2"
                        placeholder="client@example.com"
                        @keydown.enter="submitSend"
                    />
                    <p class="text-xs text-muted-foreground mt-1">
                        Pre-filled from the client's record. You can override it.
                    </p>
                </div>

                <div class="flex justify-end gap-2 mt-6">
                    <button
                        type="button"
                        @click="showSendModal = false"
                        class="px-4 py-2 border rounded"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        @click="submitSend"
                        :disabled="!sendTo.trim()"
                        class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 disabled:opacity-50"
                    >
                        Send
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>