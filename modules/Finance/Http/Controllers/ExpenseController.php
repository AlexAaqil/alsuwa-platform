<?php

namespace Modules\Finance\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Finance\Http\Requests\ExpenseRequest;
use Modules\Finance\Http\Resources\ExpenseResource;
use Modules\Finance\Models\Expense;
use Modules\Finance\Models\ExpenseCategory;
use Modules\Project\Models\Project;

class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        $term = $request->string('search')->toString();
        $categoryId = $request->integer('category') ?: null;
        $projectId = $request->integer('project') ?: null;

        $expenses = Expense::query()
            ->with(['category:id,uuid,name', 'project:id,uuid,name', 'recordedBy:id,name'])
            ->search($term)
            ->when($categoryId, fn ($q) => $q->where('expense_category_id', $categoryId))
            ->when($projectId, fn ($q) => $q->where('project_id', $projectId))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('app/finance/expenses/Index', [
            'expenses' => ExpenseResource::collection($expenses),
            'filters' => [
                'search' => $term,
                'category' => $categoryId,
                'project' => $projectId,
            ],
            'categories' => $this->categoryOptions(),
            'projects' => $this->projectOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('app/finance/expenses/Create', [
            'categories' => $this->categoryOptions(),
            'projects' => $this->projectOptions(),
            'defaults' => [
                'expense_date' => now()->toDateString(),
                'currency' => \Modules\System\Models\Setting::get('currency', 'KES'),
            ],
        ]);
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['recorded_by'] = $request->user()?->id;

        Expense::create($data);

        return redirect()
            ->route('finance.expenses.index')
            ->with('success', 'Expense recorded.');
    }

    public function edit(Expense $expense): Response
    {
        return Inertia::render('app/finance/expenses/Edit', [
            'expense' => new ExpenseResource($expense),
            'categories' => $this->categoryOptions(),
            'projects' => $this->projectOptions(),
        ]);
    }

    public function update(ExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $expense->update($request->validated());

        return redirect()
            ->route('finance.expenses.index')
            ->with('success', 'Expense updated.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return redirect()
            ->route('finance.expenses.index')
            ->with('success', 'Expense removed.');
    }

    private function categoryOptions(): array
    {
        return ExpenseCategory::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'uuid', 'name'])
            ->map(fn (ExpenseCategory $c) => [
                'id' => $c->id,
                'uuid' => $c->uuid,
                'name' => $c->name,
            ])
            ->values()
            ->all();
    }

    private function projectOptions(): array
    {
        return Project::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'uuid', 'name'])
            ->map(fn (Project $p) => [
                'id' => $p->id,
                'uuid' => $p->uuid,
                'name' => $p->name,
            ])
            ->values()
            ->all();
    }
}