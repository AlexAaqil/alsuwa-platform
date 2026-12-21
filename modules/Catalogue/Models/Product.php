<?php

namespace Modules\Catalogue\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Catalogue\Enums\BillingFrequency;
use Modules\Catalogue\Enums\ItemType;
use Modules\Catalogue\Enums\PricingMode;
use Modules\Support\Concerns\HasUuid;
use Modules\Support\Concerns\HasSlug;
use Modules\Support\Concerns\HasCreatorAuditTrail;

class Product extends Model
{
    use HasFactory, SoftDeletes;
    use HasUuid, HasSlug, HasCreatorAuditTrail;

    protected $guarded = [];

    protected $casts = [
        'type' => ItemType::class,
        'billing_frequency' => BillingFrequency::class,
        'pricing_mode' => PricingMode::class,
        'unit_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ProductCategory::class, 'product_category')
            ->whereNull('product_categories.deleted_at');
    }

    public function isQuotationBased(): bool
    {
        return $this->pricing_mode === PricingMode::QuotationBased;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch($query, ?string $term)
    {
        if (!$term) {
            return $query;
        }

        $operator = in_array(
            $query->getConnection()->getDriverName(),
            ['pgsql', 'postgres', 'postgresql']
        ) ? 'ilike' : 'like';

        return $query->where(function ($q) use ($term, $operator) {
            $q->where('name', $operator, "%{$term}%")
            ->orWhere('sku', $operator, "%{$term}%")
            ->orWhere('description', $operator, "%{$term}%");
        });
    }

    public function scopeInCategories($query, array $categoryIds)
    {
        if (empty($categoryIds)) {
            return $query;
        }

        return $query->whereHas('categories', fn ($q) => $q->whereIn('product_categories.id', $categoryIds));
    }
}