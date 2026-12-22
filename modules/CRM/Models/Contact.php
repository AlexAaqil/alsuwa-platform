<?php

namespace Modules\CRM\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Support\Concerns\HasUuid;

class Contact extends Model
{
    use HasFactory, SoftDeletes;
    use HasUuid;

    protected $guarded = [];

    protected $casts = [
        'is_primary' => 'boolean',
    ];

    protected static function booted(): void
    {
        // If a contact is marked primary, unmark every other primary on the same company.
        static::saving(function (Contact $contact) {
            if ($contact->is_primary && $contact->company_id) {
                static::where('company_id', $contact->company_id)
                    ->where('id', '!=', $contact->id ?? 0)
                    ->update(['is_primary' => false]);
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function fullName(): string
    {
        return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));
    }

    public function scopePrimary($query)
    {
        return $query->where('is_primary', true);
    }

    public function scopeSearch($query, ?string $term)
    {
        if (! $term) {
            return $query;
        }

        $operator = in_array(
            $query->getConnection()->getDriverName(),
            ['pgsql', 'postgres', 'postgresql']
        ) ? 'ilike' : 'like';

        return $query->where(function ($q) use ($term, $operator) {
            $q->where('first_name', $operator, "%{$term}%")
              ->orWhere('last_name', $operator, "%{$term}%")
              ->orWhere('email', $operator, "%{$term}%")
              ->orWhere('phone', $operator, "%{$term}%")
              ->orWhere('position', $operator, "%{$term}%");
        });
    }
}