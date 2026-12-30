<script setup lang="ts">
import { ref, computed, nextTick, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import invoiceRoutes from '@/routes/finance/invoices';
import invoiceItemRoutes from '@/routes/finance/invoices/items';
import paymentRoutes from '@/routes/finance/payments';
import DeleteConfirmationDialog from '@/components/custom/DeleteConfirmation.vue';
import {
    Pencil, Trash2, Plus, Check, X, RotateCcw, Send, Download, DollarSign, Save, Eye
} from '@lucide/vue';
import type {
    FinanceOptions,
    InvoiceDetail,
    InvoiceItem,
    Payment,
    ProductOption,
} from '@/types/finance';
import { invoiceStatusBadge, formatMoney, formatDate, formatQty } from './components/helpers';

const props = defineProps<{
    invoice: InvoiceDetail;
    options: FinanceOptions;
    products: ProductOption[];
}>();

/* ---------- Status actions ---------- */

function markIssued() {
    router.patch(invoiceRoutes.markIssued(props.invoice.uuid).url, {}, {
        preserveScroll: true, preserveState: true, only: ['invoice'],
    });
}

const showSendModal = ref(false);
const sendTo = ref('');

function openSendModal() {
    sendTo.value = props.invoice.company?.email ?? props.invoice.lead?.email ?? props.invoice.sent_to ?? '';
    showSendModal.value = true;
}

function submitSend() {
    if (!sendTo.value.trim()) return;
    router.post(
        invoiceRoutes.send(props.invoice.uuid).url,
        { to_email: sendTo.value },
        { preserveScroll: true, preserveState: true, onSuccess: () => { showSendModal.value = false; } },
    );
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
        invoiceRoutes.cancel(props.invoice.uuid).url,
        { cancellation_reason: cancelReason.value },
        { preserveScroll: true, preserveState: true, only: ['invoice'], onSuccess: () => { showCancelModal.value = false; } },
    );
}

function reopen() {
    if (!confirm('Reopen this invoice? It will move back to Issued.')) return;
    router.patch(invoiceRoutes.reopen(props.invoice.uuid).url, {}, {
        preserveScroll: true, preserveState: true, only: ['invoice'],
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
    const p = props.products.find((x) => x.id === newItem.value.product_id);
    if (!p) return;
    if (!newItem.value.description) newItem.value.description = p.name;
    if (p.unit_price) newItem.value.unit_price = Number(p.unit_price);
}

const addingItem = ref(false);

function addItem() {
    if (!newItem.value.description.trim() || newItem.value.quantity <= 0 || addingItem.value) return;
    addingItem.value = true;
    router.post(
        invoiceItemRoutes.store(props.invoice.uuid).url,
        {
            product_id: newItem.value.product_id || null,
            description: newItem.value.description,
            quantity: newItem.value.quantity,
            unit: newItem.value.unit || null,
            unit_price: newItem.value.unit_price,
            discount_percent: newItem.value.discount_percent,
        },
        {
            preserveScroll: true, preserveState: true, only: ['invoice'],
            onSuccess: () => {
                newItem.value = { product_id: '', description: '', quantity: 1, unit: '', unit_price: 0, discount_percent: 0 };
            },
            onFinish: () => { addingItem.value = false; },
        },
    );
}

const editingItemId = ref<number | null>(null);
const editDraft = ref<Partial<InvoiceItem>>({});

function startEditItem(item: InvoiceItem) {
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

function saveEditItem(item: InvoiceItem) {
    const d = editDraft.value;
    router.put(
        invoiceItemRoutes.update({ invoice: props.invoice.uuid, item: item.id }).url,
        {
            product_id: item.product_id,
            description: d.description,
            quantity: Number(d.quantity),
            unit: d.unit || null,
            unit_price: Number(d.unit_price),
            discount_percent: Number(d.discount_percent),
            sort_order: item.sort_order,
        },
        {
            preserveScroll: true, preserveState: true, only: ['invoice'],
            onSuccess: () => { editingItemId.value = null; editDraft.value = {}; },
        },
    );
}

function deleteItem(item: InvoiceItem) {
    if (!confirm(`Remove "${item.description}"?`)) return;
    router.delete(
        invoiceItemRoutes.destroy({ invoice: props.invoice.uuid, item: item.id }).url,
        { preserveScroll: true, preserveState: true, only: ['invoice'] },
    );
}

/* ---------- Payments panel ---------- */

const showPaymentModal = ref(false);
const paymentForm = ref({
    amount: 0,
    payment_date: new Date().toISOString().slice(0, 10),
    method: 'bank_transfer',
    reference_number: '',
    notes: '',
});

const methodOptions = [
    { value: 'cash', label: 'Cash' },
    { value: 'bank_transfer', label: 'Bank transfer' },
    { value: 'cheque', label: 'Cheque' },
    { value: 'mpesa', label: 'M-Pesa' },
    { value: 'card', label: 'Card' },
    { value: 'other', label: 'Other' },
];

function openPaymentModal() {
    paymentForm.value = {
        amount: Number(props.invoice.balance_due),
        payment_date: new Date().toISOString().slice(0, 10),
        method: 'bank_transfer',
        reference_number: '',
        notes: '',
    };
    showPaymentModal.value = true;
}

function submitPayment() {
    if (paymentForm.value.amount <= 0) return;
    router.post(
        paymentRoutes.store().url,
        {
            invoice_id: props.invoice.id,
            company_id: props.invoice.company?.id ?? null,
            amount: paymentForm.value.amount,
            currency: props.invoice.currency,
            payment_date: paymentForm.value.payment_date,
            method: paymentForm.value.method,
            reference_number: paymentForm.value.reference_number || null,
            notes: paymentForm.value.notes || null,
        },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => { showPaymentModal.value = false; router.reload({ only: ['invoice'] }); },
        },
    );
}

function deletePayment(payment: Payment) {
    if (!confirm(`Delete payment ${payment.reference}? This will update the invoice balance.`)) return;
    router.delete(paymentRoutes.destroy(payment.uuid).url, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => { router.reload({ only: ['invoice'] }); },
    });
}

/* ---------- Preview for add-item line total ---------- */

const addLinePreview = computed(() => {
    const qty = Number(newItem.value.quantity) || 0;
    const price = Number(newItem.value.unit_price) || 0;
    const disc = Number(newItem.value.discount_percent) || 0;
    return qty * price * (1 - disc / 100);
});

/* ---------- Eligibility ---------- */

const canMarkIssued = computed(() => props.invoice.status === 'draft');
const canSend = computed(() =>
    props.invoice.status === 'issued' || props.invoice.status === 'partial' || props.invoice.status === 'draft',
);
const canCancel = computed(() =>
    props.invoice.status !== 'paid' && props.invoice.status !== 'cancelled',
);
const canReopen = computed(() =>
    props.invoice.status === 'paid' || props.invoice.status === 'cancelled',
);
const canRecordPayment = computed(() =>
    props.invoice.status !== 'cancelled' && Number(props.invoice.balance_due) > 0.01,
);

/* ---------- PDF preview ---------- */

const showPreviewModal = ref(false);
const previewStamp = ref(Date.now());

const previewUrl = computed(
    () => invoiceRoutes.previewPdf(props.invoice.uuid).url + `?t=${previewStamp.value}`,
);

function openPreview() {
    previewStamp.value = Date.now();
    showPreviewModal.value = true;
}

function refreshPreview() {
    previewStamp.value = Date.now();
}

function downloadPdf() {
    window.open(invoiceRoutes.downloadPdf(props.invoice.uuid).url, '_blank');
}

// Auto-refresh preview whenever invoice totals/items/payments change
watch(
    () => [
        props.invoice.items.length,
        props.invoice.payments.length,
        props.invoice.total,
        props.invoice.amount_paid,
        props.invoice.balance_due,
    ],
    () => {
        if (showPreviewModal.value) {
            previewStamp.value = Date.now();
        }
    },
);
</script>

<template>
    <Head :title="invoice.reference" />

    <div class="p-6">
        <div class="mb-6">
            <Link :href="invoiceRoutes.index().url" class="text-sm text-indigo-600 hover:underline">
                ← Back to invoices
            </Link>

            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mt-2">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-semibold">{{ invoice.reference }}</h1>
                        <span class="text-xs px-2 py-0.5 rounded" :class="invoiceStatusBadge(invoice.status)">
                            {{ invoice.status_label }}
                        </span>
                        <span v-if="invoice.is_overdue" class="text-xs px-2 py-0.5 rounded bg-red-100 text-red-800">
                            Overdue
                        </span>
                    </div>
                    <p class="text-sm text-gray-700 mt-1">{{ invoice.title }}</p>
                    <p v-if="invoice.company || invoice.lead" class="text-sm text-gray-600 mt-1">
                        <span v-if="invoice.company">{{ invoice.company.name }}</span>
                        <span v-else-if="invoice.lead">{{ invoice.lead.full_name }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        @click="openPreview"
                        class="px-4 py-2 border rounded hover:bg-gray-50 flex items-center gap-1"
                    >
                        <Eye class="w-4 h-4" /> Preview
                    </button>
                    <a
                        :href="invoiceRoutes.downloadPdf(invoice.uuid).url"
                        target="_blank"
                        rel="noopener"
                        class="px-4 py-2 border rounded hover:bg-gray-50 flex items-center gap-1"
                    >
                        <Download class="w-4 h-4" /> PDF
                    </a>
                    <Link
                        v-if="invoice.is_editable"
                        :href="invoiceRoutes.edit(invoice.uuid).url"
                        class="px-4 py-2 border rounded hover:bg-gray-50 flex items-center gap-1"
                    >
                        <Pencil class="w-4 h-4" /> Edit
                    </Link>
                    <DeleteConfirmationDialog
                        :url="invoiceRoutes.destroy(invoice.uuid).url"
                        title="Delete Invoice?"
                        description="This invoice and its line items will be deleted permanently."
                        confirm-text="Delete Invoice"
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
        <div class="mb-6 flex flex-wrap gap-2">
            <button
                v-if="canMarkIssued"
                @click="markIssued"
                class="px-3 py-1.5 bg-blue-600 text-white rounded hover:bg-blue-700 flex items-center gap-1 text-sm"
            >
                <Check class="w-4 h-4" /> Mark Issued
            </button>
            <button
                v-if="canSend"
                @click="openSendModal"
                class="px-3 py-1.5 bg-blue-600 text-white rounded hover:bg-blue-700 flex items-center gap-1 text-sm"
            >
                <Send class="w-4 h-4" /> Send to Client
            </button>
            <button
                v-if="canRecordPayment"
                @click="openPaymentModal"
                class="px-3 py-1.5 bg-green-600 text-white rounded hover:bg-green-700 flex items-center gap-1 text-sm"
            >
                <DollarSign class="w-4 h-4" /> Record Payment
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
        </div>

        <!-- Cancellation info -->
        <div v-if="invoice.status === 'cancelled'" class="mb-6 rounded shadow p-5 bg-red-50 border border-red-200">
            <p class="font-semibold text-red-900">Cancelled</p>
            <p v-if="invoice.cancellation_reason" class="text-sm text-red-700 mt-1">
                Reason: {{ invoice.cancellation_reason }}
            </p>
            <p v-if="invoice.cancelled_at" class="text-xs text-red-600 mt-1">
                Cancelled {{ formatDate(invoice.cancelled_at) }}
            </p>
        </div>

        <!-- Details + totals -->
        <div class="grid md:grid-cols-3 gap-4 mb-8">
            <div class="md:col-span-2 grid grid-cols-2 gap-4">
                <div class="bg-white dark:bg-gray-800 rounded shadow p-4">
                    <div class="text-xs text-muted-foreground uppercase tracking-wide">Issued</div>
                    <div class="font-medium mt-1">{{ formatDate(invoice.issue_date) }}</div>
                </div>
                <div class="bg-white dark:bg-gray-800 rounded shadow p-4">
                    <div class="text-xs text-muted-foreground uppercase tracking-wide">Due</div>
                    <div class="font-medium mt-1" :class="invoice.is_overdue ? 'text-red-600' : ''">
                        {{ formatDate(invoice.due_date) }}
                    </div>
                </div>
                <div v-if="invoice.order" class="bg-white dark:bg-gray-800 rounded shadow p-4">
                    <div class="text-xs text-muted-foreground uppercase tracking-wide">Source order</div>
                    <Link
                        :href="`/sales/orders/${invoice.order.uuid}`"
                        class="font-medium mt-1 text-indigo-600 hover:underline"
                    >
                        {{ invoice.order.reference }}
                    </Link>
                </div>
                <div v-if="invoice.quotation && !invoice.order" class="bg-white dark:bg-gray-800 rounded shadow p-4">
                    <div class="text-xs text-muted-foreground uppercase tracking-wide">Source quotation</div>
                    <Link
                        :href="`/sales/quotations/${invoice.quotation.uuid}`"
                        class="font-medium mt-1 text-indigo-600 hover:underline"
                    >
                        {{ invoice.quotation.reference }}
                    </Link>
                </div>
                <div v-if="invoice.description" class="col-span-2 bg-white dark:bg-gray-800 rounded shadow p-4">
                    <div class="text-xs text-muted-foreground uppercase tracking-wide">Description</div>
                    <p class="text-sm mt-1 whitespace-pre-line">{{ invoice.description }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded shadow p-4">
                <dl class="space-y-1 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Subtotal</dt>
                        <dd>{{ formatMoney(invoice.subtotal, invoice.currency) }}</dd>
                    </div>
                    <div v-if="Number(invoice.discount_total) > 0" class="flex justify-between">
                        <dt class="text-muted-foreground">Discount</dt>
                        <dd>− {{ formatMoney(invoice.discount_total, invoice.currency) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">VAT ({{ Number(invoice.tax_rate).toFixed(0) }}%)</dt>
                        <dd>{{ formatMoney(invoice.tax_amount, invoice.currency) }}</dd>
                    </div>
                    <div class="border-t pt-1 mt-2 flex justify-between font-semibold">
                        <dt>Total</dt>
                        <dd>{{ formatMoney(invoice.total, invoice.currency) }}</dd>
                    </div>
                    <div class="flex justify-between text-green-700">
                        <dt>Paid</dt>
                        <dd>{{ formatMoney(invoice.amount_paid, invoice.currency) }}</dd>
                    </div>
                    <div class="border-t pt-1 mt-2 flex justify-between font-bold text-lg"
                        :class="Number(invoice.balance_due) > 0 ? 'text-amber-700' : 'text-green-700'">
                        <dt>Balance due</dt>
                        <dd>{{ formatMoney(invoice.balance_due, invoice.currency) }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <!-- Line items -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-semibold">Line items ({{ invoice.items.length }})</h2>
                <div v-if="invoice.is_editable" class="text-xs text-muted-foreground">
                    Edit inline — click any cell to change
                </div>
            </div>

            <div v-if="invoice.items.length === 0" class="bg-white dark:bg-gray-800 rounded shadow p-8 text-center text-muted-foreground mb-3">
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
                            <th class="px-4 py-2" v-if="invoice.is_editable"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in invoice.items" :key="item.id" class="border-t">
                            <template v-if="editingItemId === item.id">
                                <td class="px-4 py-2">
                                    <input :id="`item-${item.id}-description`" v-model="editDraft.description" type="text" class="w-full border rounded px-2 py-1 text-sm" />
                                </td>
                                <td class="px-4 py-2">
                                    <input v-model.number="editDraft.quantity" type="number" min="0.01" step="0.01" class="w-20 border rounded px-2 py-1 text-sm text-right" />
                                </td>
                                <td class="px-4 py-2">
                                    <input v-model="editDraft.unit" type="text" class="w-20 border rounded px-2 py-1 text-sm" />
                                </td>
                                <td class="px-4 py-2">
                                    <input v-model.number="editDraft.unit_price" type="number" min="0" step="0.01" class="w-28 border rounded px-2 py-1 text-sm text-right" />
                                </td>
                                <td class="px-4 py-2">
                                    <input v-model.number="editDraft.discount_percent" type="number" min="0" max="100" step="0.01" class="w-20 border rounded px-2 py-1 text-sm text-right" />
                                </td>
                                <td class="px-4 py-2 text-right text-muted-foreground">—</td>
                                <td class="px-4 py-2 text-right whitespace-nowrap">
                                    <button @click="saveEditItem(item)" class="text-xs text-green-600 hover:underline mr-2">Save</button>
                                    <button @click="cancelEditItem" class="text-xs text-muted-foreground hover:underline">Cancel</button>
                                </td>
                            </template>
                            <template v-else>
                                <td class="px-4 py-2">
                                    <div class="font-medium">{{ item.description }}</div>
                                    <div v-if="item.product" class="text-xs text-muted-foreground">{{ item.product.name }}</div>
                                </td>
                                <td class="px-4 py-2 text-right">{{ formatQty(item.quantity) }}</td>
                                <td class="px-4 py-2">{{ item.unit ?? '—' }}</td>
                                <td class="px-4 py-2 text-right whitespace-nowrap">{{ formatMoney(item.unit_price, invoice.currency) }}</td>
                                <td class="px-4 py-2 text-right">
                                    {{ Number(item.discount_percent) > 0 ? `${Number(item.discount_percent).toFixed(2)}%` : '—' }}
                                </td>
                                <td class="px-4 py-2 text-right font-medium whitespace-nowrap">
                                    {{ formatMoney(item.line_total, invoice.currency) }}
                                </td>
                                <td class="px-4 py-2 text-right whitespace-nowrap" v-if="invoice.is_editable">
                                    <button @click="startEditItem(item)" class="text-xs text-indigo-600 hover:underline mr-2">Edit</button>
                                    <button @click="deleteItem(item)" class="text-xs text-red-600 hover:underline">Delete</button>
                                </td>
                            </template>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Add item form -->
            <div v-if="invoice.is_editable" class="bg-white dark:bg-gray-800 rounded shadow mt-3">
                <div class="px-4 py-2 border-b text-sm font-medium">Add a line item</div>
                <div class="p-4 grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                    <div class="sm:col-span-5">
                        <label class="block text-xs text-muted-foreground mb-1">Description</label>
                        <input v-model="newItem.description" type="text" class="w-full border rounded px-2 py-1 text-sm" placeholder="Item description" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-muted-foreground mb-1">Qty</label>
                        <input v-model.number="newItem.quantity" type="number" min="0.01" step="0.01" class="w-full border rounded px-2 py-1 text-sm text-right" />
                    </div>
                    <div class="sm:col-span-1">
                        <label class="block text-xs text-muted-foreground mb-1">Unit</label>
                        <input v-model="newItem.unit" type="text" class="w-full border rounded px-2 py-1 text-sm" placeholder="pcs" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-muted-foreground mb-1">Unit price</label>
                        <input v-model.number="newItem.unit_price" type="number" min="0" step="0.01" class="w-full border rounded px-2 py-1 text-sm text-right" />
                    </div>
                    <div class="sm:col-span-1">
                        <label class="block text-xs text-muted-foreground mb-1">Disc %</label>
                        <input v-model.number="newItem.discount_percent" type="number" min="0" max="100" step="0.01" class="w-full border rounded px-2 py-1 text-sm text-right" />
                    </div>
                    <div class="sm:col-span-1">
                        <button @click="addItem" :disabled="addingItem || !newItem.description.trim()" class="w-full px-3 py-1.5 bg-indigo-600 text-white rounded hover:bg-indigo-700 text-sm disabled:opacity-50 flex items-center justify-center gap-1">
                            <Plus class="w-3 h-3" /> Add
                        </button>
                    </div>
                </div>
                <div class="px-4 pb-3 text-xs text-muted-foreground">
                    Select a product to pre-fill:
                    <select v-model="newItem.product_id" @change="onProductSelect" class="ml-2 border rounded px-2 py-1 text-xs">
                        <option value="">— none —</option>
                        <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }}</option>
                    </select>
                    <span class="ml-3">
                        Line total preview: <strong>{{ formatMoney(addLinePreview, invoice.currency) }}</strong>
                    </span>
                </div>
            </div>
        </div>

        <!-- Payments -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-semibold">Payments ({{ invoice.payments.length }})</h2>
            </div>

            <div v-if="invoice.payments.length === 0" class="bg-white dark:bg-gray-800 rounded shadow p-6 text-center text-muted-foreground mb-3">
                No payments yet.
            </div>

            <div v-else class="bg-white dark:bg-gray-800 rounded shadow overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700 text-left">
                        <tr>
                            <th class="px-4 py-2">Reference</th>
                            <th class="px-4 py-2">Date</th>
                            <th class="px-4 py-2">Method</th>
                            <th class="px-4 py-2">Ref #</th>
                            <th class="px-4 py-2">Notes</th>
                            <th class="px-4 py-2 text-right">Amount</th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="p in invoice.payments" :key="p.id" class="border-t">
                            <td class="px-4 py-2 font-medium">{{ p.reference }}</td>
                            <td class="px-4 py-2">{{ formatDate(p.payment_date) }}</td>
                            <td class="px-4 py-2">{{ p.method_label }}</td>
                            <td class="px-4 py-2">{{ p.reference_number ?? '—' }}</td>
                            <td class="px-4 py-2 text-xs text-muted-foreground">{{ p.notes || '—' }}</td>
                            <td class="px-4 py-2 text-right font-medium whitespace-nowrap text-green-700">
                                {{ formatMoney(p.amount, p.currency) }}
                            </td>
                            <td class="px-4 py-2 text-right">
                                <button @click="deletePayment(p)" class="text-xs text-red-600 hover:underline">Delete</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Notes / terms / payment instructions -->
        <div v-if="invoice.notes || invoice.terms || invoice.payment_instructions" class="grid md:grid-cols-3 gap-4">
            <div v-if="invoice.notes" class="bg-white dark:bg-gray-800 rounded shadow p-5">
                <h2 class="font-semibold mb-2">Notes</h2>
                <p class="text-sm whitespace-pre-line">{{ invoice.notes }}</p>
            </div>
            <div v-if="invoice.terms" class="bg-white dark:bg-gray-800 rounded shadow p-5">
                <h2 class="font-semibold mb-2">Terms</h2>
                <p class="text-sm whitespace-pre-line">{{ invoice.terms }}</p>
            </div>
            <div v-if="invoice.payment_instructions" class="bg-white dark:bg-gray-800 rounded shadow p-5">
                <h2 class="font-semibold mb-2">Payment instructions</h2>
                <p class="text-sm whitespace-pre-line">{{ invoice.payment_instructions }}</p>
            </div>
        </div>

        <!-- Send modal -->
        <div v-if="showSendModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" @click.self="showSendModal = false">
            <div class="bg-white dark:bg-gray-800 rounded shadow-lg w-full max-w-md p-6">
                <h2 class="text-lg font-semibold mb-4">Send invoice to client</h2>
                <p class="text-sm text-muted-foreground mb-4">
                    The invoice will be attached as a PDF.
                </p>
                <div>
                    <label class="block text-sm font-medium mb-1">Send to</label>
                    <input v-model="sendTo" type="email" class="w-full border rounded px-3 py-2" placeholder="client@example.com" @keydown.enter="submitSend" />
                </div>
                <div class="flex justify-end gap-2 mt-6">
                    <button @click="showSendModal = false" class="px-4 py-2 border rounded">Cancel</button>
                    <button @click="submitSend" :disabled="!sendTo.trim()" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 disabled:opacity-50">Send</button>
                </div>
            </div>
        </div>

        <!-- Cancel modal -->
        <div v-if="showCancelModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" @click.self="showCancelModal = false">
            <div class="bg-white dark:bg-gray-800 rounded shadow-lg w-full max-w-md p-6">
                <h2 class="text-lg font-semibold mb-4">Cancel invoice</h2>
                <p class="text-sm text-muted-foreground mb-3">Record why this invoice is being cancelled.</p>
                <textarea v-model="cancelReason" rows="3" class="w-full border rounded px-3 py-2" placeholder="e.g. Duplicate invoice." />
                <div class="flex justify-end gap-2 mt-4">
                    <button @click="showCancelModal = false" class="px-4 py-2 border rounded">Cancel</button>
                    <button @click="submitCancel" :disabled="!cancelReason.trim()" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 disabled:opacity-50">Cancel invoice</button>
                </div>
            </div>
        </div>

        <!-- Record payment modal -->
        <div v-if="showPaymentModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4" @click.self="showPaymentModal = false">
            <div class="bg-white dark:bg-gray-800 rounded shadow-lg w-full max-w-md p-6">
                <h2 class="text-lg font-semibold mb-4">Record payment</h2>
                <div class="space-y-3">
                    <div>
                        <label class="block text-sm font-medium mb-1">Amount ({{ invoice.currency }})</label>
                        <input v-model.number="paymentForm.amount" type="number" min="0.01" step="0.01" class="w-full border rounded px-3 py-2" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Payment date</label>
                        <input v-model="paymentForm.payment_date" type="date" class="w-full border rounded px-3 py-2" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Method</label>
                        <select v-model="paymentForm.method" class="w-full border rounded px-3 py-2">
                            <option v-for="m in methodOptions" :key="m.value" :value="m.value">{{ m.label }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Reference #</label>
                        <input v-model="paymentForm.reference_number" type="text" class="w-full border rounded px-3 py-2" placeholder="e.g. bank transaction code" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Notes</label>
                        <textarea v-model="paymentForm.notes" rows="2" class="w-full border rounded px-3 py-2" />
                    </div>
                </div>
                <div class="flex justify-end gap-2 mt-6">
                    <button @click="showPaymentModal = false" class="px-4 py-2 border rounded">Cancel</button>
                    <button @click="submitPayment" :disabled="paymentForm.amount <= 0" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 disabled:opacity-50">
                        Record payment
                    </button>
                </div>
            </div>
        </div>

        <!-- Preview modal -->
        <div
            v-if="showPreviewModal"
            class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
            @click.self="showPreviewModal = false"
        >
            <div class="bg-white dark:bg-gray-800 rounded shadow-lg w-full max-w-4xl h-[90vh] flex flex-col">
                <div class="flex items-center justify-between px-4 py-3 border-b">
                    <h2 class="font-semibold">Preview — {{ invoice.reference }}</h2>
                    <div class="flex items-center gap-2">
                        <button
                            @click="refreshPreview"
                            class="px-3 py-1.5 border rounded text-sm hover:bg-gray-50 flex items-center gap-1"
                        >
                            <RotateCcw class="w-3.5 h-3.5" /> Refresh
                        </button>
                        <button
                            @click="downloadPdf"
                            class="px-3 py-1.5 border rounded text-sm hover:bg-gray-50 flex items-center gap-1"
                        >
                            <Download class="w-3.5 h-3.5" /> Download
                        </button>
                        <button
                            @click="showPreviewModal = false"
                            class="p-1.5 hover:bg-gray-100 rounded"
                            aria-label="Close"
                        >
                            <X class="w-4 h-4" />
                        </button>
                    </div>
                </div>
                <iframe
                    :key="previewStamp"
                    :src="previewUrl"
                    class="flex-1 w-full rounded-b"
                    title="Invoice PDF preview"
                />
            </div>
        </div>
    </div>
</template>