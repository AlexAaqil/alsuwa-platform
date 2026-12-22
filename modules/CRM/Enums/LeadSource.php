<?php

namespace Modules\CRM\Enums;

enum LeadSource: string
{
    case Referral = 'referral';
    case Event = 'event';
    case WebsiteForm = 'website_form';
    case Campaign = 'campaign';
    case ColdOutreach = 'cold_outreach';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Referral => 'Referral',
            self::Event => 'Event',
            self::WebsiteForm => 'Website form',
            self::Campaign => 'Marketing campaign',
            self::ColdOutreach => 'Cold outreach',
            self::Other => 'Other',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}