<?php

namespace Modules\Project\Enums;

enum ProjectType: string
{
    case Client = 'client';
    case Internal = 'internal';
    case Pitch = 'pitch';

    public function label(): string
    {
        return match ($this) {
            self::Client => 'Client',
            self::Internal => 'Internal',
            self::Pitch => 'Pitch',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Client => 'indigo',
            self::Internal => 'slate',
            self::Pitch => 'amber',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}