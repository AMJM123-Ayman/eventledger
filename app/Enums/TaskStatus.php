<?php

namespace App\Enums;

enum TaskStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Ready = 'ready';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::InProgress => 'In progress',
            self::Ready => 'Ready',
            self::Done => 'Done',
        };
    }

    public function isFinished(): bool
    {
        return $this === self::Ready || $this === self::Done;
    }
}
