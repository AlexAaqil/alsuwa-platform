<?php

namespace Modules\Sale\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\CRM\Models\Company;
use Modules\CRM\Models\Lead;
use Modules\Project\Models\Project;
use Modules\Sale\Enums\OrderStatus;
use Modules\Support\Concerns\BelongsToUser;
use Modules\Support\Concerns\HasUuid;

class Order extends Model
{
    use HasFactory, SoftDeletes;
    use HasUuid;
    use BelongsToUser;

    protected $guarded = [];

    protected $casts = [
        'status' => OrderStatus::class,
        'order_date' => 'date',
        'expected_delivery' => 'date',
        'delivered_at' => 'date',
        'subtotal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'cancelled_at' => 'datetime',
        'sent_to' => 'string',
        'sent_at' => 'datetime',
        'last_sent_at' => 'datetime',
        'sent_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (empty($order->reference)) {
                $order->reference = self::generateReference();
            }
            if (empty($order->order_date)) {
                $order->order_date = now()->toDateString();
            }
        });
    }

    public static function generateReference(): string
    {
        $year = now()->year;
        $prefix = "ORD-{$year}-";

        $last = self::withTrashed()
            ->where('reference', 'like', "{$prefix}%")
            ->orderByDesc('reference')
            ->value('reference');

        $next = 1;
        if ($last) {
            $lastNumber = (int) substr($last, strlen($prefix));
            $next = $lastNumber + 1;
        }

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsToUser('created_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsToUser('cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function project(): HasOne
    {
        return $this->hasOne(Project::class, 'sale_id');
    }

    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    public function isOverdue(): bool
    {
        return $this->expected_delivery
            && ! $this->status->isTerminal()
            && $this->expected_delivery->isPast();
    }

    public function recordSent(?string $toEmail = null): void
    {
        $updates = [
            'sent_at' => $this->sent_at ?? now(),
            'last_sent_at' => now(),
            'sent_count' => ($this->sent_count ?? 0) + 1,
        ];

        if ($toEmail !== null) {
            $updates['sent_to'] = $toEmail;
        }

        $this->update($updates);
    }

    /**
     * Recalculate all totals from current items and save.
     */
    public function recalculateTotals(): void
    {
        $items = $this->items;

        $subtotal = 0;
        $discountTotal = 0;

        foreach ($items as $item) {
            $gross = (float) $item->quantity * (float) $item->unit_price;
            $discount = $gross * ((float) $item->discount_percent / 100);
            $lineTotal = $gross - $discount;

            $item->line_total = $lineTotal;
            $item->saveQuietly();

            $subtotal += $lineTotal;
            $discountTotal += $discount;
        }

        $taxRate = (float) $this->tax_rate;
        $taxAmount = $subtotal * ($taxRate / 100);
        $total = $subtotal + $taxAmount;

        $this->subtotal = $subtotal;
        $this->discount_total = $discountTotal;
        $this->tax_amount = $taxAmount;
        $this->total = $total;
        $this->saveQuietly();
    }

    public function scopeSearch($query, ?string $term)
    {
        if (! $term) {
            return $query;
        }

        $operator = in_array(
            $query->getConnection()->getDriverName(),
            ['pgsql', 'postgres', 'postgresql'],
        ) ? 'ilike' : 'like';

        return $query->where(function ($q) use ($term, $operator) {
            $q->where('reference', $operator, "%{$term}%")
              ->orWhere('title', $operator, "%{$term}%")
              ->orWhere('description', $operator, "%{$term}%");
        });
    }
}