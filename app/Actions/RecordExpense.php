<?php

namespace App\Actions;

use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\User;
use App\Support\Money;

class RecordExpense
{
    /** @param array<string, mixed> $data */
    public function handle(User $user, array $data): Expense
    {
        $expense = Expense::create([
            ...$data,
            'net_amount' => Money::of($data['net_amount']),
            'vat_amount' => Money::of($data['vat_amount'] ?? '0'),
            'recorded_by' => $user->id,
        ]);

        ActivityLog::record('expense.recorded', $expense, 'Recorded expense '.Money::format($expense->total()).": {$expense->description}", $user);

        return $expense;
    }
}
