import type { DeliveryStatus, ProjectStatus, ProjectType, TaskPriority, TaskStatus } from '@/types/project';

export function projectTypeBadge(type: ProjectType): string {
    switch (type) {
        case 'client':
            return 'bg-indigo-100 text-indigo-800';
        case 'internal':
            return 'bg-slate-100 text-slate-800';
        case 'pitch':
            return 'bg-amber-100 text-amber-800';
    }
}

export function projectStatusBadge(status: ProjectStatus): string {
    switch (status) {
        case 'planned':
            return 'bg-gray-100 text-gray-800';
        case 'active':
            return 'bg-blue-100 text-blue-800';
        case 'on_hold':
            return 'bg-amber-100 text-amber-800';
        case 'completed':
            return 'bg-green-100 text-green-800';
        case 'cancelled':
            return 'bg-red-100 text-red-800';
    }
}

export function deliveryStatusBadge(status: DeliveryStatus): string {
    switch (status) {
        case 'not_started':
            return 'bg-gray-100 text-gray-800';
        case 'in_progress':
            return 'bg-blue-100 text-blue-800';
        case 'delivered':
            return 'bg-indigo-100 text-indigo-800';
        case 'accepted':
            return 'bg-green-100 text-green-800';
        case 'rejected':
            return 'bg-red-100 text-red-800';
    }
}

export function taskStatusBadge(status: TaskStatus): string {
    switch (status) {
        case 'todo':
            return 'bg-gray-100 text-gray-800';
        case 'in_progress':
            return 'bg-blue-100 text-blue-800';
        case 'done':
            return 'bg-green-100 text-green-800';
        case 'blocked':
            return 'bg-red-100 text-red-800';
    }
}

export function taskPriorityBadge(priority: TaskPriority): string {
    switch (priority) {
        case 'low':
            return 'bg-gray-100 text-gray-800';
        case 'medium':
            return 'bg-blue-100 text-blue-800';
        case 'high':
            return 'bg-amber-100 text-amber-800';
        case 'urgent':
            return 'bg-red-100 text-red-800';
    }
}

export function formatMoney(amount: string | number | null, currency = 'KES'): string {
    if (amount === null || amount === undefined || amount === '') return '—';
    return `${currency} ${Number(amount).toLocaleString()}`;
}

export function formatDate(date: string | null): string {
    if (!date) return '—';
    return new Date(date).toLocaleDateString('en-KE', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
}

export function formatDuration(minutes: number | null | undefined): string {
    if (minutes === null || minutes === undefined) return '—';
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    if (h === 0) return `${m}m`;
    if (m === 0) return `${h}h`;
    return `${h}h ${m}m`;
}