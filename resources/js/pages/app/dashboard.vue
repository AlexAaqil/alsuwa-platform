<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';
import { TrendingUp, AlertTriangle, Target, FolderKanban, ArrowDown, ArrowUp } from '@lucide/vue';
import invoiceRoutes from '@/routes/finance/invoices';
import paymentRoutes from '@/routes/finance/payments';
import projectRoutes from '@/routes/projects';
import orderRoutes from '@/routes/sales/orders';
import leadRoutes from '@/routes/crm/leads';
import { reports } from '@/routes';

interface Props {
    stats: {
        revenue_collected: number;
        outstanding_invoices: {
            total: number;
            count: number;
            overdue_total: number;
            overdue_count: number;
        };
        pipeline: { value: number; count: number };
        active_projects: { count: number; staff: number };
    };
    cashFlow: { month: string; label: string; in: number; out: number }[];
    needsAttention: {
        overdue_invoices: { count: number; items: any[] };
        overdue_projects: { count: number; items: any[] };
    };
    recentActivity: {
        payments: any[];
        invoices: any[];
        orders: any[];
    };
}

const props = defineProps<Props>();

function fmt(n: number | string | null | undefined, currency = 'KES'): string {
    if (n === null || n === undefined || n === '') return '—';
    return `${currency} ${Number(n).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function fmtShort(n: number | string | null | undefined): string {
    if (n === null || n === undefined) return '—';
    const num = Number(n);
    if (num >= 1_000_000) return `${(num / 1_000_000).toFixed(1)}M`;
    if (num >= 1_000) return `${(num / 1_000).toFixed(1)}K`;
    return String(num);
}

function fmtDate(d: string | null): string {
    if (!d) return '—';
    return new Date(d).toLocaleDateString('en-KE', { year: 'numeric', month: 'short', day: 'numeric' });
}

const maxCashFlow = Math.max(
    1,
    ...props.cashFlow.map((m) => Math.max(m.in, m.out)),
);
</script>

<template>
    <Head title="Dashboard" />

    <AppPageHeader resourceName="Dashboard">
        <template #subheading>
            Alsuwa at a glance ·
            <Link :href="reports()" class="text-indigo-600 dark:text-indigo-200 hover:underline">
                Reports
            </Link>
        </template>
    </AppPageHeader>

    <!-- Stat cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <!-- Revenue -->
        <div class="bg-white dark:bg-gray-900 rounded shadow p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="text-xs text-muted-foreground dark:text-gray-100 uppercase tracking-wide">Revenue collected · this month</div>
                <TrendingUp class="w-5 h-5 text-green-600" />
            </div>
            <div class="text-2xl font-semibold text-green-600">
                {{ fmt(stats.revenue_collected) }}
            </div>
            <div class="text-xs text-muted-foreground dark:text-gray-100 mt-2">
                All payments received this month
            </div>
        </div>

        <!-- Outstanding invoices -->
        <div class="bg-white dark:bg-gray-900 rounded shadow p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="text-xs text-muted-foreground dark:text-gray-100 uppercase tracking-wide">Outstanding</div>
                <AlertTriangle class="w-5 h-5" :class="stats.outstanding_invoices.overdue_count > 0 ? 'text-red-600' : 'text-amber-600'" />
            </div>
            <div class="text-2xl font-semibold text-amber-700">
                {{ fmt(stats.outstanding_invoices.total) }}
            </div>
            <div class="text-xs text-muted-foreground dark:text-gray-100 mt-2">
                {{ stats.outstanding_invoices.count }} invoice{{ stats.outstanding_invoices.count === 1 ? '' : 's' }}
                <span v-if="stats.outstanding_invoices.overdue_count > 0" class="text-red-600 font-medium">
                    · {{ stats.outstanding_invoices.overdue_count }} overdue ({{ fmt(stats.outstanding_invoices.overdue_total) }})
                </span>
            </div>
        </div>

        <!-- Pipeline -->
        <div class="bg-white dark:bg-gray-900 rounded shadow p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="text-xs text-muted-foreground dark:text-gray-100 uppercase tracking-wide">Open pipeline</div>
                <Target class="w-5 h-5 text-indigo-600 dark:text-indigo-200" />
            </div>
            <div class="text-2xl font-semibold text-indigo-700 dark:text-indigo-200">
                {{ fmt(stats.pipeline.value) }}
            </div>
            <div class="text-xs text-muted-foreground dark:text-gray-100 mt-2">
                {{ stats.pipeline.count }} lead{{ stats.pipeline.count === 1 ? '' : 's' }} in play
            </div>
        </div>

        <!-- Active projects -->
        <div class="bg-white dark:bg-gray-900 rounded shadow p-5">
            <div class="flex items-center justify-between mb-3">
                <div class="text-xs text-muted-foreground dark:text-gray-100 uppercase tracking-wide">Active projects</div>
                <FolderKanban class="w-5 h-5 text-blue-600 dark:text-indigo-200" />
            </div>
            <div class="text-2xl font-semibold text-blue-700 dark:text-indigo-200">
                {{ stats.active_projects.count }}
            </div>
            <div class="text-xs text-muted-foreground dark:text-gray-100 mt-2">
                {{ stats.active_projects.staff }} staff logged time (last 30 days)
            </div>
        </div>
    </div>

    <!-- Cash flow chart -->
    <div class="bg-white dark:bg-gray-900 rounded shadow p-6 mb-8">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold">Cash in vs out · last 12 months</h2>
            <div class="flex items-center gap-4 text-xs">
                <span class="flex items-center gap-1">
                    <span class="inline-block w-3 h-3 bg-green-600 rounded-sm"></span> In
                </span>
                <span class="flex items-center gap-1">
                    <span class="inline-block w-3 h-3 bg-red-500 rounded-sm"></span> Out
                </span>
            </div>
        </div>

        <div class="flex items-end gap-2 h-56 overflow-x-auto">
            <div
                v-for="m in cashFlow"
                :key="m.month"
                class="flex-1 min-w-[40px] flex flex-col items-center justify-end h-full"
            >
                <div class="flex items-end gap-1 h-full w-full">
                    <div
                        class="flex-1 bg-green-500 rounded-t transition-all"
                        :style="{ height: `${Math.max(2, (m.in / maxCashFlow) * 100)}%` }"
                        :title="`${m.label}: In ${fmt(m.in)}`"
                    ></div>
                    <div
                        class="flex-1 bg-red-500 rounded-t transition-all"
                        :style="{ height: `${Math.max(2, (m.out / maxCashFlow) * 100)}%` }"
                        :title="`${m.label}: Out ${fmt(m.out)}`"
                    ></div>
                </div>
                <div class="text-[10px] text-muted-foreground mt-1 text-center">
                    {{ m.label.split(' ')[0] }}
                </div>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-4 mt-4 pt-4 border-t text-sm">
            <div>
                <div class="text-muted-foreground dark:text-gray-100 text-xs uppercase">Total in</div>
                <div class="font-semibold text-green-600">
                    {{ fmt(cashFlow.reduce((s, m) => s + m.in, 0)) }}
                </div>
            </div>
            <div>
                <div class="text-muted-foreground dark:text-gray-100 text-xs uppercase">Total out</div>
                <div class="font-semibold text-red-700">
                    {{ fmt(cashFlow.reduce((s, m) => s + m.out, 0)) }}
                </div>
            </div>
            <div>
                <div class="text-muted-foreground dark:text-gray-100 text-xs uppercase">Net</div>
                <div class="font-semibold"
                    :class="cashFlow.reduce((s, m) => s + m.in - m.out, 0) >= 0 ? 'text-green-700' : 'text-red-700'">
                    {{ fmt(cashFlow.reduce((s, m) => s + m.in - m.out, 0)) }}
                </div>
            </div>
        </div>
    </div>

    <!-- Needs attention + Recent activity -->
    <div class="grid lg:grid-cols-3 gap-6 mb-8">
        <!-- Needs attention -->
        <div class="lg:col-span-2 space-y-4">
            <h2 class="text-lg font-semibold">Needs attention</h2>

            <!-- Overdue invoices -->
            <div class="bg-white dark:bg-gray-900 rounded shadow">
                <div class="flex items-center justify-between p-4 border-b">
                    <div class="flex items-center gap-2">
                        <AlertTriangle class="w-4 h-4 text-red-600" />
                        <h3 class="font-medium">Overdue invoices</h3>
                        <span v-if="needsAttention.overdue_invoices.count > 0"
                            class="text-xs bg-red-100 text-red-800 px-2 py-0.5 rounded">
                            {{ needsAttention.overdue_invoices.count }}
                        </span>
                    </div>
                    <Link :href="invoiceRoutes.index()" class="text-xs text-indigo-600 dark:text-indigo-200 hover:underline">
                        View all →
                    </Link>
                </div>

                <div v-if="needsAttention.overdue_invoices.items.length === 0" class="p-6 text-center text-sm text-muted-foreground">
                    No overdue invoices 🎉
                </div>

                <table v-else class="w-full text-sm">
                    <tbody>
                        <tr v-for="inv in needsAttention.overdue_invoices.items" :key="inv.uuid" class="border-t">
                            <td class="px-4 py-2">
                                <Link :href="invoiceRoutes.show(inv.uuid).url" class="text-indigo-600 dark:text-indigo-200 hover:underline font-medium">
                                    {{ inv.reference }}
                                </Link>
                                <div class="text-xs text-muted-foreground">{{ inv.client }}</div>
                            </td>
                            <td class="px-4 py-2 text-right font-medium text-amber-700 whitespace-nowrap">
                                {{ fmt(inv.balance_due, inv.currency) }}
                            </td>
                            <td class="px-4 py-2 text-right text-xs text-red-600 whitespace-nowrap">
                                {{ inv.days_overdue }} day{{ inv.days_overdue === 1 ? '' : 's' }} late
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Overdue projects -->
            <div class="bg-white dark:bg-gray-900 rounded shadow">
                <div class="flex items-center justify-between p-4 border-b">
                    <div class="flex items-center gap-2">
                        <AlertTriangle class="w-4 h-4 text-amber-600" />
                        <h3 class="font-medium">Overdue projects</h3>
                        <span v-if="needsAttention.overdue_projects.count > 0"
                            class="text-xs bg-amber-100 text-amber-800 px-2 py-0.5 rounded">
                            {{ needsAttention.overdue_projects.count }}
                        </span>
                    </div>
                    <Link :href="projectRoutes.index()" class="text-xs text-indigo-600 dark:text-indigo-200 hover:underline">
                        View all →
                    </Link>
                </div>

                <div v-if="needsAttention.overdue_projects.items.length === 0" class="p-6 text-center text-sm text-muted-foreground">
                    No overdue projects 🎉
                </div>

                <table v-else class="w-full text-sm">
                    <tbody>
                        <tr v-for="p in needsAttention.overdue_projects.items" :key="p.uuid" class="border-t">
                            <td class="px-4 py-2">
                                <Link :href="projectRoutes.show(p.uuid).url" class="text-indigo-600 dark:text-indigo-200 hover:underline font-medium">
                                    {{ p.name }}
                                </Link>
                                <div class="text-xs text-muted-foreground">{{ p.client || '—' }}</div>
                            </td>
                            <td class="px-4 py-2 text-right text-xs text-red-600 whitespace-nowrap">
                                {{ p.days_overdue }} day{{ p.days_overdue === 1 ? '' : 's' }} late
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent activity -->
        <div class="space-y-4">
            <h2 class="text-lg font-semibold">Recent activity</h2>

            <!-- Recent payments -->
            <div class="bg-white dark:bg-gray-900 rounded shadow">
                <div class="p-4 border-b text-sm font-medium">Recent payments</div>
                <div v-if="recentActivity.payments.length === 0" class="p-4 text-xs text-muted-foreground">No recent payments</div>
                <div v-else class="divide-y">
                    <Link
                        v-for="p in recentActivity.payments"
                        :key="p.uuid"
                        :href="paymentRoutes.edit(p.uuid).url"
                        class="block p-3 hover:bg-gray-50 dark:hover:bg-gray-700"
                    >
                        <div class="flex justify-between text-sm">
                            <span class="font-medium">{{ p.company }}</span>
                            <span class="font-medium text-green-600">{{ fmt(p.amount, p.currency) }}</span>
                        </div>
                        <div class="text-xs text-muted-foreground">{{ p.reference }} · {{ fmtDate(p.date) }}</div>
                    </Link>
                </div>
            </div>

            <!-- Recent invoices -->
            <div class="bg-white dark:bg-gray-900 rounded shadow">
                <div class="p-4 border-b text-sm font-medium">Recent invoices</div>
                <div v-if="recentActivity.invoices.length === 0" class="p-4 text-xs text-muted-foreground">No recent invoices</div>
                <div v-else class="divide-y">
                    <Link
                        v-for="inv in recentActivity.invoices"
                        :key="inv.uuid"
                        :href="invoiceRoutes.show(inv.uuid).url"
                        class="block p-3 hover:bg-gray-50 dark:hover:bg-gray-700"
                    >
                        <div class="flex justify-between text-sm">
                            <span class="font-medium">{{ inv.reference }}</span>
                            <span class="font-medium">{{ fmt(inv.total, inv.currency) }}</span>
                        </div>
                        <div class="text-xs text-muted-foreground">{{ inv.client }} · {{ inv.status_label }}</div>
                    </Link>
                </div>
            </div>

            <!-- Recent orders -->
            <div class="bg-white dark:bg-gray-900 rounded shadow">
                <div class="p-4 border-b text-sm font-medium">Recent orders</div>
                <div v-if="recentActivity.orders.length === 0" class="p-4 text-xs text-muted-foreground">No recent orders</div>
                <div v-else class="divide-y">
                    <Link
                        v-for="o in recentActivity.orders"
                        :key="o.uuid"
                        :href="orderRoutes.show(o.uuid).url"
                        class="block p-3 hover:bg-gray-50 dark:hover:bg-gray-700"
                    >
                        <div class="flex justify-between text-sm">
                            <span class="font-medium">{{ o.reference }}</span>
                            <span class="font-medium">{{ fmt(o.total, o.currency) }}</span>
                        </div>
                        <div class="text-xs text-muted-foreground">{{ o.client }} · {{ o.status_label }}</div>
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>