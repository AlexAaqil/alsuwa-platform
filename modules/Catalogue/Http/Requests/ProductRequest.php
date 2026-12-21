<?php

namespace Modules\Catalogue\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Catalogue\Enums\BillingFrequency;
use Modules\Catalogue\Enums\ItemType;
use Modules\Catalogue\Enums\PricingMode;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // authorization handled by middleware / policy
    }

    public function rules(): array
    {
        $productId = $this->route('product')?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($productId)],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::in(ItemType::values())],
            'billing_frequency' => ['required', Rule::in(BillingFrequency::values())],
            'pricing_mode' => ['required', Rule::in(PricingMode::values())],
            'unit_price' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::requiredIf(fn () => $this->input('pricing_mode') === PricingMode::Fixed->value),
            ],
            'currency' => ['required', 'string', 'size:3'],
            'is_active' => ['boolean'],

            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:product_categories,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'unit_price.required' => 'A fixed-price item must have a unit price.',
        ];
    }
}