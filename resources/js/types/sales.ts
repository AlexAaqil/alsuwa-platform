export type QuotationStatus = 'draft' | 'sent' | 'accepted' | 'rejected' | 'expired';

export type OrderStatus = 'pending' | 'in_progress' | 'delivered' | 'cancelled';

export interface OrderStatusOption {
    value: OrderStatus;
    label: string;
    color: string;
    is_terminal: boolean;
}

export interface Order {
    id: number;
    uuid: string;
    reference: string;
    title: string;
    description: string | null;
    status: OrderStatus;
    status_label: string;
    status_color: string;
    is_editable: boolean;
    order_date: string;
    expected_delivery: string | null;
    delivered_at: string | null;
    is_overdue: boolean;
    subtotal: string;
    discount_total: string;
    tax_rate: string;
    tax_amount: string;
    total: string;
    currency: string;
    notes: string | null;
    terms: string | null;
    company: { id: number; uuid: string; name: string; email: string; } | null;
    lead: { id: number; uuid: string; full_name: string; email: string; } | null;
    quotation: { id: number; uuid: string; reference: string } | null;
    created_by: { id: number; name: string } | null;
    cancelled_by: { id: number; name: string } | null;
    cancelled_at: string | null;
    cancellation_reason: string | null;
    created_at: string | null;
}

export interface OrderItem {
    id: number;
    order_id: number;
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

export interface OrderDetail extends Order {
    items: OrderItem[];
}

export interface OrderDefaults {
    order_date: string;
    expected_delivery: string;
    tax_rate: number;
    currency: string;
    company_id: number | null;
    lead_id: number | null;
}

export interface OrderOptions {
    statuses: OrderStatusOption[];
}

// Extend SalesOptions to cover both quotation and order statuses
// (or create a separate OrderOptions type — I'll go with separate to avoid mixing)

export interface LinkedOrder {
    id: number;
    uuid: string;
    reference: string;
    status: OrderStatus;
    status_label: string;
}

export interface QuotationStatusOption {
    value: QuotationStatus;
    label: string;
    color: string;
    is_terminal: boolean;
}

export interface SalesOptions {
    statuses: QuotationStatusOption[];
}

export interface QuotationItem {
    id: number;
    quotation_id: number;
    product_id: number | null;
    description: string;
    quantity: string;          // decimal casts come back as strings from Laravel
    unit: string | null;
    unit_price: string;
    discount_percent: string;
    line_total: string;
    sort_order: number;
    product?: { id: number; uuid: string; name: string } | null;
}

export interface Quotation {
    id: number;
    uuid: string;
    reference: string;
    title: string;
    description: string | null;
    status: QuotationStatus;
    status_label: string;
    status_color: string;
    is_editable: boolean;
    issue_date: string;
    valid_until: string | null;
    is_expired: boolean;
    subtotal: string;
    discount_total: string;
    tax_rate: string;
    tax_amount: string;
    total: string;
    currency: string;
    notes: string | null;
    terms: string | null;
    company: { id: number; uuid: string; name: string; email: string; } | null;
    lead: { id: number; uuid: string; full_name: string; email: string; } | null;
    created_by: { id: number; name: string } | null;
    sent_at: string | null;
    accepted_at: string | null;
    rejected_at: string | null;
    created_at: string | null;
}

export interface QuotationDetail extends Quotation {
    items: QuotationItem[];
}

export interface ProductOption {
    id: number;
    uuid: string;
    name: string;
    unit_price: string | null;
    currency: string;
}

export interface CompanyOption {
    id: number;
    uuid: string;
    name: string;
}

export interface LeadOption {
    id: number;
    uuid: string;
    name: string;
}

export interface QuotationDefaults {
    issue_date: string;
    valid_until: string;
    tax_rate: number;
    currency: string;
    company_id: number | null;
    lead_id: number | null;
}