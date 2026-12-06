<?php

namespace Tests\Feature;

use App\Actions\CreateOrder;
use App\Actions\IssueInvoice;
use App\Actions\RecordExpense;
use App\Actions\RecordPayment;
use App\Actions\SaveDraftInvoice;
use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Reports\EventProfitability;
use App\Reports\FinanceReport;
use App\Reports\Period;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->owner();
    }

    /** The worked example from the client's brief. */
    private function briefExample(): Order
    {
        $service = Service::create(['name' => 'Villa birthday', 'revenue_category' => 'Event bookings', 'unit_price' => '5000', 'vat_treatment' => 'standard']);

        $order = app(CreateOrder::class)->handle($this->owner, [
            'customer_name' => 'Mariam', 'customer_phone' => '+971 50 000 0000', 'event_type' => 'Birthday',
            'event_date' => '2026-11-20', 'emirate' => 'Dubai', 'venue' => 'Villa', 'hotel_approval' => 'not_required',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ]);

        $invoice = app(IssueInvoice::class)->handle($this->owner, app(SaveDraftInvoice::class)->handle($this->owner, [
            'order_id' => $order->id, 'customer_name' => 'Mariam', 'issue_date' => '2026-11-10', 'due_date' => '2026-11-20',
            'lines' => [['description' => 'Villa birthday', 'revenue_category' => 'Event bookings', 'quantity' => '1', 'unit_price' => '5000', 'vat_treatment' => 'standard']],
        ]));

        app(RecordPayment::class)->handle($this->owner, $invoice, [
            'amount' => '5250.00', 'method' => 'bank_transfer', 'paid_on' => '2026-11-11', 'idempotency_key' => (string) Str::uuid(),
        ]);

        foreach (['Flowers and materials' => '600', 'Cake' => '250', 'Furniture rental' => '500', 'Transport' => '150', 'Other' => '200'] as $name => $amount) {
            $this->expense($name, $amount, '2026-11-18', $order);
        }

        return $order;
    }

    private function expense(string $category, string $net, string $on, ?Order $order = null): void
    {
        app(RecordExpense::class)->handle($this->owner, [
            'expense_category_id' => ExpenseCategory::firstOrCreate(['name' => $category])->id,
            'order_id' => $order?->id,
            'description' => $category,
            'spent_on' => $on,
            'net_amount' => $net,
            'vat_amount' => bcmul($net, '0.05', 2),
            'method' => 'card',
        ]);
    }

    #[Test]
    public function event_profit_matches_the_example_in_the_brief(): void
    {
        $p = (new EventProfitability($this->briefExample()))->build();

        $this->assertSame('5000.00', $p['revenue']);
        $this->assertSame('1700.00', $p['costs']);
        $this->assertSame('3300.00', $p['profit']);
        $this->assertSame('66.0', $p['margin']);
        $this->assertSame('Flowers and materials', $p['cost_lines']->first()['category']);
    }

    #[Test]
    public function company_overheads_do_not_land_on_an_event(): void
    {
        $order = $this->briefExample();
        $this->expense('Rent', '6500', '2026-11-01');

        $this->assertSame('3300.00', (new EventProfitability($order))->build()['profit']);
    }

    #[Test]
    public function the_dashboard_summary_follows_the_ledger(): void
    {
        $this->briefExample();
        $this->expense('Rent', '6500', '2026-11-01');

        $summary = (new FinanceReport(new Period(CarbonImmutable::parse('2026-11-01'), CarbonImmutable::parse('2026-11-30'))))->summary();

        $this->assertSame('5000.00', $summary['revenue']);
        $this->assertSame('5250.00', $summary['collected']);
        $this->assertSame('8200.00', $summary['expenses']);
        $this->assertSame('1700.00', $summary['direct_costs']);
        $this->assertSame('3300.00', $summary['gross_profit']);
        $this->assertSame('-3200.00', $summary['net_profit']);
        $this->assertSame('250.00', $summary['vat_output']);
        $this->assertSame('410.00', $summary['vat_input']);
        $this->assertSame('0.00', $summary['outstanding']);
    }

    #[Test]
    public function a_period_outside_the_activity_shows_nothing(): void
    {
        $this->briefExample();

        $summary = (new FinanceReport(new Period(CarbonImmutable::parse('2026-10-01'), CarbonImmutable::parse('2026-10-31'))))->summary();

        $this->assertSame('0.00', $summary['revenue']);
        $this->assertSame('0.00', $summary['expenses']);
    }

    #[Test]
    public function the_trend_puts_each_figure_in_its_bucket(): void
    {
        $this->briefExample();

        $trend = (new FinanceReport(new Period(CarbonImmutable::parse('2026-09-01'), CarbonImmutable::parse('2026-12-31'))))->trend();

        $this->assertSame('week', $trend['bucket']);

        $year = (new FinanceReport(new Period(CarbonImmutable::parse('2026-01-01'), CarbonImmutable::parse('2026-12-31'))))->trend();
        $this->assertSame('month', $year['bucket']);
        $this->assertSame('5000.00', $year['revenue'][10]);
        $this->assertSame('1700.00', $year['expenses'][10]);
        $this->assertSame('3300.00', $year['profit'][10]);
    }

    #[Test]
    public function the_owner_sees_the_dashboard_and_the_profit_page(): void
    {
        $order = $this->briefExample();

        $this->actingAs($this->owner)->get('/?range=year')->assertOk()->assertSee('Net operating profit');
        $this->actingAs($this->owner)->get("/orders/{$order->id}/profit")->assertOk()
            ->assertSee('AED 5,000.00')
            ->assertSee('AED 1,700.00')
            ->assertSee('AED 3,300.00');
    }
}
