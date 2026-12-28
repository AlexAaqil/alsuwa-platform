import type { OrderStatus } from '@/types/sales';

export function orderStatusBadge(status: OrderStatus): string {
    switch (status) {
        case 'pending': return 'bg-amber-100 text-amber-800';
        case 'in_progress': return 'bg-blue-100 text-blue-800';
        case 'delivered': return 'bg-green-100 text-green-800';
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