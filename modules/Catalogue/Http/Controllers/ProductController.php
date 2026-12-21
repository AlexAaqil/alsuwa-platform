<?php

namespace Modules\Catalogue\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Catalogue\Enums\BillingFrequency;
use Modules\Catalogue\Enums\ItemType;
use Modules\Catalogue\Enums\PricingMode;
use Modules\Catalogue\Http\Requests\ProductRequest;
use Modules\Catalogue\Models\Product;
use Modules\Catalogue\Models\ProductCategory;
use Modules\Catalogue\Http\Resources\ProductResource;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $term = $request->string('search')->toString();
        $category_id = $request->integer('category') ?: null;

        $products = Product::query()
            ->with('categories:id,uuid,name,slug')
            ->search($term)
            ->when($category_id, fn ($q) => $q->inCategories([$category_id]))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('app/catalogue/Index', [
            'products' => ProductResource::collection($products),
            'filters' => [
                'search' => $term,
                'category' => $category_id,
            ],
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('app/catalogue/Create', [
            'options' => $this->options(),
            'categories' => $this->categoryOptions(),
            'defaults' => [
                'type' => ItemType::Service->value,
                'billing_frequency' => BillingFrequency::OneOff->value,
                'pricing_mode' => PricingMode::Fixed->value,
                'currency' => 'KES',
                'is_active' => true,
                'unit_price' => null,
                'category_ids' => [],
            ],
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = Product::create($this->payload($request));
        $product->categories()->sync($request->input('category_ids', []));

        return redirect()
            ->route('catalogue.index')
            ->with('success', 'Item added to catalogue.');
    }

    public function edit(Product $product): Response
    {
        $product->load('categories:id,uuid,name');

        return Inertia::render('app/catalogue/Edit', [
            'product' => [
                'id' => $product->id,
                'uuid' => $product->uuid,
                'name' => $product->name,
                'sku' => $product->sku,
                'description' => $product->description,
                'type' => $product->type->value,
                'billing_frequency' => $product->billing_frequency->value,
                'pricing_mode' => $product->pricing_mode->value,
                'unit_price' => $product->unit_price !== null ? (float) $product->unit_price : null,
                'currency' => $product->currency,
                'is_active' => $product->is_active,
                'category_ids' => $product->categories->pluck('id')->values(),
            ],
            'options' => $this->options(),
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($this->payload($request));
        $product->categories()->sync($request->input('category_ids', []));

        return redirect()
            ->route('catalogue.index')
            ->with('success', 'Catalogue item updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()
            ->route('catalogue.index')
            ->with('success', 'Catalogue item removed.');
    }

    public function toggleActive(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with(
            'success',
            $product->is_active ? 'Item activated.' : 'Item deactivated.'
        );
    }

    private function options(): array
    {
        return [
            'types' => collect(ItemType::cases())
                ->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])
                ->values(),
            'frequencies' => collect(BillingFrequency::cases())
                ->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])
                ->values(),
            'pricing_modes' => collect(PricingMode::cases())
                ->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])
                ->values(),
        ];
    }

    private function categoryOptions(): array
    {
        return ProductCategory::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'uuid', 'name'])
            ->map(fn (ProductCategory $category) => [
                'id' => $category->id,
                'uuid' => $category->uuid,
                'name' => $category->name,
            ])
            ->values()
            ->all();
    }

    private function payload(ProductRequest $request): array
    {
        $data = $request->validated();

        if ($data['pricing_mode'] === PricingMode::QuotationBased->value) {
            $data['unit_price'] = null;
        }

        $data['is_active'] = $data['is_active'] ?? true;

        // Not a column - carried separately via the pivot
        unset($data['category_ids']);

        return $data;
    }
}