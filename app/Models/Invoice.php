<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentState;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_id', 'customer_name', 'customer_phone', 'customer_trn', 'issue_date', 'due_date',
    'notes', 'terms', 'created_by',
])]
class Invoice extends Model
{
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'status' => InvoiceStatus::class,
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'vat_total' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'issued_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('position');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_on')->orderBy('id');
    }

    public function scopeIssued(Builder $query): void
    {
        $query->where('status', InvoiceStatus::Issued->value);
    }

    public function scopeWithBalance(Builder $query): void
    {
        $query->issued()->whereColumn('amount_paid', '<', 'total');
    }

    public function isDraft(): bool
    {
        return $this->status === InvoiceStatus::Draft;
    }

    public function isIssued(): bool
    {
        return $this->status === InvoiceStatus::Issued;
    }

    /** Revenue excludes VAT: the VAT belongs to the tax authority, not the business. */
    public function netRevenue(): string
    {
        return Money::sub($this->total, $this->vat_total);
    }

    public function balance(): string
    {
        return Money::sub($this->total, $this->amount_paid);
    }

    public function paymentState(): ?PaymentState
    {
        if (! $this->isIssued()) {
            return null;
        }

        if (! Money::isPositive($this->balance())) {
            return PaymentState::Paid;
        }

        if ($this->due_date->isPast() && ! $this->due_date->isToday()) {
            return PaymentState::Overdue;
        }

        return Money::isZero($this->amount_paid) ? PaymentState::Unpaid : PaymentState::Partial;
    }

    public function displayNumber(): string
    {
        return $this->number ?? 'Draft #'.$this->id;
    }
}
