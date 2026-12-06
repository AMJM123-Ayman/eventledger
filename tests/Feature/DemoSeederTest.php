<?php

namespace Tests\Feature;

use App\Models\ExpenseCategory;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use App\Reports\EventProfitability;
use App\Support\Money;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_demo_data_is_consistent(): void
    {
        $this->seed(DatabaseSeeder::class);

        $example = Order::query()->where('customer_name', 'Mariam Al Suwaidi')->sole();
        $this->assertSame('3300.00', (new EventProfitability($example))->build()['profit']);

        // Every invoice's paid amount equals the sum of its payment rows.
        Invoice::query()->with('payments')->get()->each(function (Invoice $invoice) {
            $this->assertSame(
                Money::add('0', ...$invoice->payments->pluck('amount')->all()),
                $invoice->amount_paid,
                "Invoice {$invoice->id} amount_paid does not match its payments",
            );
            $this->assertLessThanOrEqual(0, Money::compare($invoice->amount_paid, $invoice->total));
        });

        $this->assertGreaterThan(100, Order::count());
        $this->assertGreaterThan(0, Payment::count());
        $this->assertSame(1, Invoice::query()->whereNull('number')->count());

        // Every screen renders with a full year of data, for each kind of user.
        $owner = User::where('email', 'owner@example.test')->sole();
        $order = Order::query()->where('event_date', '>=', today())->orderBy('event_date')->first();
        $issued = Invoice::query()->issued()->first();
        $draft = Invoice::query()->whereNull('number')->sole();
        // Real ids: MySQL keeps auto-increment counters across rolled-back tests.
        $service = Service::query()->firstOrFail();
        $category = ExpenseCategory::query()->firstOrFail();

        foreach ([
            '/', '/?range=month', '/?range=quarter', '/?range=year', '/?range=custom&from=2026-11-01&to=2026-11-30',
            '/orders', '/orders?when=past', '/orders?when=all&q=Villa', '/orders/create', "/orders/{$order->id}", "/orders/{$order->id}/profit",
            '/tasks', '/tasks?team=florist&finished=1', '/invoices', '/invoices?show=overdue', '/invoices?show=paid',
            "/invoices/create?order={$order->id}", "/invoices/{$issued->id}", "/invoices/{$issued->id}/print",
            "/invoices/{$draft->id}", "/invoices/{$draft->id}/edit", '/expenses', "/expenses?category={$category->id}", '/services', "/services/{$service->id}/edit",
        ] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }

        foreach (['coordinator', 'florist', 'installer'] as $who) {
            $user = User::where('email', "{$who}@example.test")->sole();
            $this->actingAs($user)->get('/orders')->assertOk();
            $this->actingAs($user)->get('/tasks')->assertOk();
        }
    }
}
