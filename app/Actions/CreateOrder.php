<?php

namespace App\Actions;

use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateOrder
{
    /**
     * @param  array<string, mixed>  $data  validated order fields plus "items": [{service_id, quantity}]
     */
    public function handle(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            $order = Order::create([...collect($data)->except('items')->all(), 'created_by' => $user->id]);
            $order->forceFill(['reference' => 'EV-'.(1000 + $order->id)])->save();

            $services = Service::query()->whereKey(collect($data['items'])->pluck('service_id'))->get()->keyBy('id');

            foreach ($data['items'] as $row) {
                $service = $services[$row['service_id']];

                // The price is copied onto the order, so a later catalog change
                // does not rewrite what was agreed with this customer.
                $item = $order->items()->create([
                    'service_id' => $service->id,
                    'description' => $service->name,
                    'quantity' => $row['quantity'],
                    'unit_price' => $service->unit_price,
                ]);

                if ($service->createsTask()) {
                    $order->tasks()->create([
                        'order_item_id' => $item->id,
                        'title' => $service->task_title,
                        'team' => $service->task_team,
                        'status' => TaskStatus::Pending,
                    ]);
                }
            }

            ActivityLog::record('order.created', $order, "Created {$order->reference} for {$order->customer_name}", $user);

            return $order->load('items', 'tasks');
        });
    }
}
