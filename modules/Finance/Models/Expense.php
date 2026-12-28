<?php

namespace Modules\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Project\Models\Project;
use Modules\Support\Concerns\BelongsToUser;
use Modules\Support\Concerns\HasUuid;

class Expense extends Model
{
    use HasFactory, SoftDeletes;
    use HasUuid;
    use BelongsToUser;

    protected $guarded = [];

    protected $casts = [
        'expense_date' => 'date',
        'amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Expense $expense) {
            if (empty($expense->reference)) {
                $expense->reference = self::generateReference();
            }
            if (empty($expense->expense_date)) {
                $expense->expense_date = now()->toDateString();
            }
        });
    }

    public static function generateReference(): string
    {
        $year = now()->year;
        $prefix = "EXP-{$year}-";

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

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsToUser('recorded_by');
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
              ->orWhere('description', $operator, "%{$term}%")
              ->orWhere('vendor', $operator, "%{$term}%")
              ->orWhere('notes', $operator, "%{$term}%");
        });
    }
}