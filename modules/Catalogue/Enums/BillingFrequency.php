<?php

namespace Modules\Catalogue\Enums;

enum BillingFrequency: string
{
    case OneOff = 'one_off';
    case Monthly = 'monthly';
    case Annual = 'annual';

    public function label(): string
    {
        return match ($this) {
            self::OneOff => 'One-off',
            self::Monthly => 'Monthly',
            self::Annual => 'Annual',
        };
    }

    public function isRecurring(): bool
    {
        return $this !== self::OneOff;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}