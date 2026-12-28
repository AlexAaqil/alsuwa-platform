<?php

namespace Modules\System\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CRM\Models\Lead;
use Modules\Finance\Models\Expense;
use Modules\Finance\Models\Invoice;
use Modules\Finance\Models\Payment;
use Modules\Project\Models\Project;
use Modules\Sale\Models\Order;

class DashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('app/dashboard', [
            'stats' => $this->stats(),
            'cashFlow' => $this->cashFlow(),
            'needsAttention' => $this->needsAttention(),
            'recentActivity' => $this->recentActivity(),
        ]);
    }

    private function stats(): array
    {
        $startOfMonth = now()->startOfMonth()->toDateString();
        $endOfMonth = now()->endOfMonth()->toDateString();

        // Revenue collected this month — all payments received (attached + standalone)
        $revenueCollected = (float) Payment::query()
            ->whereBetween('payment_date', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        // Outstanding invoices — sum of balance_due + count
        $outstandingQuery = Invoice::query()
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->where('balance_due', '>', 0);

        $outstandingTotal = (float) (clone $outstandingQuery)->sum('balance_due');
        $outstandingCount = (clone $outstandingQuery)->count();

        $overdueQuery = Invoice::query()
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->where('balance_due', '>', 0)
            ->where('due_date', '<', now()->toDateString());

        $overdueTotal = (float) (clone $overdueQuery)->sum('balance_due');
        $overdueCount = (clone $overdueQuery)->count();

        // Open pipeline — leads not yet won/lost
        $openPipeline = Lead::query()
            ->whereNotIn('pipeline_stage', ['customer', 'lost'])
            ->where('is_active', true);

        $pipelineValue = (float) (clone $openPipeline)->sum('estimated_value');
        $pipelineCount = (clone $openPipeline)->count();

        // Active projects + distinct staff working on them (last 30 days)
        $activeProjects = Project::query()
            ->whereIn('status', ['active', 'on_hold'])
            ->where('is_active', true)
            ->count();

        $staffOnProjects = (int) DB::table('project_time_logs')
            ->join('projects', 'projects.id', '=', 'project_time_logs.project_id')
            ->whereIn('projects.status', ['active', 'on_hold'])
            ->where('projects.is_active', true)
            ->whereDate('project_time_logs.log_date', '>=', now()->subDays(30)->toDateString())
            ->distinct('project_time_logs.user_id')
            ->count('project_time_logs.user_id');

        return [
            'revenue_collected' => round($revenueCollected, 2),
            'outstanding_invoices' => [
                'total' => round($outstandingTotal, 2),
                'count' => $outstandingCount,
                'overdue_total' => round($overdueTotal, 2),
                'overdue_count' => $overdueCount,
            ],
            'pipeline' => [
                'value' => round($pipelineValue, 2),
                'count' => $pipelineCount,
            ],
            'active_projects' => [
                'count' => $activeProjects,
                'staff' => $staffOnProjects,
            ],
        ];
    }

    private function cashFlow(): array
    {
        // Last 12 months including current
        $start = now()->subMonths(11)->startOfMonth();

        $payments = Payment::query()
            ->where('payment_date', '>=', $start->toDateString())
            ->get(['payment_date', 'amount'])
            ->groupBy(fn ($p) => $p->payment_date->format('Y-m'))
            ->map(fn ($group) => (float) $group->sum('amount'));

        $expenses = Expense::query()
            ->where('expense_date', '>=', $start->toDateString())
            ->get(['expense_date', 'amount'])
            ->groupBy(fn ($e) => $e->expense_date->format('Y-m'))
            ->map(fn ($group) => (float) $group->sum('amount'));

        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $key = $date->format('Y-m');
            $months[] = [
                'month' => $key,
                'label' => $date->format('M Y'),
                'in' => round($payments->get($key, 0), 2),
                'out' => round($expenses->get($key, 0), 2),
            ];
        }

        return $months;
    }

    private function needsAttention(): array
    {
        // Overdue invoices
        $overdueInvoices = Invoice::query()
            ->with('company:id,uuid,name')
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->where('balance_due', '>', 0)
            ->where('due_date', '<', now()->toDateString())
            ->orderBy('due_date')
            ->take(5)
            ->get()
            ->map(fn (Invoice $inv) => [
                'id' => $inv->id,
                'uuid' => $inv->uuid,
                'reference' => $inv->reference,
                'client' => $inv->company?->name ?? '—',
                'balance_due' => $inv->balance_due,
                'currency' => $inv->currency,
                'due_date' => $inv->due_date?->toDateString(),
                'days_overdue' => (int) $inv->due_date?->diffInDays(now()),
            ]);

        $overdueInvoiceCount = Invoice::query()
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->where('balance_due', '>', 0)
            ->where('due_date', '<', now()->toDateString())
            ->count();

        // Overdue projects
        $overdueProjects = Project::query()
            ->with('company:id,uuid,name')
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->where('is_active', true)
            ->where('deadline', '<', now()->toDateString())
            ->orderBy('deadline')
            ->take(5)
            ->get()
            ->map(fn (Project $p) => [
                'id' => $p->id,
                'uuid' => $p->uuid,
                'name' => $p->name,
                'client' => $p->company?->name,
                'deadline' => $p->deadline?->toDateString(),
                'days_overdue' => (int) $p->deadline?->diffInDays(now()),
            ]);

        $overdueProjectCount = Project::query()
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->where('is_active', true)
            ->where('deadline', '<', now()->toDateString())
            ->count();

        return [
            'overdue_invoices' => [
                'count' => $overdueInvoiceCount,
                'items' => $overdueInvoices,
            ],
            'overdue_projects' => [
                'count' => $overdueProjectCount,
                'items' => $overdueProjects,
            ],
        ];
    }

    private function recentActivity(): array
    {
        $recentPayments = Payment::query()
            ->with(['company:id,uuid,name', 'invoice:id,uuid,reference'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->take(5)
            ->get()
            ->map(fn (Payment $p) => [
                'id' => $p->id,
                'uuid' => $p->uuid,
                'reference' => $p->reference,
                'company' => $p->company?->name ?? $p->invoice?->reference ?? '—',
                'amount' => $p->amount,
                'currency' => $p->currency,
                'date' => $p->payment_date?->toDateString(),
                'method' => $p->method->label(),
            ]);

        $recentInvoices = Invoice::query()
            ->with('company:id,uuid,name')
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->take(5)
            ->get()
            ->map(fn (Invoice $inv) => [
                'id' => $inv->id,
                'uuid' => $inv->uuid,
                'reference' => $inv->reference,
                'title' => $inv->title,
                'client' => $inv->company?->name ?? '—',
                'total' => $inv->total,
                'currency' => $inv->currency,
                'status' => $inv->status->value,
                'status_label' => $inv->status->label(),
                'date' => $inv->issue_date?->toDateString(),
            ]);

        $recentOrders = Order::query()
            ->with('company:id,uuid,name')
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->take(5)
            ->get()
            ->map(fn (Order $o) => [
                'id' => $o->id,
                'uuid' => $o->uuid,
                'reference' => $o->reference,
                'title' => $o->title,
                'client' => $o->company?->name ?? '—',
                'total' => $o->total,
                'currency' => $o->currency,
                'status' => $o->status->value,
                'status_label' => $o->status->label(),
                'date' => $o->order_date?->toDateString(),
            ]);

        return [
            'payments' => $recentPayments,
            'invoices' => $recentInvoices,
            'orders' => $recentOrders,
        ];
    }
}