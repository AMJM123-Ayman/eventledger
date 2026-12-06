<?php

namespace App\Actions;

use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\User;

class UpdateTaskStatus
{
    public function handle(User $user, Task $task, TaskStatus $status): Task
    {
        $task->forceFill([
            'status' => $status,
            'completed_at' => $status->isFinished() ? ($task->completed_at ?? now()) : null,
        ])->save();

        ActivityLog::record('task.status', $task->loadMissing('order')->order, "{$task->title}: {$status->label()}", $user);

        return $task;
    }
}
