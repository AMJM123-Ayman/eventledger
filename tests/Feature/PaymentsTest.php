<?php

namespace Tests\Feature;

use App\Actions\RecordPayment;
use App\Actions\ReversePayment;
use App\Actions\VoidInvoice;
use App\Enums\PaymentState;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentsTest extends TestCase
{
    use RefreshDatabase;

    private function pay($user, $invoice, string $amount, ?string $key = null): Payment
    {
        return app(RecordPayment::class)->handle($user, $invoice, [
            'amount' => $amount,
            'method' => 'card',
            'paid_on' => '2026-11-02',
            'idempotency_key' => $key ?? (string) Str::uuid(),
        ]);
    }

    #[Test]
    public function a_deposit_then_the_balance_settles_the_invoice(): void
    {
        $owner = $this->owner();
        $invoice = $this->issuedInvoice($owner, '5000.00', ['due_date' => now()->addWeek()->toDateString()]);

        $this->pay($owner, $invoice, '2625.00');
        $invoice->refresh();
        $this->assertSame('2625.00', $invoice->balance());
        $this->assertSame(PaymentState::Partial, $invoice->paymentState());

        $this->pay($owner, $invoice, '2625.00');
        $invoice->refresh();
        $this->assertSame('0.00', $invoice->balance());
        $this->assertSame(PaymentState::Paid, $invoice->paymentState());
    }

    #[Test]
    public function paying_more_than_the_balance_is_refused(): void
    {
        $owner = $this->owner();
        $invoice = $this->issuedInvoice($owner, '100.00');   // 105.00 with VAT

        $this->expectException(\DomainException::class);
        $this->pay($owner, $invoice, '105.01');
    }

    #[Test]
    public function the_same_submission_twice_books_one_payment(): void
    {
        $owner = $this->owner();
        $invoice = $this->issuedInvoice($owner);
        $key = (string) Str::uuid();

        $first = $this->pay($owner, $invoice, '500.00', $key);
        $second = $this->pay($owner, $invoice, '500.00', $key);

        $this->assertTrue($first->is($second));
        $this->assertSame(1, Payment::count());
        $this->assertSame('500.00', $invoice->fresh()->amount_paid);
    }

    #[Test]
    public function the_form_rejects_a_resubmitted_payment(): void
    {
        $owner = $this->owner();
        $invoice = $this->issuedInvoice($owner);
        $form = ['amount' => '300', 'method' => 'cash', 'paid_on' => '2026-11-03', 'idempotency_key' => (string) Str::uuid()];

        $this->actingAs($owner)->post("/invoices/{$invoice->id}/payments", $form)->assertRedirect();
        $this->actingAs($owner)->post("/invoices/{$invoice->id}/payments", $form)->assertRedirect();

        $this->assertSame('300.00', $invoice->fresh()->amount_paid);
    }

    #[Test]
    public function drafts_and_void_invoices_take_no_payments(): void
    {
        $owner = $this->owner();
        $draft = $this->draftInvoice($owner, [['description' => 'x', 'quantity' => '1', 'unit_price' => '10', 'vat_treatment' => 'standard']]);

        try {
            $this->pay($owner, $draft, '5.00');
            $this->fail('A draft accepted a payment.');
        } catch (\DomainException) {
        }

        $void = app(VoidInvoice::class)->handle($owner, $this->issuedInvoice($owner));
        $this->expectException(\DomainException::class);
        $this->pay($owner, $void, '5.00');
    }

    #[Test]
    public function a_reversal_restores_the_balance_and_keeps_the_original(): void
    {
        $owner = $this->owner();
        $invoice = $this->issuedInvoice($owner);
        $payment = $this->pay($owner, $invoice, '1050.00');

        $reversal = app(ReversePayment::class)->handle($owner, $payment, 'Card charge disputed');

        $this->assertSame('-1050.00', $reversal->amount);
        $this->assertSame('1050.00', $invoice->fresh()->balance());
        $this->assertSame(2, Payment::count());

        $this->expectException(\DomainException::class);
        app(ReversePayment::class)->handle($owner, $payment, 'again');
    }

    #[Test]
    public function an_invoice_with_payments_cannot_be_voided(): void
    {
        $owner = $this->owner();
        $invoice = $this->issuedInvoice($owner);
        $this->pay($owner, $invoice, '10.00');

        $this->expectException(\DomainException::class);
        app(VoidInvoice::class)->handle($owner, $invoice);
    }

    #[Test]
    public function an_unpaid_invoice_past_its_due_date_is_overdue(): void
    {
        $owner = $this->owner();
        $invoice = $this->issuedInvoice($owner, header: ['issue_date' => '2026-01-01', 'due_date' => '2026-01-15']);

        $this->assertSame(PaymentState::Overdue, $invoice->paymentState());
    }
}
