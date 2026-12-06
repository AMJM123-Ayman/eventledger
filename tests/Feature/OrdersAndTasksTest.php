<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Enums\Team;
use App\Models\Order;
use App\Models\Service;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrdersAndTasksTest extends TestCase
{
    use RefreshDatabase;

    private function service(string $name, ?Team $team, ?string $task, string $price = '100'): Service
    {
        return Service::create([
            'name' => $name, 'revenue_category' => 'Add-on services', 'unit_price' => $price,
            'vat_treatment' => 'standard', 'task_team' => $team, 'task_title' => $task,
        ]);
    }

    private function orderForm(array $items): array
    {
        return [
            'customer_name' => 'Sara Youssef',
            'customer_phone' => '+971 50 123 4567',
            'event_type' => 'Birthday',
            'event_date' => now()->addDays(5)->toDateString(),
            'setup_time' => '16:30',
            'emirate' => 'Dubai',
            'venue' => 'Private villa, Al Barsha',
            'maps_url' => 'https://maps.google.com/?q=Al+Barsha',
            'hotel_approval' => 'not_required',
            'items' => $items,
        ];
    }

    #[Test]
    public function picking_services_creates_their_tasks_for_the_right_teams(): void
    {
        $flowers = $this->service('Fresh flowers', Team::Florist, 'Prepare fresh flowers');
        $cake = $this->service('Custom cake', Team::Procurement, 'Order and collect cake');
        $hour = $this->service('Extra hour', null, null);

        $this->actingAs($this->coordinator())->post('/orders', $this->orderForm([
            ['service_id' => $flowers->id, 'quantity' => 2],
            ['service_id' => $cake->id, 'quantity' => 1],
            ['service_id' => $hour->id, 'quantity' => 1],
            ['service_id' => '', 'quantity' => 1],
        ]))->assertRedirect();

        $order = Order::sole();
        $this->assertSame('EV-'.(1000 + $order->id), $order->reference);
        $this->assertCount(3, $order->items);
        $this->assertEqualsCanonicalizing(
            [Team::Florist, Team::Procurement],
            $order->tasks->pluck('team')->all(),
        );
        $this->assertTrue($order->tasks->every(fn (Task $t) => $t->status === TaskStatus::Pending));
    }

    #[Test]
    public function the_order_keeps_its_price_when_the_catalog_changes(): void
    {
        $flowers = $this->service('Fresh flowers', Team::Florist, 'Prepare', '450');
        $this->actingAs($this->coordinator())->post('/orders', $this->orderForm([['service_id' => $flowers->id, 'quantity' => 1]]));

        $flowers->update(['unit_price' => '500']);

        $this->assertSame('450.00', Order::sole()->items->first()->unit_price);
    }

    #[Test]
    public function an_order_needs_at_least_one_service_and_a_future_date(): void
    {
        $form = $this->orderForm([]);
        $form['event_date'] = now()->subDay()->toDateString();

        $this->actingAs($this->coordinator())->post('/orders', $form)
            ->assertSessionHasErrors(['items', 'event_date']);

        $this->assertSame(0, Order::count());
    }

    #[Test]
    public function a_team_member_moves_their_task_along(): void
    {
        $flowers = $this->service('Fresh flowers', Team::Florist, 'Prepare fresh flowers');
        $this->actingAs($this->coordinator())->post('/orders', $this->orderForm([['service_id' => $flowers->id, 'quantity' => 1]]));
        $task = Task::sole();

        $this->actingAs($this->staff(Team::Florist))
            ->patch("/tasks/{$task->id}/status", ['status' => 'ready'])
            ->assertRedirect();

        $task->refresh();
        $this->assertSame(TaskStatus::Ready, $task->status);
        $this->assertNotNull($task->completed_at);
        $this->assertSame([1, 1], Order::sole()->load('tasks')->taskProgress());
    }
}
