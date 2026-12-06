<?php

namespace App\Enums;

enum PaymentState: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';
    case Overdue = 'overdue';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Unpaid',
            self::Partial => 'Part paid',
            self::Paid => 'Paid',
            self::Overdue => 'Overdue',
        };
    }
}
