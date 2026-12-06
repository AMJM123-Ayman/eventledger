<?php

namespace App\Actions;

use App\Enums\InvoiceStatus;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\NumberSequence;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class IssueInvoice
{
    public function handle(User $user, Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($user, $invoice) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if (! $invoice->isDraft()) {
                throw new \DomainException('This invoice has already been issued.');
            }

            if ($invoice->lines()->doesntExist()) {
                throw new \DomainException('Add at least one line before issuing.');
            }

            $invoice->forceFill([
                'number' => $this->nextNumber((int) $invoice->issue_date->format('Y')),
                'status' => InvoiceStatus::Issued,
                'issued_at' => now(),
            ])->save();

            ActivityLog::record('invoice.issued', $invoice, "Issued {$invoice->number} to {$invoice->customer_name}", $user);

            return $invoice;
        });
    }

    private function nextNumber(int $year): string
    {
        $series = config('ledger.invoice_prefix');

        NumberSequence::query()->firstOrCreate(['series' => $series, 'year' => $year]);

        $sequence = NumberSequence::query()
            ->where(['series' => $series, 'year' => $year])
            ->lockForUpdate()
            ->first();

        $sequence->increment('last_number');

        return sprintf('%s-%d-%04d', $series, $year, $sequence->last_number);
    }
}
