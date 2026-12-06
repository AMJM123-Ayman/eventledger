@extends('layouts.app')
@section('title', $order->reference)

@section('content')
@php [$done, $total] = [$tasks->filter(fn ($t) => $t->status->isFinished())->count(), $tasks->count()]; @endphp
<div class="page-head">
    <div>
        <div class="crumb"><a href="{{ route('orders.index') }}">{{ auth()->user()->plansEvents() ? 'Orders' : 'My events' }}</a> /</div>
        <h1>{{ $order->reference }} &middot; {{ $order->event_type }}</h1>
        <p>{{ $order->customer_name }} &middot; {{ $order->event_date->format('l j F Y') }}</p>
    </div>
    @if ($canSeeMoney)
        <div class="page-actions">
            <a class="btn" href="{{ route('expenses.index', ['order' => $order->id]) }}#new-expense">Add cost</a>
            <a class="btn" href="{{ route('orders.profit', $order) }}"><x-icon name="chart"/> Profit</a>
            <a class="btn btn-primary" href="{{ route('invoices.create', ['order' => $order->id]) }}"><x-icon name="invoice"/> Invoice</a>
        </div>
    @endif
</div>

<div class="grid grid-main">
    <div class="stack">
        <section class="card">
            <div class="card-head">
                <div><h2>Tasks</h2><p>{{ $done }} of {{ $total }} ready</p></div>
                <div style="width: 180px"><x-progress :done="$done" :total="$total"/></div>
            </div>
            @if ($tasks->isEmpty())
                <div class="empty">No tasks for this order.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Task</th><th>Team</th><th>Status</th><th class="right">Update</th></tr></thead>
                        <tbody>
                        @foreach ($tasks as $task)
                            <tr>
                                <td>{{ $task->title }}</td>
                                <td>{{ $task->team->label() }}</td>
                                <td><span @class(['badge', 'ok' => $task->status->isFinished(), 'warn' => $task->status === \App\Enums\TaskStatus::InProgress])>{{ $task->status->label() }}</span></td>
                                <td class="right">
                                    @can('update', $task)
                                        <form method="POST" action="{{ route('tasks.status', $task) }}">
                                            @csrf @method('PATCH')
                                            <label class="sr-only" for="status-{{ $task->id }}">Status for {{ $task->title }}</label>
                                            <select id="status-{{ $task->id }}" class="input" style="height: 30px; width: auto" name="status" data-autosubmit>
                                                @foreach (\App\Enums\TaskStatus::cases() as $status)
                                                    <option value="{{ $status->value }}" @selected($task->status === $status)>{{ $status->label() }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card">
            <div class="card-head"><h2>Services booked</h2></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Service</th><th class="right">Qty</th>@if ($canSeeMoney)<th class="right">Unit price</th><th class="right">Amount</th>@endif</tr></thead>
                    <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>{{ $item->description }}</td>
                            <td class="right num">{{ rtrim(rtrim($item->quantity, '0'), '.') }}</td>
                            @if ($canSeeMoney)
                                <td class="right num">{{ \App\Support\Money::format($item->unit_price, false) }}</td>
                                <td class="right num">@money(\App\Support\Money::mul($item->quantity, $item->unit_price))</td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        @if ($canSeeMoney)
            <section class="card">
                <div class="card-head"><h2>Invoices</h2></div>
                @if ($invoices->isEmpty())
                    <div class="empty">Not invoiced yet. <a class="link" href="{{ route('invoices.create', ['order' => $order->id]) }}">Create the invoice</a></div>
                @else
                    <table class="table">
                        <tbody>
                        @foreach ($invoices as $invoice)
                            <tr class="row-link" data-href="{{ route('invoices.show', $invoice) }}">
                                <td><a href="{{ route('invoices.show', $invoice) }}"><strong>{{ $invoice->displayNumber() }}</strong></a></td>
                                <td><x-payment-badge :invoice="$invoice"/></td>
                                <td class="right num">@money($invoice->total)</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        @endif
    </div>

    <div class="stack">
        <section class="card">
            <div class="card-head"><h2>Details</h2><span @class(['badge', 'ok' => $order->status === \App\Enums\OrderStatus::Completed, 'accent' => $order->status === \App\Enums\OrderStatus::InPreparation, 'info' => $order->status === \App\Enums\OrderStatus::Confirmed])>{{ $order->status->label() }}</span></div>
            <div class="card-body">
                <dl class="dl">
                    <dt>Customer</dt><dd>{{ $order->customer_name }}</dd>
                    <dt>Phone</dt><dd><a class="link" href="tel:{{ preg_replace('/[^0-9+]/', '', $order->customer_phone) }}">{{ $order->customer_phone }}</a></dd>
                    <dt>Setup</dt><dd>{{ $order->event_date->format('D j M') }}{{ $order->setup_time ? ', '.substr($order->setup_time, 0, 5) : '' }}</dd>
                    <dt>Venue</dt><dd>{{ $order->venue }}<div class="small muted">{{ $order->emirate }}</div></dd>
                    @if ($order->maps_url)
                        <dt>Location</dt><dd><a class="link" href="{{ $order->maps_url }}" target="_blank" rel="noopener">Open in Google Maps</a></dd>
                    @endif
                    <dt>Hotel approval</dt><dd>{{ $order->hotel_approval->label() }}</dd>
                    <dt>Booked by</dt><dd>{{ $order->creator?->name ?? '-' }}</dd>
                </dl>
            </div>
        </section>
        @if ($order->instructions)
            <section class="card">
                <div class="card-head"><h2>Instructions</h2></div>
                <div class="card-body">{!! nl2br(e($order->instructions)) !!}</div>
            </section>
        @endif
    </div>
</div>
@endsection
