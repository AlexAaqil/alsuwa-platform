<?php

namespace Modules\Catalogue\Enums;

enum PricingMode: string
{
    case Fixed = 'fixed';
    case QuotationBased = 'quotation_based';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Fixed price',
            self::QuotationBased => 'Quotation-based',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}