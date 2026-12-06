<?php

namespace App\Http\Controllers;

use App\Actions\UpdateTaskStatus;
use App\Enums\TaskStatus;
use App\Enums\Team;
use App\Models\Order;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $team = $user->plansEvents()
            ? Team::tryFrom((string) $request->query('team'))
            : $user->team;
        $showFinished = $request->boolean('finished');

        $tasks = Task::query()
            ->with('order:id,reference,customer_name,event_date,setup_time,venue,emirate')
            ->when($team, fn ($q) => $q->where('tasks.team', $team->value))
            ->when(! $user->plansEvents() && $team === null, fn ($q) => $q->whereRaw('1 = 0'))
            ->when(! $showFinished, fn ($q) => $q->whereNotIn('tasks.status', Order::finishedTaskStatuses()))
            ->join('orders', 'orders.id', '=', 'tasks.order_id')
            ->orderBy('orders.event_date')
            ->select('tasks.*')
            ->paginate(25)
            ->withQueryString();

        return view('tasks.index', [
            'tasks' => $tasks,
            'team' => $team,
            'teams' => Team::cases(),
            'statuses' => TaskStatus::cases(),
            'showFinished' => $showFinished,
        ]);
    }

    public function updateStatus(Request $request, Task $task, UpdateTaskStatus $update): RedirectResponse
    {
        Gate::authorize('update', $task);

        $data = $request->validate(['status' => ['required', Rule::enum(TaskStatus::class)]]);
        $update->handle($request->user(), $task, TaskStatus::from($data['status']));

        return back()->with('status', "{$task->title} marked {$task->status->label()}.");
    }
}
