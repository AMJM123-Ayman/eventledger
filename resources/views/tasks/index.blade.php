@extends('layouts.app')
@section('title', 'Tasks')

@section('content')
@php $planner = auth()->user()->plansEvents(); @endphp
<div class="page-head">
    <div>
        <h1>{{ $planner ? 'Tasks' : 'My tasks' }}</h1>
        <p>{{ $planner ? 'Work across all teams, soonest event first.' : $team?->label().' team. Move each task along as you go.' }}</p>
    </div>
</div>

<div class="card">
    <div class="toolbar">
        @if ($planner)
            <nav class="tabs" aria-label="Team">
                <a href="{{ route('tasks.index', ['finished' => $showFinished ?: null]) }}" aria-current="{{ $team === null ? 'true' : 'false' }}">All teams</a>
                @foreach ($teams as $t)
                    <a href="{{ route('tasks.index', ['team' => $t->value, 'finished' => $showFinished ?: null]) }}" aria-current="{{ $team === $t ? 'true' : 'false' }}">{{ $t->label() }}</a>
                @endforeach
            </nav>
        @else
            <span></span>
        @endif
        <a class="btn btn-sm" href="{{ route('tasks.index', ['team' => $planner ? $team?->value : null, 'finished' => $showFinished ? null : 1]) }}">{{ $showFinished ? 'Hide finished' : 'Show finished' }}</a>
    </div>

    @if ($tasks->isEmpty())
        <div class="empty">Nothing waiting. Nice.</div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Event</th><th>Task</th>@if ($planner)<th class="hide-sm">Team</th>@endif<th class="hide-sm">Venue</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($tasks as $task)
                    @php $late = $task->order->event_date->isPast() && ! $task->order->event_date->isToday() && ! $task->status->isFinished(); @endphp
                    <tr>
                        <td class="num">
                            <a href="{{ route('orders.show', $task->order) }}"><strong>{{ $task->order->event_date->format('D j M') }}</strong></a>
                            <div class="small muted">{{ $task->order->reference }}{{ $task->order->setup_time ? ' · '.substr($task->order->setup_time, 0, 5) : '' }}</div>
                        </td>
                        <td>{{ $task->title }} @if ($late)<span class="badge bad">Late</span>@endif</td>
                        @if ($planner)<td class="hide-sm">{{ $task->team->label() }}</td>@endif
                        <td class="hide-sm">{{ $task->order->venue }}<div class="small muted">{{ $task->order->emirate }}</div></td>
                        <td>
                            <form method="POST" action="{{ route('tasks.status', $task) }}">
                                @csrf @method('PATCH')
                                <label class="sr-only" for="s-{{ $task->id }}">Status</label>
                                <select id="s-{{ $task->id }}" class="input" style="height: 30px; width: auto" name="status" data-autosubmit>
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status->value }}" @selected($task->status === $status)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <x-pager :items="$tasks"/>
    @endif
</div>
@endsection
