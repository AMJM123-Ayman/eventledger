<?php

namespace App\Enums;

enum Role: string
{
    case Owner = 'owner';
    case Coordinator = 'coordinator';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Coordinator => 'Event coordinator',
            self::Staff => 'Team member',
        };
    }
}
