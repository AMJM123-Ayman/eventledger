<?php

namespace App\Actions;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReversePayment
{
    public function handle(User $user, Payment $payment, string $reason): Payment
    {
        return DB::transaction(function () use ($user, $payment, $reason) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($payment->invoice_id);
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->isReversal()) {
                throw new \DomainException('A reversal cannot itself be reversed.');
            }

            if ($payment->reversal()->exists()) {
                throw new \DomainException('This payment has already been reversed.');
            }

            $reversal = $invoice->payments()->create([
                'amount' => Money::sub('0', $payment->amount),
                'method' => $payment->method,
                'paid_on' => now()->toDateString(),
                'reference' => $payment->reference,
                'note' => $reason,
                'idempotency_key' => (string) Str::uuid(),
                'reverses_payment_id' => $payment->id,
                'recorded_by' => $user->id,
            ]);

            $invoice->forceFill(['amount_paid' => Money::sub($invoice->amount_paid, $payment->amount)])->save();

            ActivityLog::record('payment.reversed', $invoice, 'Reversed '.Money::format($payment->amount)." on {$invoice->number}: {$reason}", $user);

            return $reversal;
        });
    }
}
