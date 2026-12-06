<?php

namespace Tests\Feature;

use App\Actions\CreateOrder;
use App\Enums\Team;
use App\Models\Order;
use App\Models\Service;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Permissions are checked on the server. Each test asks for the page or posts
 * the form directly, the way someone typing a URL would, not through a menu.
 */
class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function orderWithFloristTask(): Order
    {
        $service = Service::create([
            'name' => 'Fresh flowers', 'revenue_category' => 'Add-on services', 'unit_price' => '450',
            'vat_treatment' => 'standard', 'task_team' => Team::Florist, 'task_title' => 'Prepare flowers',
        ]);

        return app(CreateOrder::class)->handle($this->owner(), [
            'customer_name' => 'Priya Nair', 'customer_phone' => '+971 50 000 0000', 'event_type' => 'Birthday',
            'event_date' => now()->addDays(3)->toDateString(), 'emirate' => 'Dubai', 'venue' => 'Address Downtown',
            'hotel_approval' => 'pending', 'items' => [['service_id' => $service->id, 'quantity' => 2]],
        ]);
    }

    #[Test]
    public function guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/invoices')->assertRedirect('/login');
    }

    #[Test]
    public function only_the_owner_reaches_finance_pages(): void
    {
        $order = $this->orderWithFloristTask();
        $invoice = $this->issuedInvoice($this->owner());

        foreach ([$this->coordinator(), $this->staff(Team::Florist)] as $user) {
            $this->actingAs($user)->get('/invoices')->assertForbidden();
            $this->actingAs($user)->get("/invoices/{$invoice->id}")->assertForbidden();
            $this->actingAs($user)->get('/expenses')->assertForbidden();
            $this->actingAs($user)->get("/orders/{$order->id}/profit")->assertForbidden();
            $this->actingAs($user)->get('/services')->assertForbidden();
            $this->actingAs($user)->post("/invoices/{$invoice->id}/payments", [
                'amount' => '1', 'method' => 'cash', 'paid_on' => '2026-11-02', 'idempotency_key' => fake()->uuid(),
            ])->assertForbidden();
        }

        $this->assertSame('0.00', $invoice->fresh()->amount_paid);
    }

    #[Test]
    public function non_owners_are_redirected_away_from_the_finance_dashboard(): void
    {
        $this->actingAs($this->coordinator())->get('/')->assertRedirect('/orders');
        $this->actingAs($this->staff(Team::Installation))->get('/')->assertRedirect('/tasks');
    }

    #[Test]
    public function prices_never_reach_a_team_members_screen(): void
    {
        $order = $this->orderWithFloristTask();

        $this->actingAs($this->staff(Team::Florist))->get("/orders/{$order->id}")
            ->assertOk()
            ->assertSee('Prepare flowers')
            ->assertDontSee('450')
            ->assertDontSee('AED');

        $this->actingAs($this->coordinator())->get("/orders/{$order->id}")
            ->assertOk()
            ->assertDontSee('AED');

        $this->actingAs($this->owner())->get("/orders/{$order->id}")
            ->assertSee('AED 900.00');
    }

    #[Test]
    public function a_team_member_cannot_open_an_order_their_team_has_no_work_on(): void
    {
        $order = $this->orderWithFloristTask();

        $this->actingAs($this->staff(Team::Installation))->get("/orders/{$order->id}")->assertForbidden();
    }

    #[Test]
    public function a_team_member_cannot_update_another_teams_task(): void
    {
        $this->orderWithFloristTask();
        $task = Task::sole();

        $this->actingAs($this->staff(Team::Installation))
            ->patch("/tasks/{$task->id}/status", ['status' => 'done'])
            ->assertForbidden();

        $this->assertSame('pending', $task->fresh()->status->value);
    }

    #[Test]
    public function team_members_cannot_create_orders(): void
    {
        $this->actingAs($this->staff(Team::Florist))->get('/orders/create')->assertForbidden();
        $this->actingAs($this->staff(Team::Florist))->post('/orders', [])->assertForbidden();
    }

    #[Test]
    public function login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'someone@example.test', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'someone@example.test', 'password' => 'wrong'])->assertStatus(429);
    }
}
