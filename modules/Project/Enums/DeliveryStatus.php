<?php

namespace Modules\Project\Enums;

enum DeliveryStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case Delivered = 'delivered';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Not started',
            self::InProgress => 'In progress',
            self::Delivered => 'Delivered',
            self::Accepted => 'Accepted',
            self::Rejected => 'Rejected',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NotStarted => 'gray',
            self::InProgress => 'blue',
            self::Delivered => 'indigo',
            self::Accepted => 'green',
            self::Rejected => 'red',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}