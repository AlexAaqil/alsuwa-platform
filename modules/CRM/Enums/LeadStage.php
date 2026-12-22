<?php

namespace Modules\CRM\Enums;

enum LeadStage: string
{
    case Lead = 'lead';
    case Qualified = 'qualified';
    case Proposal = 'proposal';
    case Negotiation = 'negotiation';
    case Customer = 'customer';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::Lead => 'Lead',
            self::Qualified => 'Qualified',
            self::Proposal => 'Proposal',
            self::Negotiation => 'Negotiation',
            self::Customer => 'Customer (Won)',
            self::Lost => 'Lost',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Lead => 'gray',
            self::Qualified => 'blue',
            self::Proposal => 'indigo',
            self::Negotiation => 'amber',
            self::Customer => 'green',
            self::Lost => 'red',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Customer, self::Lost], true);
    }

    public function isActive(): bool
    {
        return ! $this->isTerminal();
    }

    /** @return array<int, string> */
    public static function activeValues(): array
    {
        return array_values(array_filter(
            array_column(self::cases(), 'value'),
            fn (string $v) => self::from($v)->isActive(),
        ));
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}