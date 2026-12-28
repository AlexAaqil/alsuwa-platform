<script setup lang="ts">
import { ref, computed, nextTick } from 'vue';
import { PackageCheck, Download, FileText } from '@lucide/vue';
import { Head, Link, router } from '@inertiajs/vue3';
import quotationRoutes from '@/routes/sales/quotations';
import quotationItemRoutes from '@/routes/sales/quotations/items';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import {
    Pencil, Trash2, Plus, Check, X, RotateCcw, Send,
} from '@lucide/vue';
import type {
    ProductOption,
    QuotationDetail,
    QuotationItem,
    SalesOptions,
    LinkedOrder
} from '@/types/sales';
import {
    quotationStatusBadge,
    formatMoney,
    formatDate,
    formatQty,
} from './components/helpers';
import orderRoutes from '@/routes/sales/orders';
import invoiceRoutes from '@/routes/finance/invoices';

const props = defineProps<{
    quotation: QuotationDetail;
    options: SalesOptions;
    products: ProductOption[];
    order: LinkedOrder | null;
    invoice: { id: number; uuid: string; reference: string; status: string; status_label: string } | null;
}>();

// Add conversion handler
function convertToOrder() {
    if (!confirm('Convert this accepted quotation into an order? A new order will be created with the same items and total.')) return;

    router.post(
        quotationRoutes.convertToOrder(props.quotation.uuid).url,
        {},
    );
}

/* ---------- Status actions — plain Inertia ---------- */

function markSent() {
    router.patch(quotationRoutes.markSent(props.quotation.uuid).url, {}, {
        preserveScroll: true,
        preserveState: true,
        only: ['quotation'],
    });
}

function markAccepted() {
    router.patch(quotationRoutes.markAccepted(props.quotation.uuid).url, {}, {
        preserveScroll: true,
        preserveState: true,
        only: ['quotation'],
    });
}

function markRejected() {
    router.patch(quotationRoutes.markRejected(props.quotation.uuid).url, {}, {
        preserveScroll: true,
        preserveState: true,
        only: ['quotation'],
    });
}

function reopen() {
    router.patch(quotationRoutes.reopen(props.quotation.uuid).url, {}, {
        preserveScroll: true,
        preserveState: true,
        only: ['quotation'],
    });
}

/* ---------- Line items — plain Inertia ---------- */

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
        quotationItemRoutes.store(props.quotation.uuid).url,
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
            only: ['quotation'],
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
const editDraft = ref<Partial<QuotationItem>>({});

function startEditItem(item: QuotationItem) {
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

function saveEditItem(item: QuotationItem) {
    const draft = editDraft.value;

    router.put(
        quotationItemRoutes.update({
            quotation: props.quotation.uuid,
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
            only: ['quotation'],
            onSuccess: () => {
                editingItemId.value = null;
                editDraft.value = {};
            },
        },
    );
}

function deleteItem(item: QuotationItem) {
    if (!confirm(`Remove "${item.description}"?`)) return;

    router.delete(
        quotationItemRoutes.destroy({
            quotation: props.quotation.uuid,
            item: item.id,
        }).url,
        {
            preserveScroll: true,
            preserveState: true,
            only: ['quotation'],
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

const canMarkSent = computed(() => props.quotation.status === 'draft');
const canMarkAccepted = computed(
    () => props.quotation.status === 'draft' || props.quotation.status === 'sent',
);
const canMarkRejected = computed(
    () => props.quotation.status === 'draft' || props.quotation.status === 'sent',
);
const canReopen = computed(() => props.quotation.status !== 'draft');

const showSendModal = ref(false);
const sendTo = ref('');

function openSendModal() {
    // Pre-fill with company email if available
    sendTo.value = props.quotation.company?.email ?? props.quotation.lead?.email ?? '';
    showSendModal.value = true;
}

function submitSend() {
    if (!sendTo.value.trim()) return;

    router.post(
        quotationRoutes.send(props.quotation.uuid).url,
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
    if (!confirm('Generate an invoice from this quotation? An invoice will be created with the same items and total.')) return;
    router.post(invoiceRoutes.fromQuotation(props.quotation.uuid).url, {}, {
        preserveScroll: false,
    });
}
</script>

<template>
    <Head :title="quotation.reference" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="quotationRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to quotations
            </Link>

            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mt-2">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-semibold">{{ quotation.reference }}</h1>
                        <span
                            class="text-xs px-2 py-0.5 rounded"
                            :class="quotationStatusBadge(quotation.status)"
                        >
                            {{ quotation.status_label }}
                        </span>
                        <span
                            v-if="quotation.is_expired"
                            class="text-xs px-2 py-0.5 rounded bg-amber-100 text-amber-800"
                        >
                            Expired
                        </span>
                    </div>
                    <p class="text-sm text-gray-700 mt-1">{{ quotation.title }}</p>
                    <p v-if="quotation.company || quotation.lead" class="text-sm text-gray-600 mt-1">
                        <span v-if="quotation.company">{{ quotation.company.name }}</span>
                        <span v-else-if="quotation.lead">{{ quotation.lead.full_name }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a
                        :href="quotationRoutes.downloadPdf(quotation.uuid).url"
                        target="_blank"
                        rel="noopener"
                        class="px-4 py-2 border rounded hover:bg-gray-50 flex items-center gap-1"
                    >
                        <Download class="w-4 h-4" /> Download PDF
                    </a>
                    <Link
                        v-if="quotation.is_editable"
                        :href="quotationRoutes.edit(quotation.uuid).url"
                        class="px-4 py-2 border rounded hover:bg-gray-50 flex items-center gap-1"
                    >
                        <Pencil class="w-4 h-4" /> Edit
                    </Link>
                    <DeleteConfirmationDialog
                        :url="quotationRoutes.destroy(quotation.uuid).url"
                        title="Delete Quotation?"
                        description="This quotation and its line items will be deleted permanently."
                        confirm-text="Delete Quotation"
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
            v-if="canMarkSent || canMarkAccepted || canMarkRejected || canReopen"
            class="mb-6 flex flex-wrap gap-2"
        >
            <button
                v-if="quotation.status === 'draft'"
                @click="openSendModal"
                class="px-3 py-1.5 bg-blue-600 text-white rounded hover:bg-blue-700 flex items-center gap-1 text-sm"
            >
                <Send class="w-4 h-4" /> Send to Client
            </button>

            <button
                v-if="quotation.status === 'draft'"
                @click="markSent"
                class="px-3 py-1.5 border rounded hover:bg-gray-50 flex items-center gap-1 text-sm"
                title="Record a manual send (e.g. via WhatsApp or in person)"
            >
                <Check class="w-4 h-4" /> Mark as Sent
            </button>

            <button
                v-if="canMarkAccepted"
                @click="markAccepted"
                class="px-3 py-1.5 bg-green-600 text-white rounded hover:bg-green-700 flex items-center gap-1 text-sm"
            >
                <Check class="w-4 h-4" /> Mark as Accepted
            </button>
            <button
                v-if="canMarkRejected"
                @click="markRejected"
                class="px-3 py-1.5 bg-red-600 text-white rounded hover:bg-red-700 flex items-center gap-1 text-sm"
            >
                <X class="w-4 h-4" /> Mark as Rejected
            </button>
            <button
                v-if="canReopen"
                @click="reopen"
                class="px-3 py-1.5 border rounded hover:bg-gray-50 flex items-center gap-1 text-sm"
            >
                <RotateCcw class="w-4 h-4" /> Reopen as Draft
            </button>
            <button
                v-if="quotation.status === 'accepted' && !order"
                @click="convertToOrder"
                class="px-3 py-1.5 bg-indigo-600 text-white rounded hover:bg-indigo-700 flex items-center gap-1 text-sm"
            >
                <PackageCheck class="w-4 h-4" /> Convert to Order
            </button>

            <Link
                v-if="order"
                :href="orderRoutes.show(order.uuid).url"
                class="px-3 py-1.5 border rounded hover:bg-gray-50 flex items-center gap-1 text-sm"
            >
                <PackageCheck class="w-4 h-4" />
                View Order {{ order.reference }}
            </Link>

            <button
                v-if="quotation.status === 'accepted' && !invoice"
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
        </div>

        <!-- Details + totals -->
        <div class="grid md:grid-cols-3 gap-4 mb-8">
            <div class="md:col-span-2 grid grid-cols-2 gap-4">
                <div class="bg-white dark:bg-gray-800 rounded shadow p-4">
                    <div class="text-xs text-muted-foreground uppercase tracking-wide">Issued</div>
                    <div class="font-medium mt-1">{{ formatDate(quotation.issue_date) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-800 rounded shadow p-4">
                    <div class="text-xs text-muted-foreground uppercase tracking-wide">Valid until</div>
                    <div
                        class="font-medium mt-1"
                        :class="quotation.is_expired ? 'text-red-600' : ''"
                    >
                        {{ formatDate(quotation.valid_until) }}
                    </div>
                </div>
                <div v-if="quotation.description" class="col-span-2 bg-white dark:bg-gray-800 rounded shadow p-4">
                    <div class="text-xs text-muted-foreground uppercase tracking-wide">Description</div>
                    <p class="text-sm mt-1 whitespace-pre-line">{{ quotation.description }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded shadow p-4">
                <dl class="space-y-1 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Subtotal</dt>
                        <dd>{{ formatMoney(quotation.subtotal, quotation.currency) }}</dd>
                    </div>
                    <div v-if="Number(quotation.discount_total) > 0" class="flex justify-between">
                        <dt class="text-muted-foreground">Discount</dt>
                        <dd>− {{ formatMoney(quotation.discount_total, quotation.currency) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">
                            VAT ({{ Number(quotation.tax_rate).toFixed(0) }}%)
                        </dt>
                        <dd>{{ formatMoney(quotation.tax_amount, quotation.currency) }}</dd>
                    </div>
                    <div class="border-t pt-1 mt-2 flex justify-between font-semibold">
                        <dt>Total</dt>
                        <dd>{{ formatMoney(quotation.total, quotation.currency) }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <!-- Line items -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-semibold">
                    Line items ({{ quotation.items.length }})
                </h2>
                <div v-if="quotation.is_editable" class="text-xs text-muted-foreground">
                    Edit inline — click any cell to change
                </div>
            </div>

            <div v-if="quotation.items.length === 0" class="bg-white dark:bg-gray-800 rounded shadow p-8 text-center text-muted-foreground mb-3">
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
                            <th class="px-4 py-2" v-if="quotation.is_editable"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in quotation.items" :key="item.id" class="border-t">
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
                                <td class="px-4 py-2 text-right text-muted-foreground">
                                    —
                                </td>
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
                                    {{ formatMoney(item.unit_price, quotation.currency) }}
                                </td>
                                <td class="px-4 py-2 text-right">
                                    {{ Number(item.discount_percent) > 0 ? `${Number(item.discount_percent).toFixed(2)}%` : '—' }}
                                </td>
                                <td class="px-4 py-2 text-right font-medium whitespace-nowrap">
                                    {{ formatMoney(item.line_total, quotation.currency) }}
                                </td>
                                <td class="px-4 py-2 text-right whitespace-nowrap" v-if="quotation.is_editable">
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
            <div v-if="quotation.is_editable" class="bg-white dark:bg-gray-800 rounded shadow mt-3">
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
                        <strong>{{ formatMoney(addLinePreview, quotation.currency) }}</strong>
                    </span>
                </div>
            </div>
        </div>

        <!-- Notes / terms -->
        <div v-if="quotation.notes || quotation.terms" class="grid md:grid-cols-2 gap-4">
            <div v-if="quotation.notes" class="bg-white dark:bg-gray-800 rounded shadow p-5">
                <h2 class="font-semibold mb-2">Notes</h2>
                <p class="text-sm whitespace-pre-line text-gray-700 dark:text-gray-400">{{ quotation.notes }}</p>
            </div>
            <div v-if="quotation.terms" class="bg-white dark:bg-gray-800 rounded shadow p-5">
                <h2 class="font-semibold mb-2">Payment terms</h2>
                <p class="text-sm whitespace-pre-line text-gray-700 dark:text-gray-400">{{ quotation.terms }}</p>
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