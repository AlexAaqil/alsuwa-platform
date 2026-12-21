<?php

namespace Modules\Catalogue\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalogue\Http\Requests\ProductCategoryRequest;
use Modules\Catalogue\Http\Resources\ProductCategoryResource;
use Modules\Catalogue\Models\ProductCategory;

class ProductCategoryController extends Controller
{
    public function index(): Response
    {
        $term = request()->string('search')->toString();

        $categories = ProductCategory::query()
            ->withCount('products')
            ->search($term)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('app/catalogue/categories/Index', [
            'categories' => ProductCategoryResource::collection($categories),
            'filters' => ['search' => $term],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('app/catalogue/categories/Create', [
            'defaults' => ['is_active' => true],
        ]);
    }

    public function store(ProductCategoryRequest $request): RedirectResponse
    {
        ProductCategory::create($request->validated());

        return redirect()
            ->route('catalogue.categories.index')
            ->with('success', 'Category created.');
    }

    public function edit(ProductCategory $category): Response
    {
        return Inertia::render('app/catalogue/categories/Edit', [
            'category' => [
                'id' => $category->id,
                'uuid' => $category->uuid,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'is_active' => $category->is_active,
            ],
        ]);
    }

    public function update(ProductCategoryRequest $request, ProductCategory $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()
            ->route('catalogue.categories.index')
            ->with('success', 'Category updated.');
    }

    public function destroy(ProductCategory $category): RedirectResponse
    {
        $category->delete();

        return redirect()
            ->route('catalogue.categories.index')
            ->with('success', 'Category removed.');
    }
}