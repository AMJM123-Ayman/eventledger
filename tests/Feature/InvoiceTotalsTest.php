<?php

namespace Tests\Feature;

use App\Actions\InvoiceCalculator;
use App\Actions\IssueInvoice;
use App\Actions\VoidInvoice;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class InvoiceTotalsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function vat_is_worked_out_per_line_after_discount(): void
    {
        $result = app(InvoiceCalculator::class)->calculate([
            ['description' => 'Dinner styling', 'quantity' => '1', 'unit_price' => '4200', 'discount' => '200', 'vat_treatment' => 'standard'],
            ['description' => 'Flowers', 'quantity' => '3', 'unit_price' => '149.99', 'vat_treatment' => 'standard'],
            ['description' => 'Shipped abroad', 'quantity' => '1', 'unit_price' => '600', 'vat_treatment' => 'zero_rated'],
            ['description' => 'Exempt item', 'quantity' => '2', 'unit_price' => '50', 'vat_treatment' => 'exempt'],
        ]);

        [$dinner, $flowers, $abroad, $exempt] = $result['lines'];

        $this->assertSame('4000.00', $dinner['net_amount']);
        $this->assertSame('200.00', $dinner['vat_amount']);
        $this->assertSame('449.97', $flowers['net_amount']);
        $this->assertSame('22.50', $flowers['vat_amount']);       // 22.4985 rounds up
        $this->assertSame('0.00', $abroad['vat_amount']);
        $this->assertSame('0.00', $exempt['vat_amount']);

        $this->assertSame('5349.97', $result['subtotal']);
        $this->assertSame('200.00', $result['discount_total']);
        $this->assertSame('222.50', $result['vat_total']);
        $this->assertSame('5372.47', $result['total']);
    }

    #[Test]
    public function the_printed_lines_always_add_up_to_the_total(): void
    {
        $lines = [];
        foreach (['0.33', '0.33', '0.34', '19.99', '7.07'] as $price) {
            $lines[] = ['description' => 'x', 'quantity' => '3', 'unit_price' => $price, 'vat_treatment' => 'standard'];
        }

        $result = app(InvoiceCalculator::class)->calculate($lines);
        $sum = array_reduce($result['lines'], fn ($carry, $line) => bcadd($carry, $line['line_total'], 2), '0');

        $this->assertSame($result['total'], $sum);
    }

    #[Test]
    public function a_discount_larger_than_the_line_is_refused(): void
    {
        $this->expectException(\DomainException::class);

        app(InvoiceCalculator::class)->calculate([
            ['description' => 'x', 'quantity' => '1', 'unit_price' => '100', 'discount' => '100.01', 'vat_treatment' => 'standard'],
        ]);
    }

    #[Test]
    public function issued_invoices_are_numbered_in_order_per_year(): void
    {
        $owner = $this->owner();

        $first = $this->issuedInvoice($owner);
        $second = $this->issuedInvoice($owner);
        $nextYear = $this->issuedInvoice($owner, header: ['issue_date' => '2027-01-03', 'due_date' => '2027-01-17']);

        $this->assertSame('INV-2026-0001', $first->number);
        $this->assertSame('INV-2026-0002', $second->number);
        $this->assertSame('INV-2027-0001', $nextYear->number);
    }

    #[Test]
    public function a_draft_has_no_number_and_cannot_be_issued_twice(): void
    {
        $owner = $this->owner();
        $draft = $this->draftInvoice($owner, [['description' => 'x', 'quantity' => '1', 'unit_price' => '10', 'vat_treatment' => 'standard']]);

        $this->assertNull($draft->number);

        app(IssueInvoice::class)->handle($owner, $draft);

        $this->expectException(\DomainException::class);
        app(IssueInvoice::class)->handle($owner, $draft);
    }

    #[Test]
    public function voiding_keeps_the_number(): void
    {
        $owner = $this->owner();
        $invoice = app(VoidInvoice::class)->handle($owner, $this->issuedInvoice($owner));

        $this->assertSame(InvoiceStatus::Void, $invoice->status);
        $this->assertSame('INV-2026-0001', $invoice->fresh()->number);
    }

    #[Test]
    public function the_owner_can_build_and_issue_an_invoice_through_the_form(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post('/invoices', [
            'customer_name' => 'Walk-in customer',
            'issue_date' => '2026-12-01',
            'due_date' => '2026-12-15',
            'lines' => [
                ['description' => 'New service nobody coded', 'quantity' => '2', 'unit_price' => '125.50', 'vat_treatment' => 'standard'],
                ['description' => '', 'quantity' => '1', 'unit_price' => '', 'vat_treatment' => 'standard'],
            ],
        ])->assertRedirect();

        $invoice = Invoice::sole();
        $this->assertSame('263.55', $invoice->total);
        $this->assertCount(1, $invoice->lines);

        $this->actingAs($owner)->post("/invoices/{$invoice->id}/issue")->assertRedirect();
        $this->assertSame('INV-2026-0001', $invoice->fresh()->number);
    }

    #[Test]
    public function an_issued_invoice_cannot_be_edited(): void
    {
        $owner = $this->owner();
        $invoice = $this->issuedInvoice($owner);

        $this->actingAs($owner)->from("/invoices/{$invoice->id}")->put("/invoices/{$invoice->id}", [
            'customer_name' => 'Changed',
            'issue_date' => '2026-11-01',
            'due_date' => '2026-11-15',
            'lines' => [['description' => 'x', 'quantity' => '1', 'unit_price' => '1', 'vat_treatment' => 'standard']],
        ])->assertSessionHasErrors('action');

        $this->assertSame('Test Customer', $invoice->fresh()->customer_name);
    }
}
