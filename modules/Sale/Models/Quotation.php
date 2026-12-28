<?php

namespace Modules\Sale\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Modules\CRM\Models\Company;
use Modules\CRM\Models\Lead;
use Modules\Sale\Enums\QuotationStatus;
use Modules\Support\Concerns\BelongsToUser;
use Modules\Support\Concerns\HasUuid;

class Quotation extends Model
{
    use HasFactory, SoftDeletes;
    use HasUuid;
    use BelongsToUser;

    protected $guarded = [];

    protected $casts = [
        'status' => QuotationStatus::class,
        'issue_date' => 'date',
        'valid_until' => 'date',
        'subtotal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'sent_at' => 'datetime',
        'sent_to' => 'string',
        'last_sent_at' => 'datetime',
        'sent_count' => 'integer',
        'accepted_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Quotation $quotation) {
            if (empty($quotation->reference)) {
                $quotation->reference = self::generateReference();
            }
            if (empty($quotation->issue_date)) {
                $quotation->issue_date = now()->toDateString();
            }
        });
    }

    public static function generateReference(): string
    {
        $year = now()->year;
        $prefix = "QT-{$year}-";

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

    public function createdBy(): BelongsTo
    {
        return $this->belongsToUser('created_by');
    }

    public function acceptedBy(): BelongsTo
    {
        return $this->belongsToUser('accepted_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    public function isExpired(): bool
    {
        return $this->valid_until && $this->valid_until->isPast() && $this->status === QuotationStatus::Sent;
    }

    /**
     * Record that this quotation was sent to the client.
     * Sets sent_at on first send, updates last_sent_at and sent_count on every send.
     * Also moves status from Draft to Sent on first send.
     */
    public function recordSent(?string $toEmail = null): void
    {
        $isFirstSend = $this->sent_at === null;

        $updates = [
            'sent_at' => $isFirstSend ? now() : $this->sent_at,
            'last_sent_at' => now(),
            'sent_count' => ($this->sent_count ?? 0) + 1,
        ];

        if ($toEmail !== null) {
            $updates['sent_to'] = $toEmail;
        }

        // Only move Draft → Sent. Sent stays sent, Accepted/Rejected unchanged.
        if ($isFirstSend && $this->status === \Modules\Sale\Enums\QuotationStatus::Draft) {
            $updates['status'] = \Modules\Sale\Enums\QuotationStatus::Sent;
        }

        $this->update($updates);
    }

    /**
     * Recalculate all totals from the current items and save.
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
            $item->saveQuietly();   // save without re-firing observers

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