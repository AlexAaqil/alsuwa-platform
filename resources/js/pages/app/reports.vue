<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import AppPageHeader from '@/components/custom/AppPageHeader.vue';

interface Props {
    year: number;
    years: number[];
    revenueByMonth: { month: string; label: string; invoiced: number; collected: number; expenses: number; profit: number }[];
    expensesByCategory: { category: string; total: number; count: number }[];
    projectProfitability: {
        id: number; uuid: string; name: string; client: string;
        value: number; cost: number; profit: number; margin: number; currency: string;
    }[];
    arAging: Record<string, {
        label: string; total: number; count: number;
        items: { reference: string; client: string; balance_due: string; currency: string; due_date: string | null; days_late: number }[];
    }>;
    salesFunnel: {
        stages: { stage: string; label: string; color: string; count: number }[];
        total_active: number; won: number; win_rate: number;
    };
}

const props = defineProps<Props>();

function fmt(n: number | string | null | undefined, currency = 'KES'): string {
    if (n === null || n === undefined || n === '') return '—';
    return `${currency} ${Number(n).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function changeYear(e: Event) {
    const year = Number((e.target as HTMLSelectElement).value);
    router.get('/reports', { year }, { preserveScroll: true, preserveState: true });
}

const agingOrder = ['current', '1_30', '31_60', '61_90', '90_plus'];

const maxMonthly = Math.max(
    1,
    ...props.revenueByMonth.map((m) => Math.max(m.invoiced, m.collected, m.expenses)),
);

const maxExpenseCat = Math.max(1, ...props.expensesByCategory.map((c) => c.total));

const funnelMax = Math.max(1, ...props.salesFunnel.stages.map((s) => s.count));
</script>

<template>
    <Head title="Reports" />

    <div class="flex items-center justify-between mb-6">
        <AppPageHeader
            resourceName="Reports"
            :subheading="`Financial and operational reports · ${year}`"
        />
        <select
            :value="year"
            @change="changeYear"
            class="px-3 py-2 border rounded text-sm"
        >
            <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
        </select>
    </div>

    <!-- Revenue by month -->
    <div class="bg-white dark:bg-gray-800 rounded shadow p-6 mb-8">
        <h2 class="text-lg font-semibold mb-4">Revenue by month · {{ year }}</h2>

        <div class="flex items-end gap-2 h-56 overflow-x-auto mb-4">
            <div v-for="m in revenueByMonth" :key="m.month" class="flex-1 min-w-[40px] flex flex-col items-center justify-end h-full">
                <div class="flex items-end gap-0.5 h-full w-full">
                    <div class="flex-1 bg-blue-500 rounded-t" :style="{ height: `${Math.max(2, (m.invoiced / maxMonthly) * 100)}%` }" :title="`Invoiced: ${fmt(m.invoiced)}`"></div>
                    <div class="flex-1 bg-green-500 rounded-t" :style="{ height: `${Math.max(2, (m.collected / maxMonthly) * 100)}%` }" :title="`Collected: ${fmt(m.collected)}`"></div>
                    <div class="flex-1 bg-red-500 rounded-t" :style="{ height: `${Math.max(2, (m.expenses / maxMonthly) * 100)}%` }" :title="`Expenses: ${fmt(m.expenses)}`"></div>
                </div>
                <div class="text-[10px] text-muted-foreground mt-1">{{ m.label }}</div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-3 py-2 text-left">Month</th>
                        <th class="px-3 py-2 text-right">Invoiced</th>
                        <th class="px-3 py-2 text-right">Collected</th>
                        <th class="px-3 py-2 text-right">Expenses</th>
                        <th class="px-3 py-2 text-right">Profit</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="m in revenueByMonth" :key="m.month" class="border-t">
                        <td class="px-3 py-2">{{ m.label }}</td>
                        <td class="px-3 py-2 text-right">{{ fmt(m.invoiced) }}</td>
                        <td class="px-3 py-2 text-right text-green-700">{{ fmt(m.collected) }}</td>
                        <td class="px-3 py-2 text-right text-red-700">{{ fmt(m.expenses) }}</td>
                        <td class="px-3 py-2 text-right font-medium" :class="m.profit >= 0 ? 'text-green-700' : 'text-red-700'">
                            {{ fmt(m.profit) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6 mb-8">
        <!-- Expenses by category -->
        <div class="bg-white dark:bg-gray-800 rounded shadow p-6">
            <h2 class="text-lg font-semibold mb-4">Expenses by category · {{ year }}</h2>
            <div v-if="expensesByCategory.length === 0" class="text-sm text-muted-foreground">No expenses recorded this year.</div>
            <div v-else class="space-y-3">
                <div v-for="c in expensesByCategory" :key="c.category">
                    <div class="flex justify-between text-sm mb-1">
                        <span class="font-medium">{{ c.category }}</span>
                        <span>{{ fmt(c.total) }}</span>
                    </div>
                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded h-2 overflow-hidden">
                        <div class="bg-red-500 h-full rounded" :style="{ width: `${(c.total / maxExpenseCat) * 100}%` }"></div>
                    </div>
                    <div class="text-xs text-muted-foreground mt-1">{{ c.count }} expense{{ c.count === 1 ? '' : 's' }}</div>
                </div>
            </div>
        </div>

        <!-- Sales funnel -->
        <div class="bg-white dark:bg-gray-800 rounded shadow p-6">
            <h2 class="text-lg font-semibold mb-4">Sales funnel</h2>
            <div class="grid grid-cols-3 gap-4 mb-4 pb-4 border-b">
                <div>
                    <div class="text-xs text-muted-foreground uppercase">Active leads</div>
                    <div class="text-xl font-semibold">{{ salesFunnel.total_active }}</div>
                </div>
                <div>
                    <div class="text-xs text-muted-foreground uppercase">Won</div>
                    <div class="text-xl font-semibold text-green-700">{{ salesFunnel.won }}</div>
                </div>
                <div>
                    <div class="text-xs text-muted-foreground uppercase">Win rate</div>
                    <div class="text-xl font-semibold">{{ salesFunnel.win_rate }}%</div>
                </div>
            </div>
            <div class="space-y-2">
                <div v-for="s in salesFunnel.stages" :key="s.stage" class="flex items-center gap-3">
                    <div class="w-32 text-sm truncate">{{ s.label }}</div>
                    <div class="flex-1 bg-gray-200 dark:bg-gray-700 rounded h-6 overflow-hidden">
                        <div
                            class="h-full rounded flex items-center justify-end pr-2 text-xs text-white font-medium"
                            :class="`bg-${s.color}-500`"
                            :style="{ width: `${(s.count / funnelMax) * 100}%`, minWidth: s.count > 0 ? '30px' : '0' }"
                        >
                            {{ s.count }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- AR Aging -->
    <div class="bg-white dark:bg-gray-800 rounded shadow p-6 mb-8">
        <h2 class="text-lg font-semibold mb-4">Accounts receivable aging</h2>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-4">
            <div v-for="key in agingOrder" :key="key" class="border rounded p-3">
                <div class="text-xs text-muted-foreground uppercase">{{ arAging[key].label }}</div>
                <div class="text-lg font-semibold mt-1" :class="key === 'current' ? 'text-blue-700' : 'text-red-700'">
                    {{ fmt(arAging[key].total) }}
                </div>
                <div class="text-xs text-muted-foreground">{{ arAging[key].count }} invoice{{ arAging[key].count === 1 ? '' : 's' }}</div>
            </div>
        </div>
    </div>

    <!-- Project profitability -->
    <div class="bg-white dark:bg-gray-800 rounded shadow p-6 mb-8">
        <h2 class="text-lg font-semibold mb-4">Project profitability</h2>
        <div v-if="projectProfitability.length === 0" class="text-sm text-muted-foreground">No client projects yet.</div>
        <div v-else class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-3 py-2 text-left">Project</th>
                        <th class="px-3 py-2 text-left">Client</th>
                        <th class="px-3 py-2 text-right">Value</th>
                        <th class="px-3 py-2 text-right">Cost</th>
                        <th class="px-3 py-2 text-right">Profit</th>
                        <th class="px-3 py-2 text-right">Margin</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="p in projectProfitability" :key="p.uuid" class="border-t">
                        <td class="px-3 py-2 font-medium">{{ p.name }}</td>
                        <td class="px-3 py-2">{{ p.client }}</td>
                        <td class="px-3 py-2 text-right">{{ fmt(p.value, p.currency) }}</td>
                        <td class="px-3 py-2 text-right">{{ fmt(p.cost, p.currency) }}</td>
                        <td class="px-3 py-2 text-right font-medium" :class="p.profit >= 0 ? 'text-green-700' : 'text-red-700'">
                            {{ fmt(p.profit, p.currency) }}
                        </td>
                        <td class="px-3 py-2 text-right" :class="p.margin >= 0 ? 'text-green-700' : 'text-red-700'">
                            {{ p.margin }}%
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>