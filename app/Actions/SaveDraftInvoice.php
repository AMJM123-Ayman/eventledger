<?php

namespace App\Actions;

use App\Enums\InvoiceStatus;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveDraftInvoice
{
    public function __construct(private InvoiceCalculator $calculator) {}

    /**
     * @param  array<string, mixed>  $data  validated header fields plus a "lines" array
     */
    public function handle(User $user, array $data, ?Invoice $invoice = null): Invoice
    {
        if ($invoice !== null && ! $invoice->isDraft()) {
            throw new \DomainException('Only draft invoices can be edited. Issue a credit note to correct an issued invoice.');
        }

        $calculated = $this->calculator->calculate($data['lines']);

        return DB::transaction(function () use ($user, $data, $invoice, $calculated) {
            $isNew = $invoice === null;
            $invoice ??= new Invoice(['created_by' => $user->id]);

            $invoice->fill(collect($data)->except('lines')->all());
            $invoice->forceFill([
                'status' => InvoiceStatus::Draft,
                'subtotal' => $calculated['subtotal'],
                'discount_total' => $calculated['discount_total'],
                'vat_total' => $calculated['vat_total'],
                'total' => $calculated['total'],
            ])->save();

            // Draft lines are replaced wholesale; nothing refers to them until the invoice is issued.
            $invoice->lines()->delete();
            $invoice->lines()->createMany($calculated['lines']);

            ActivityLog::record(
                $isNew ? 'invoice.created' : 'invoice.updated',
                $invoice,
                ($isNew ? 'Created draft invoice for ' : 'Edited draft invoice for ').$invoice->customer_name,
                $user,
            );

            return $invoice->load('lines');
        });
    }
}
