<?php

namespace App\Http\Controllers;

use App\Actions\RecordPayment;
use App\Actions\ReversePayment;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function store(StorePaymentRequest $request, Invoice $invoice, RecordPayment $record): RedirectResponse
    {
        $payment = $record->handle($request->user(), $invoice, $request->validated());

        return redirect()->route('invoices.show', $invoice)
            ->with('status', Money::format($payment->amount).' recorded.');
    }

    public function reverse(Request $request, Payment $payment, ReversePayment $reverse): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $reverse->handle($request->user(), $payment, $data['reason']);

        return redirect()->route('invoices.show', $payment->invoice_id)
            ->with('status', 'Payment reversed. The original entry stays on record.');
    }
}
