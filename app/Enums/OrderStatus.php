<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Confirmed = 'confirmed';
    case InPreparation = 'in_preparation';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Confirmed',
            self::InPreparation => 'In preparation',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }
}
