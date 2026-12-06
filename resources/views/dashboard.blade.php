@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@php
    $presets = ['month' => 'This month', 'quarter' => 'Quarter', 'year' => 'This year', '12m' => 'Last 12 months'];
    $bucketWord = ['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly'][$trend['bucket']];
@endphp

<div class="page-head">
    <div>
        <h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ strtok(auth()->user()->name, ' ') }}</h1>
        <p>{{ $period->label() }}. Figures are net of VAT unless marked.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('orders.create') }}" class="btn"><x-icon name="plus"/> New order</a>
        <a href="{{ route('invoices.create') }}" class="btn btn-primary"><x-icon name="plus"/> New invoice</a>
    </div>
</div>

<div class="card" style="margin-bottom: 16px">
    <div class="toolbar" style="border-bottom: 0">
        <nav class="tabs" aria-label="Period">
            @foreach ($presets as $key => $label)
                <a href="{{ route('dashboard', ['range' => $key]) }}" aria-current="{{ $period->preset === $key ? 'true' : 'false' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <form method="GET" class="period">
            <input type="hidden" name="range" value="custom">
            <label class="sr-only" for="from">From</label>
            <input class="input" type="date" id="from" name="from" value="{{ $period->from->toDateString() }}">
            <span class="muted">to</span>
            <label class="sr-only" for="to">To</label>
            <input class="input" type="date" id="to" name="to" value="{{ $period->to->toDateString() }}">
            <button class="btn btn-sm" type="submit">Apply</button>
        </form>
    </div>
</div>

<div class="kpis">
    <div class="card kpi feature">
        <div class="label">Revenue</div>
        <div class="value"><span class="cur">AED</span>{{ \App\Support\Money::format($summary['revenue'], false) }}</div>
        <div class="meta">{{ $summary['invoice_count'] }} invoices issued</div>
    </div>
    <div class="card kpi">
        <div class="label">Expenses</div>
        <div class="value"><span class="cur">AED</span>{{ \App\Support\Money::format($summary['expenses'], false) }}</div>
        <div class="meta">{{ \App\Support\Money::format($summary['direct_costs']) }} direct event costs</div>
    </div>
    <div class="card kpi">
        <div class="label">Net operating profit</div>
        <div class="value {{ str_starts_with($summary['net_profit'], '-') ? 'neg' : '' }}"><span class="cur">AED</span>{{ \App\Support\Money::format($summary['net_profit'], false) }}</div>
        <div class="meta">Gross profit @money($summary['gross_profit']){{ $summary['net_margin'] !== null ? ' · '.$summary['net_margin'].'% net margin' : '' }}</div>
    </div>
    <div class="card kpi">
        <div class="label">Owed by customers</div>
        <div class="value"><span class="cur">AED</span>{{ \App\Support\Money::format($summary['outstanding'], false) }}</div>
        <div class="meta">
            @if ($summary['overdue_count'] > 0)
                <a class="link" href="{{ route('invoices.index', ['show' => 'overdue']) }}">{{ $summary['overdue_count'] }} overdue, @money($summary['overdue'])</a>
            @else
                Nothing overdue
            @endif
        </div>
    </div>
</div>

<div class="card" style="margin-bottom: 16px">
    <div class="mini-stats">
        <div><div class="label">Invoiced incl. VAT</div><div class="value">@money($summary['invoiced'])</div></div>
        <div><div class="label">Cash collected</div><div class="value">@money($summary['collected'])</div></div>
        <div><div class="label">VAT collected / paid</div><div class="value">{{ \App\Support\Money::format($summary['vat_output'], false) }} / {{ \App\Support\Money::format($summary['vat_input'], false) }}</div></div>
        <div><div class="label">Net VAT due</div><div class="value">@money($summary['vat_payable'])</div></div>
    </div>
</div>

<div class="grid grid-main">
    <div class="stack">
        <section class="card">
            <div class="card-head">
                <div>
                    <h2>{{ $bucketWord }} revenue and expenses</h2>
                    <p>Bars show revenue and expenses, the line shows profit.</p>
                </div>
                <div class="legend hide-sm">
                    <span><i style="background: var(--accent)"></i>Revenue</span>
                    <span><i style="background: var(--line-strong)"></i>Expenses</span>
                    <span><i style="background: var(--gold)"></i>Profit</span>
                </div>
            </div>
            <div class="card-body"><div class="chart-box"><canvas id="trendChart" aria-label="Revenue and expenses chart" role="img"></canvas></div></div>
        </section>

        <div class="grid grid-2">
            <section class="card">
                <div class="card-head"><h2>Revenue by service</h2></div>
                <div class="card-body"><div class="chart-box short"><canvas id="revenueChart" role="img" aria-label="Revenue by service category"></canvas></div></div>
            </section>
            <section class="card">
                <div class="card-head"><h2>Expenses by category</h2></div>
                <div class="card-body"><div class="chart-box short"><canvas id="expenseChart" role="img" aria-label="Expenses by category"></canvas></div></div>
            </section>
        </div>

        <section class="card">
            <div class="card-head">
                <div><h2>Most profitable events</h2><p>Events held in this period, revenue less the costs linked to them.</p></div>
            </div>
            @if ($topEvents->isEmpty())
                <div class="empty">No invoiced events in this period.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Event</th><th class="hide-sm">Date</th><th class="right">Revenue</th><th class="right">Costs</th><th class="right">Profit</th><th class="right">Margin</th></tr></thead>
                        <tbody>
                        @foreach ($topEvents as $row)
                            <tr class="row-link" data-href="{{ route('orders.profit', $row['order']) }}">
                                <td><a href="{{ route('orders.profit', $row['order']) }}"><strong>{{ $row['order']->reference }}</strong></a> <span class="muted">{{ $row['order']->customer_name }}</span><div class="small muted">{{ $row['order']->event_type }}</div></td>
                                <td class="hide-sm">{{ $row['order']->event_date->format('j M') }}</td>
                                <td class="right num">{{ \App\Support\Money::format($row['revenue'], false) }}</td>
                                <td class="right num muted">{{ \App\Support\Money::format($row['costs'], false) }}</td>
                                <td class="right num pos"><strong>{{ \App\Support\Money::format($row['profit'], false) }}</strong></td>
                                <td class="right num">{{ $row['margin'] }}%</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <div class="stack">
        <section class="card">
            <div class="card-head">
                <div><h2>Next 14 days</h2><p>{{ $openTasks }} open tasks{{ $lateTasks ? ', '.$lateTasks.' late' : '' }}</p></div>
                <a class="link small" href="{{ route('orders.index') }}">All orders</a>
            </div>
            @if ($upcoming->isEmpty())
                <div class="empty">Nothing booked yet.</div>
            @else
                <ul class="list">
                    @foreach ($upcoming as $order)
                        @php [$done, $total] = $order->taskProgress(); @endphp
                        <li>
                            <div class="date-chip"><b>{{ $order->event_date->format('j') }}</b><span>{{ $order->event_date->format('M') }}</span></div>
                            <div class="grow">
                                <a class="title" href="{{ route('orders.show', $order) }}">{{ $order->reference }} &middot; {{ $order->event_type }}</a>
                                <div class="sub">{{ $order->venue }}, {{ $order->emirate }}</div>
                            </div>
                            <x-progress :done="$done" :total="$total"/>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card">
            <div class="card-head"><h2>Overdue invoices</h2><a class="link small" href="{{ route('invoices.index', ['show' => 'overdue']) }}">View all</a></div>
            @if ($overdueInvoices->isEmpty())
                <div class="empty">Everyone has paid on time.</div>
            @else
                <ul class="list">
                    @foreach ($overdueInvoices as $invoice)
                        <li>
                            <div class="grow">
                                <a class="title" href="{{ route('invoices.show', $invoice) }}">{{ $invoice->customer_name }}</a>
                                <div class="sub">{{ $invoice->number }} &middot; due {{ $invoice->due_date->diffForHumans() }}</div>
                            </div>
                            <span class="num neg">{{ \App\Support\Money::format($invoice->balance(), false) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card">
            <div class="card-head"><h2>Latest payments</h2></div>
            <ul class="list">
                @forelse ($recentPayments as $payment)
                    <li>
                        <div class="grow">
                            <a class="title" href="{{ route('invoices.show', $payment->invoice) }}">{{ $payment->invoice->customer_name }}</a>
                            <div class="sub">{{ $payment->paid_on->format('j M') }} &middot; {{ $payment->method->label() }}</div>
                        </div>
                        <span class="num {{ $payment->isReversal() ? 'neg' : 'pos' }}">{{ $payment->isReversal() ? '' : '+' }}{{ \App\Support\Money::format($payment->amount, false) }}</span>
                    </li>
                @empty
                    <li class="muted">No payments yet.</li>
                @endforelse
            </ul>
        </section>

        <section class="card">
            <div class="card-head"><h2>Recent activity</h2></div>
            <ul class="list activity">
                @forelse ($activity as $entry)
                    <li>
                        <span @class(['dot', 'money' => str_starts_with($entry->action, 'payment') || str_starts_with($entry->action, 'expense'), 'doc' => str_starts_with($entry->action, 'invoice')])></span>
                        <div class="grow">
                            <div class="small">{{ $entry->description }}</div>
                            <div class="sub">{{ $entry->user?->name ?? 'System' }} &middot; {{ $entry->created_at->diffForHumans() }}</div>
                        </div>
                    </li>
                @empty
                    <li class="muted">Nothing yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js"></script>
<script>
(() => {
    const trend = @json($trend);
    const revenueByCategory = @json($revenueByCategory);
    const expensesByCategory = @json($expensesByCategory);
    const charts = [];

    const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    const aed = (v) => 'AED ' + Number(v).toLocaleString('en-US', { maximumFractionDigits: 0 });

    function draw() {
        charts.forEach((c) => c.destroy());
        charts.length = 0;

        const ink = css('--ink-3'), line = css('--line'), accent = css('--accent'), gold = css('--gold'), muted = css('--line-strong');
        Chart.defaults.font.family = css('--font');
        Chart.defaults.color = ink;
        Chart.defaults.borderColor = line;

        const tooltip = { callbacks: { label: (c) => ` ${c.dataset.label || c.label}: ${aed(c.parsed.y ?? c.parsed.x ?? c.parsed)}` } };

        charts.push(new Chart(document.getElementById('trendChart'), {
            data: {
                labels: trend.labels,
                datasets: [
                    { type: 'line', label: 'Profit', data: trend.profit, borderColor: gold, backgroundColor: gold, borderWidth: 2, pointRadius: 0, pointHoverRadius: 4, tension: .3, order: 0 },
                    { type: 'bar', label: 'Revenue', data: trend.revenue, backgroundColor: accent, borderRadius: 4, maxBarThickness: 22, order: 1 },
                    { type: 'bar', label: 'Expenses', data: trend.expenses, backgroundColor: muted, borderRadius: 4, maxBarThickness: 22, order: 2 },
                ],
            },
            options: {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false }, tooltip },
                scales: {
                    x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
                    y: { ticks: { callback: (v) => Math.abs(v) >= 1000 ? (v / 1000) + 'k' : v }, grid: { color: line } },
                },
            },
        }));

        const palette = [accent, gold, '#6d8fb8', '#8c6fae', '#c0705a', '#5f9c74', '#b59a62', '#7b8794', '#a3667a', '#4f7f8c'];

        charts.push(new Chart(document.getElementById('revenueChart'), {
            type: 'bar',
            data: {
                labels: revenueByCategory.map((r) => r.label),
                datasets: [{ label: 'Revenue', data: revenueByCategory.map((r) => r.amount), backgroundColor: accent, borderRadius: 4, maxBarThickness: 18 }],
            },
            options: {
                indexAxis: 'y', maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => ' ' + aed(c.parsed.x) } } },
                scales: { x: { ticks: { callback: (v) => v >= 1000 ? (v / 1000) + 'k' : v } }, y: { grid: { display: false } } },
            },
        }));

        charts.push(new Chart(document.getElementById('expenseChart'), {
            type: 'doughnut',
            data: {
                labels: expensesByCategory.map((r) => r.label),
                datasets: [{ data: expensesByCategory.map((r) => r.amount), backgroundColor: palette, borderColor: css('--surface'), borderWidth: 2 }],
            },
            options: {
                maintainAspectRatio: false, cutout: '62%',
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 10, boxHeight: 10, font: { size: 11.5 } } },
                    tooltip: { callbacks: { label: (c) => ` ${c.label}: ${aed(c.parsed)}` } },
                },
            },
        }));
    }

    if (window.Chart) {
        draw();
        document.addEventListener('themechange', draw);
    } else {
        document.querySelectorAll('.chart-box').forEach((box) => box.innerHTML = '<div class="empty">Charts could not load. The figures above are unaffected.</div>');
    }
})();
</script>
@endpush
