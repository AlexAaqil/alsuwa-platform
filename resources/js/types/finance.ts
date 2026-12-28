export type InvoiceStatus = 'draft' | 'issued' | 'partial' | 'paid' | 'cancelled';

export type PaymentMethod = 'cash' | 'bank_transfer' | 'cheque' | 'mpesa' | 'card' | 'other';

export interface InvoiceStatusOption {
    value: InvoiceStatus;
    label: string;
    color: string;
    is_terminal: boolean;
}

export interface FinanceOptions {
    statuses: InvoiceStatusOption[];
}

export interface PaymentMethodOption {
    value: PaymentMethod;
    label: string;
}

export interface Invoice {
    id: number;
    uuid: string;
    reference: string;
    title: string;
    description: string | null;
    status: InvoiceStatus;
    status_label: string;
    status_color: string;
    is_editable: boolean;
    is_overdue: boolean;
    issue_date: string;
    due_date: string;
    subtotal: string;
    discount_total: string;
    tax_rate: string;
    tax_amount: string;
    total: string;
    amount_paid: string;
    balance_due: string;
    currency: string;
    notes: string | null;
    terms: string | null;
    payment_instructions: string | null;
    company: { id: number; uuid: string; name: string; email: string | null } | null;
    lead: { id: number; uuid: string; full_name: string; email: string | null } | null;
    order: { id: number; uuid: string; reference: string } | null;
    quotation: { id: number; uuid: string; reference: string } | null;
    project: { id: number; uuid: string; name: string } | null;
    sent_at: string | null;
    last_sent_at: string | null;
    sent_count: number;
    sent_to: string | null;
    paid_at: string | null;
    cancelled_at: string | null;
    cancellation_reason: string | null;
    created_at: string | null;
}

export interface InvoiceItem {
    id: number;
    invoice_id: number;
    product_id: number | null;
    description: string;
    quantity: string;
    unit: string | null;
    unit_price: string;
    discount_percent: string;
    line_total: string;
    sort_order: number;
    product?: { id: number; uuid: string; name: string } | null;
}

export interface Payment {
    id: number;
    uuid: string;
    reference: string;
    invoice_id: number | null;
    company_id: number | null;
    amount: string;
    currency: string;
    payment_date: string;
    method: PaymentMethod;
    method_label: string;
    reference_number: string | null;
    notes: string | null;
    invoice?: { id: number; uuid: string; reference: string } | null;
    company?: { id: number; uuid: string; name: string } | null;
    recorded_by: { id: number; name: string } | null;
    created_at: string | null;
}

export interface InvoiceDetail extends Invoice {
    items: InvoiceItem[];
    payments: Payment[];
}

export interface Expense {
    id: number;
    uuid: string;
    reference: string;
    expense_date: string;
    expense_category_id: number | null;
    vendor: string | null;
    description: string;
    amount: string;
    currency: string;
    payment_method: string | null;
    reference_number: string | null;
    notes: string | null;
    category?: { id: number; uuid: string; name: string } | null;
    project?: { id: number; uuid: string; name: string } | null;
    recorded_by: { id: number; name: string } | null;
    created_at: string | null;
}

export interface ExpenseCategory {
    id: number;
    uuid: string;
    name: string;
    slug: string;
    description: string | null;
    is_active: boolean;
    expenses_count?: number;
}

export interface InvoiceDefaults {
    issue_date: string;
    due_date: string;
    tax_rate: number;
    currency: string;
    company_id: number | null;
}

export interface PaymentDefaults {
    payment_date: string;
    currency: string;
    method: PaymentMethod;
    invoice_id: number | null;
    company_id: number | null;
}

export interface ExpenseDefaults {
    expense_date: string;
    currency: string;
}

export interface InvoiceOption {
    id: number;
    uuid: string;
    reference: string;
    title: string;
    balance_due: string;
    currency: string;
}

export interface ProductOption {
    id: number;
    uuid: string;
    name: string;
    unit_price: string | null;
    currency: string;
}