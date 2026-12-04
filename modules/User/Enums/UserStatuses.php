<?php

namespace Modules\User\Enums;

enum UserStatuses: string
{
    case INACTIVE = 'inactive';
    case ACTIVE = 'active';
    case SUSPENDED = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::INACTIVE => 'Inactive',
            self::ACTIVE => 'Active',
            self::SUSPENDED => 'Suspended',
        };
    }

    /**
     * returns
     * 
     * [
     *     { "value": "inactive", "label": "Inactive" },
     *     { "value": "active",   "label": "Active"   },
     *     { "value": "suspended","label": "Suspended"}
     * ]
     */

    public static function options(): array
    {
        return collect(self::cases())
            ->map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()])
            ->values()
            ->all();
    }
}