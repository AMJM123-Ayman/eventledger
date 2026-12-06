@extends('layouts.app')
@section('title', 'Orders')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ auth()->user()->plansEvents() ? 'Orders' : 'My events' }}</h1>
        <p>{{ auth()->user()->plansEvents() ? 'Every booking, with its tasks and progress.' : 'Events your team has work on.' }}</p>
    </div>
    @can('create', \App\Models\Order::class)
        <div class="page-actions"><a class="btn btn-primary" href="{{ route('orders.create') }}"><x-icon name="plus"/> New order</a></div>
    @endcan
</div>

<div class="card">
    <div class="toolbar">
        <nav class="tabs" aria-label="When">
            @foreach (['upcoming' => 'Upcoming', 'past' => 'Past', 'all' => 'All'] as $key => $label)
                <a href="{{ route('orders.index', ['when' => $key, 'q' => $search ?: null]) }}" aria-current="{{ $when === $key ? 'true' : 'false' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <form method="GET" class="search" role="search">
            <input type="hidden" name="when" value="{{ $when }}">
            <x-icon name="search"/>
            <label class="sr-only" for="q">Search orders</label>
            <input class="input" id="q" name="q" value="{{ $search }}" placeholder="Reference, customer or venue">
        </form>
    </div>

    @if ($orders->isEmpty())
        <div class="empty">No orders match.</div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Order</th>
                    <th>Event date</th>
                    <th class="hide-sm">Venue</th>
                    <th class="hide-sm">Hotel approval</th>
                    <th>Tasks</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($orders as $order)
                    @php [$done, $total] = $order->taskProgress(); @endphp
                    <tr class="row-link" data-href="{{ route('orders.show', $order) }}">
                        <td><a href="{{ route('orders.show', $order) }}"><strong>{{ $order->reference }}</strong></a><div class="small muted">{{ $order->customer_name }} &middot; {{ $order->event_type }}</div></td>
                        <td class="num">{{ $order->event_date->format('D j M Y') }}@if ($order->setup_time)<div class="small muted">Setup {{ \Illuminate\Support\Str::of($order->setup_time)->substr(0, 5) }}</div>@endif</td>
                        <td class="hide-sm">{{ $order->venue }}<div class="small muted">{{ $order->emirate }}</div></td>
                        <td class="hide-sm">
                            @if ($order->hotel_approval === \App\Enums\HotelApproval::NotRequired)
                                <span class="muted small">Not required</span>
                            @else
                                <span @class(['badge', 'ok' => $order->hotel_approval === \App\Enums\HotelApproval::Approved, 'warn' => $order->hotel_approval === \App\Enums\HotelApproval::Pending])>{{ $order->hotel_approval->label() }}</span>
                            @endif
                        </td>
                        <td><x-progress :done="$done" :total="$total"/></td>
                        <td><span @class(['badge', 'ok' => $order->status === \App\Enums\OrderStatus::Completed, 'accent' => $order->status === \App\Enums\OrderStatus::InPreparation, 'info' => $order->status === \App\Enums\OrderStatus::Confirmed])>{{ $order->status->label() }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <x-pager :items="$orders"/>
    @endif
</div>
@endsection
