<?php

namespace App\Actions;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class RecordPayment
{
    /**
     * @param  array{amount: string, method: string, paid_on: string, reference?: string|null, note?: string|null, idempotency_key: string}  $data
     */
    public function handle(User $user, Invoice $invoice, array $data): Payment
    {
        // A double-clicked button or a resent form carries the same key. Return
        // the payment it already created instead of booking the money twice.
        $existing = Payment::query()->where('idempotency_key', $data['idempotency_key'])->first();
        if ($existing !== null) {
            return $existing;
        }

        $amount = Money::of($data['amount']);

        try {
            return $this->record($user, $invoice, $data, $amount);
        } catch (UniqueConstraintViolationException) {
            // Two identical submissions raced past the check above; the unique key let only one through.
            return Payment::query()->where('idempotency_key', $data['idempotency_key'])->firstOrFail();
        }
    }

    private function record(User $user, Invoice $invoice, array $data, string $amount): Payment
    {
        return DB::transaction(function () use ($user, $invoice, $data, $amount) {
            // Locked so two people recording at once cannot both fit under the balance.
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if (! $invoice->isIssued()) {
                throw new \DomainException('Payments can only be recorded against an issued invoice.');
            }

            if (! Money::isPositive($amount)) {
                throw new \DomainException('The amount must be more than zero.');
            }

            if (Money::compare($amount, $invoice->balance()) === 1) {
                throw new \DomainException('The amount is more than the balance due of '.Money::format($invoice->balance()).'.');
            }

            $payment = $invoice->payments()->create([
                ...$data,
                'amount' => $amount,
                'recorded_by' => $user->id,
            ]);

            $invoice->forceFill(['amount_paid' => Money::add($invoice->amount_paid, $amount)])->save();

            ActivityLog::record('payment.recorded', $invoice, 'Recorded '.Money::format($amount)." on {$invoice->number}", $user);

            return $payment;
        });
    }
}
