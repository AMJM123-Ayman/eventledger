<?php

namespace App\Actions;

use App\Enums\InvoiceStatus;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class VoidInvoice
{
    public function handle(User $user, Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($user, $invoice) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status !== InvoiceStatus::Issued) {
                throw new \DomainException('Only an issued invoice can be voided.');
            }

            if (! Money::isZero($invoice->amount_paid)) {
                throw new \DomainException('Reverse the payments on this invoice before voiding it.');
            }

            // The row and its number stay, so the numbering has no gaps.
            $invoice->forceFill(['status' => InvoiceStatus::Void, 'voided_at' => now()])->save();

            ActivityLog::record('invoice.voided', $invoice, "Voided {$invoice->number}", $user);

            return $invoice;
        });
    }
}
