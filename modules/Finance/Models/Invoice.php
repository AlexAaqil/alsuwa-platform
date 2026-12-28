<?php

namespace Modules\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\CRM\Models\Company;
use Modules\CRM\Models\Lead;
use Modules\Finance\Enums\InvoiceStatus;
use Modules\Project\Models\Project;
use Modules\Sale\Models\Order;
use Modules\Sale\Models\Quotation;
use Modules\Support\Concerns\BelongsToUser;
use Modules\Support\Concerns\HasUuid;

class Invoice extends Model
{
    use HasFactory, SoftDeletes;
    use HasUuid;
    use BelongsToUser;

    protected $guarded = [];

    protected $casts = [
        'status' => InvoiceStatus::class,
        'issue_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'balance_due' => 'decimal:2',
        'sent_at' => 'datetime',
        'last_sent_at' => 'datetime',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Invoice $invoice) {
            if (empty($invoice->reference)) {
                $invoice->reference = self::generateReference();
            }
            if (empty($invoice->issue_date)) {
                $invoice->issue_date = now()->toDateString();
            }
            if (empty($invoice->due_date)) {
                $invoice->due_date = now()->addDays(30)->toDateString();
            }
        });
    }

    public static function generateReference(): string
    {
        $year = now()->year;
        $prefix = "INV-{$year}-";

        $last = self::withTrashed()
            ->where('reference', 'like', "{$prefix}%")
            ->orderByDesc('reference')
            ->value('reference');

        $next = 1;
        if ($last) {
            $next = (int) substr($last, strlen($prefix)) + 1;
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

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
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
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    public function isOverdue(): bool
    {
        return ! $this->status->isTerminal()
            && (float) $this->balance_due > 0.01
            && $this->due_date
            && $this->due_date->isPast();
    }

    /**
     * Recalculate all money totals from items + payments and save.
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

        $paid = (float) $this->payments()->sum('amount');
        $balance = $total - $paid;

        $this->subtotal = $subtotal;
        $this->discount_total = $discountTotal;
        $this->tax_amount = $taxAmount;
        $this->total = $total;
        $this->amount_paid = $paid;
        $this->balance_due = $balance;
        $this->saveQuietly();
    }

    /**
     * Recompute status based on current amount_paid / balance_due.
     * Does not touch draft or cancelled — those are explicit states.
     */
    public function refreshStatus(): void
    {
        if (in_array($this->status, [InvoiceStatus::Draft, InvoiceStatus::Cancelled], true)) {
            return;
        }

        $balance = (float) $this->balance_due;

        if ($balance <= 0.01) {
            $this->status = InvoiceStatus::Paid;
            $this->paid_at = $this->paid_at ?? now();
        } elseif ((float) $this->amount_paid > 0) {
            $this->status = InvoiceStatus::Partial;
        } else {
            $this->status = InvoiceStatus::Issued;
        }

        $this->saveQuietly();
    }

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

        if ($isFirstSend && $this->status === InvoiceStatus::Draft) {
            $updates['status'] = InvoiceStatus::Issued;
        }

        $this->update($updates);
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