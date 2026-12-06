<?php

namespace App\Enums;

enum Team: string
{
    case Florist = 'florist';
    case Preparation = 'preparation';
    case Procurement = 'procurement';
    case Production = 'production';
    case Installation = 'installation';

    public function label(): string
    {
        return match ($this) {
            self::Florist => 'Florist',
            self::Preparation => 'Preparation',
            self::Procurement => 'Procurement',
            self::Production => 'Production',
            self::Installation => 'Installation',
        };
    }
}
