@extends('layouts.app')
@section('title', 'Profit · '.$order->reference)

@section('content')
<div class="page-head">
    <div>
        <div class="crumb"><a href="{{ route('orders.index') }}">Orders</a> / <a href="{{ route('orders.show', $order) }}">{{ $order->reference }}</a> /</div>
        <h1>Event profit</h1>
        <p>{{ $order->customer_name }} &middot; {{ $order->event_type }} &middot; {{ $order->event_date->format('j M Y') }}</p>
    </div>
    <div class="page-actions">
        <a class="btn" href="{{ route('expenses.index', ['order' => $order->id]) }}#new-expense"><x-icon name="plus"/> Add a cost</a>
    </div>
</div>

@unless ($p['invoiced'])
    <div class="flash bad">This order has no issued invoice yet, so revenue shows as zero. The quoted value is @money($p['quoted']).</div>
@endunless

<section class="card" style="margin-bottom: 16px">
    <div class="profit-hero">
        <div><div class="label">Customer price, excl. VAT</div><div class="value">@money($p['revenue'])</div></div>
        <div><div class="label">Direct costs</div><div class="value">@money($p['costs'])</div></div>
        <div>
            <div class="label">Event profit{{ $p['margin'] !== null ? ' · '.$p['margin'].'% margin' : '' }}</div>
            <div class="value {{ str_starts_with($p['profit'], '-') ? 'neg' : 'pos' }}">@money($p['profit'])</div>
        </div>
    </div>
</section>

<div class="grid grid-main">
    <section class="card">
        <div class="card-head"><div><h2>Breakdown</h2><p>Only expenses linked to this order count here. Rent, salaries and other overheads stay out.</p></div></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Item</th><th class="right">Amount</th><th class="hide-sm" style="width: 32%">Share of price</th></tr></thead>
                <tbody>
                <tr>
                    <td><strong>Customer selling price</strong></td>
                    <td class="right num"><strong>@money($p['revenue'])</strong></td>
                    <td class="hide-sm"></td>
                </tr>
                @foreach ($p['cost_lines'] as $line)
                    @php $share = \App\Support\Money::ratio($line['amount'], $p['revenue']); @endphp
                    <tr>
                        <td>{{ $line['category'] }}</td>
                        <td class="right num">@money($line['amount'])</td>
                        <td class="hide-sm">
                            @if ($share !== null)
                                <span class="small muted">{{ $share }}%</span>
                                <div class="share"><span style="width: {{ min(100, (float) $share) }}%"></span></div>
                            @endif
                        </td>
                    </tr>
                @endforeach
                <tr class="total-row"><td>Total direct costs</td><td class="right num">@money($p['costs'])</td><td class="hide-sm"></td></tr>
                <tr class="total-row"><td>Event gross profit</td><td class="right num {{ str_starts_with($p['profit'], '-') ? 'neg' : 'pos' }}">@money($p['profit'])</td><td class="hide-sm"></td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-head"><h2>Expense entries</h2></div>
        <ul class="list">
            @forelse ($p['cost_lines']->flatMap(fn ($l) => $l['expenses']) as $expense)
                <li>
                    <div class="grow">
                        <div class="title">{{ $expense->description }}</div>
                        <div class="sub">{{ $expense->spent_on->format('j M') }} &middot; {{ $expense->supplier ?? $expense->category->name }}</div>
                    </div>
                    <span class="num">{{ \App\Support\Money::format($expense->net_amount, false) }}</span>
                </li>
            @empty
                <li class="muted">No costs recorded against this order.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
