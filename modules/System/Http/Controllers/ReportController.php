<?php

namespace Modules\System\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CRM\Enums\LeadStage;
use Modules\CRM\Models\Lead;
use Modules\Finance\Models\Expense;
use Modules\Finance\Models\Invoice;
use Modules\Finance\Models\Payment;
use Modules\Project\Models\Project;
use Modules\Sale\Models\Order;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $year = $request->integer('year') ?: now()->year;

        return Inertia::render('app/reports', [
            'year' => $year,
            'years' => $this->availableYears(),
            'revenueByMonth' => $this->revenueByMonth($year),
            'expensesByCategory' => $this->expensesByCategory($year),
            'projectProfitability' => $this->projectProfitability(),
            'arAging' => $this->arAging(),
            'salesFunnel' => $this->salesFunnel(),
        ]);
    }

    private function availableYears(): array
    {
        $paymentYears = Payment::query()
            ->get(['payment_date'])
            ->pluck('payment_date')
            ->map(fn ($d) => $d?->year)
            ->filter()
            ->unique();

        $expenseYears = Expense::query()
            ->get(['expense_date'])
            ->pluck('expense_date')
            ->map(fn ($d) => $d?->year)
            ->filter()
            ->unique();

        $years = $paymentYears->merge($expenseYears)
            ->push(now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return $years;
    }

    private function revenueByMonth(int $year): array
    {
        $start = "{$year}-01-01";
        $end = "{$year}-12-31";

        $payments = Payment::query()
            ->whereBetween('payment_date', [$start, $end])
            ->get(['payment_date', 'amount'])
            ->groupBy(fn ($p) => $p->payment_date->format('Y-m'))
            ->map(fn ($g) => (float) $g->sum('amount'));

        $invoiced = Invoice::query()
            ->whereBetween('issue_date', [$start, $end])
            ->where('status', '!=', 'cancelled')
            ->get(['issue_date', 'total'])
            ->groupBy(fn ($i) => $i->issue_date->format('Y-m'))
            ->map(fn ($g) => (float) $g->sum('total'));

        $expenses = Expense::query()
            ->whereBetween('expense_date', [$start, $end])
            ->get(['expense_date', 'amount'])
            ->groupBy(fn ($e) => $e->expense_date->format('Y-m'))
            ->map(fn ($g) => (float) $g->sum('amount'));

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $key = sprintf('%04d-%02d', $year, $m);
            $label = date('M', mktime(0, 0, 0, $m, 1, $year));
            $months[] = [
                'month' => $key,
                'label' => $label,
                'invoiced' => round($invoiced->get($key, 0), 2),
                'collected' => round($payments->get($key, 0), 2),
                'expenses' => round($expenses->get($key, 0), 2),
                'profit' => round($payments->get($key, 0) - $expenses->get($key, 0), 2),
            ];
        }

        return $months;
    }

    private function expensesByCategory(int $year): array
    {
        $start = "{$year}-01-01";
        $end = "{$year}-12-31";

        return Expense::query()
            ->with('category:id,name')
            ->whereBetween('expense_date', [$start, $end])
            ->get()
            ->groupBy('expense_category_id')
            ->map(fn ($group) => [
                'category' => $group->first()->category?->name ?? 'Uncategorized',
                'total' => round((float) $group->sum('amount'), 2),
                'count' => $group->count(),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();
    }

    private function projectProfitability(): array
    {
        return Project::query()
            ->where('is_active', true)
            ->whereIn('project_type', ['client'])
            ->with('company:id,uuid,name')
            ->orderByDesc('project_value')
            ->take(20)
            ->get()
            ->map(function (Project $p) {
                $expenses = Expense::where('project_id', $p->id)->sum('amount');
                $value = (float) ($p->project_value ?? 0);
                $cost = (float) ($p->project_cost ?? 0) + (float) $expenses;
                $profit = $value - $cost;
                $margin = $value > 0 ? round(($profit / $value) * 100, 1) : 0;

                return [
                    'id' => $p->id,
                    'uuid' => $p->uuid,
                    'name' => $p->name,
                    'client' => $p->company?->name ?? '—',
                    'value' => round($value, 2),
                    'cost' => round($cost, 2),
                    'profit' => round($profit, 2),
                    'margin' => $margin,
                    'currency' => $p->currency,
                ];
            })
            ->all();
    }

    private function arAging(): array
    {
        $invoices = Invoice::query()
            ->with('company:id,uuid,name')
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->where('balance_due', '>', 0)
            ->get();

        $buckets = [
            'current' => ['label' => 'Not yet due', 'total' => 0, 'count' => 0, 'items' => []],
            '1_30' => ['label' => '1–30 days', 'total' => 0, 'count' => 0, 'items' => []],
            '31_60' => ['label' => '31–60 days', 'total' => 0, 'count' => 0, 'items' => []],
            '61_90' => ['label' => '61–90 days', 'total' => 0, 'count' => 0, 'items' => []],
            '90_plus' => ['label' => '90+ days', 'total' => 0, 'count' => 0, 'items' => []],
        ];

        $today = now()->startOfDay();

        foreach ($invoices as $inv) {
            $due = $inv->due_date;
            $daysLate = $due ? (int) $due->startOfDay()->diffInDays($today, false) : 0;

            if ($daysLate <= 0) {
                $key = 'current';
            } elseif ($daysLate <= 30) {
                $key = '1_30';
            } elseif ($daysLate <= 60) {
                $key = '31_60';
            } elseif ($daysLate <= 90) {
                $key = '61_90';
            } else {
                $key = '90_plus';
            }

            $buckets[$key]['total'] += (float) $inv->balance_due;
            $buckets[$key]['count']++;
            $buckets[$key]['items'][] = [
                'reference' => $inv->reference,
                'client' => $inv->company?->name ?? '—',
                'balance_due' => $inv->balance_due,
                'currency' => $inv->currency,
                'due_date' => $due?->toDateString(),
                'days_late' => max(0, $daysLate),
            ];
        }

        return array_map(fn ($b) => array_merge($b, [
            'total' => round($b['total'], 2),
            'items' => array_slice($b['items'], 0, 5),  // top 5 per bucket
        ]), $buckets);
    }

    private function salesFunnel(): array
    {
        $stages = collect(LeadStage::cases())->map(function (LeadStage $stage) {
            $count = Lead::where('pipeline_stage', $stage->value)
                ->where('is_active', true)
                ->count();

            return [
                'stage' => $stage->value,
                'label' => $stage->label(),
                'color' => $stage->color(),
                'count' => $count,
            ];
        })->values()->all();

        $totalActive = Lead::whereNotIn('pipeline_stage', ['customer', 'lost'])
            ->where('is_active', true)
            ->count();

        $won = Lead::where('pipeline_stage', 'customer')
            ->where('is_active', true)
            ->count();

        $winRate = $totalActive + $won > 0
            ? round(($won / ($totalActive + $won)) * 100, 1)
            : 0;

        return [
            'stages' => $stages,
            'total_active' => $totalActive,
            'won' => $won,
            'win_rate' => $winRate,
        ];
    }
}