<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['expense_category_id', 'order_id', 'supplier', 'description', 'spent_on', 'net_amount', 'vat_amount', 'method', 'recorded_by'])]
class Expense extends Model
{
    protected function casts(): array
    {
        return [
            'spent_on' => 'date',
            'net_amount' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'method' => PaymentMethod::class,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function total(): string
    {
        return Money::add($this->net_amount, $this->vat_amount);
    }
}
