<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Team members only see orders their team has work on. */
    public function view(User $user, Order $order): bool
    {
        if ($user->plansEvents()) {
            return true;
        }

        return $user->team !== null
            && $order->tasks()->where('team', $user->team->value)->exists();
    }

    public function create(User $user): bool
    {
        return $user->plansEvents();
    }
}
