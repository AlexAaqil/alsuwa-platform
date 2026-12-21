<?php

namespace Modules\Catalogue\Enums;

enum ItemType: string
{
    case Product = 'product';
    case Service = 'service';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Product',
            self::Service => 'Service',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}