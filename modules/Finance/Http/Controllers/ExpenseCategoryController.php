<?php

namespace Modules\Finance\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Finance\Http\Requests\ExpenseCategoryRequest;
use Modules\Finance\Http\Resources\ExpenseCategoryResource;
use Modules\Finance\Models\ExpenseCategory;

class ExpenseCategoryController extends Controller
{
    public function index(): Response
    {
        $term = request()->string('search')->toString();

        $categories = ExpenseCategory::query()
            ->withCount('expenses')
            ->when($term, fn ($q) => $q
                ->where('name', 'ilike', "%{$term}%")
                ->orWhere('description', 'ilike', "%{$term}%")
            )
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('app/finance/expense-categories/Index', [
            'categories' => ExpenseCategoryResource::collection($categories),
            'filters' => ['search' => $term],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('app/finance/expense-categories/Create', [
            'defaults' => ['is_active' => true],
        ]);
    }

    public function store(ExpenseCategoryRequest $request): RedirectResponse
    {
        ExpenseCategory::create($request->validated());

        return redirect()
            ->route('finance.expense-categories.index')
            ->with('success', 'Category created.');
    }

    public function edit(ExpenseCategory $expenseCategory): Response
    {
        return Inertia::render('app/finance/expense-categories/Edit', [
            'category' => $expenseCategory,
        ]);
    }

    public function update(ExpenseCategoryRequest $request, ExpenseCategory $expenseCategory): RedirectResponse
    {
        $expenseCategory->update($request->validated());

        return redirect()
            ->route('finance.expense-categories.index')
            ->with('success', 'Category updated.');
    }

    public function destroy(ExpenseCategory $expenseCategory): RedirectResponse
    {
        $expenseCategory->delete();

        return redirect()
            ->route('finance.expense-categories.index')
            ->with('success', 'Category removed.');
    }
}