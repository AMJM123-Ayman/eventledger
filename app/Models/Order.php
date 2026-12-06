<?php

namespace App\Models;

use App\Enums\HotelApproval;
use App\Enums\OrderStatus;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'customer_name', 'customer_phone', 'event_type', 'event_date', 'setup_time',
    'emirate', 'venue', 'maps_url', 'hotel_approval', 'instructions', 'status', 'created_by',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'status' => OrderStatus::class,
            'hotel_approval' => HotelApproval::class,
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Needs tasks loaded, or tasks_count and finished_tasks_count from withCount(). */
    public function taskProgress(): array
    {
        if (isset($this->attributes['tasks_count'])) {
            return [(int) $this->attributes['finished_tasks_count'], (int) $this->attributes['tasks_count']];
        }

        $finished = $this->tasks->filter(fn (Task $task) => $task->status->isFinished())->count();

        return [$finished, $this->tasks->count()];
    }

    public static function finishedTaskStatuses(): array
    {
        return [TaskStatus::Ready->value, TaskStatus::Done->value];
    }
}
