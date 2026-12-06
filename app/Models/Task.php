<?php

namespace App\Models;

use App\Enums\TaskStatus;
use App\Enums\Team;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_item_id', 'title', 'team', 'status', 'completed_at'])]
class Task extends Model
{
    protected function casts(): array
    {
        return [
            'team' => Team::class,
            'status' => TaskStatus::class,
            'completed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
