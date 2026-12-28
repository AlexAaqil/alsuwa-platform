import type { InvoiceStatus } from '@/types/finance';

export function invoiceStatusBadge(status: InvoiceStatus): string {
    switch (status) {
        case 'draft': return 'bg-gray-100 text-gray-800';
        case 'issued': return 'bg-blue-100 text-blue-800';
        case 'partial': return 'bg-amber-100 text-amber-800';
        case 'paid': return 'bg-green-100 text-green-800';
        case 'cancelled': return 'bg-red-100 text-red-800';
    }
}

export function formatMoney(amount: string | number | null | undefined, currency = 'KES'): string {
    if (amount === null || amount === undefined || amount === '') return '—';
    return `${currency} ${Number(amount).toLocaleString('en-KE', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })}`;
}

export function formatDate(date: string | null): string {
    if (!date) return '—';
    return new Date(date).toLocaleDateString('en-KE', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

export function formatQty(qty: string | number | null | undefined): string {
    if (qty === null || qty === undefined) return '1';
    const n = Number(qty);
    return Number.isInteger(n) ? String(n) : n.toFixed(2);
}