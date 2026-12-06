@extends('layouts.app')
@section('title', $invoice->displayNumber())

@section('content')
<div class="page-head">
    <div>
        <div class="crumb"><a href="{{ route('invoices.index') }}">Invoices</a> /</div>
        <h1>{{ $invoice->displayNumber() }} <x-payment-badge :invoice="$invoice"/></h1>
        <p>{{ $invoice->customer_name }}@if ($invoice->order) &middot; <a class="link" href="{{ route('orders.show', $invoice->order) }}">{{ $invoice->order->reference }}</a>@endif</p>
    </div>
    <div class="page-actions">
        @if ($invoice->isDraft())
            <a class="btn" href="{{ route('invoices.edit', $invoice) }}">Edit</a>
            <form method="POST" action="{{ route('invoices.issue', $invoice) }}" onsubmit="return confirm('Issue this invoice? It gets the next number and can no longer be edited.')">
                @csrf
                <button type="submit" class="btn btn-primary">Issue invoice</button>
            </form>
        @else
            <a class="btn" href="{{ route('invoices.print', $invoice) }}" target="_blank"><x-icon name="printer"/> Print / PDF</a>
            @if ($invoice->isIssued() && \App\Support\Money::isZero($invoice->amount_paid))
                <form method="POST" action="{{ route('invoices.void', $invoice) }}" onsubmit="return confirm('Void this invoice? The number stays in the series.')">
                    @csrf
                    <button type="submit" class="btn btn-danger">Void</button>
                </form>
            @endif
        @endif
    </div>
</div>

<div class="grid grid-main">
    <div class="stack">
        <section class="card">
            <div class="card-body" style="display: flex; gap: 40px; flex-wrap: wrap">
                <dl class="dl" style="grid-template-columns: 80px 1fr">
                    <dt>Issued</dt><dd>{{ $invoice->issue_date->format('j M Y') }}</dd>
                    <dt>Due</dt><dd>{{ $invoice->due_date->format('j M Y') }}</dd>
                </dl>
                <dl class="dl" style="grid-template-columns: 80px 1fr">
                    <dt>Phone</dt><dd>{{ $invoice->customer_phone ?: '-' }}</dd>
                    <dt>TRN</dt><dd>{{ $invoice->customer_trn ?: '-' }}</dd>
                </dl>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Description</th><th class="right">Qty</th><th class="right">Unit</th><th class="right hide-sm">Discount</th><th class="right hide-sm">VAT</th><th class="right">Amount</th></tr></thead>
                    <tbody>
                    @foreach ($invoice->lines as $line)
                        <tr>
                            <td>{{ $line->description }}<div class="small muted">{{ $line->revenue_category }}</div></td>
                            <td class="right num">{{ rtrim(rtrim($line->quantity, '0'), '.') }}</td>
                            <td class="right num">{{ \App\Support\Money::format($line->unit_price, false) }}</td>
                            <td class="right num hide-sm">{{ \App\Support\Money::isZero($line->discount) ? '-' : '-'.\App\Support\Money::format($line->discount, false) }}</td>
                            <td class="right num hide-sm">{{ \App\Support\Money::format($line->vat_amount, false) }}<div class="small muted">{{ $line->vat_treatment->label() }}</div></td>
                            <td class="right num">{{ \App\Support\Money::format($line->line_total, false) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-body">
                <div class="totals">
                    <div><span class="muted">Subtotal</span><span class="num">{{ \App\Support\Money::format($invoice->subtotal, false) }}</span></div>
                    @unless (\App\Support\Money::isZero($invoice->discount_total))
                        <div><span class="muted">Discounts</span><span class="num">-{{ \App\Support\Money::format($invoice->discount_total, false) }}</span></div>
                    @endunless
                    <div><span class="muted">VAT</span><span class="num">{{ \App\Support\Money::format($invoice->vat_total, false) }}</span></div>
                    <div class="grand"><span>Total</span><span class="num">@money($invoice->total)</span></div>
                    @if ($invoice->isIssued())
                        <div><span class="muted">Paid</span><span class="num">{{ \App\Support\Money::format($invoice->amount_paid, false) }}</span></div>
                        <div><strong>Balance due</strong><strong class="num">@money($invoice->balance())</strong></div>
                    @endif
                </div>
            </div>
        </section>

        @if ($invoice->notes || $invoice->terms)
            <section class="card">
                <div class="card-body grid grid-2">
                    @if ($invoice->notes)<div><h3>Notes</h3><p class="muted">{!! nl2br(e($invoice->notes)) !!}</p></div>@endif
                    @if ($invoice->terms)<div><h3>Terms</h3><p class="muted">{!! nl2br(e($invoice->terms)) !!}</p></div>@endif
                </div>
            </section>
        @endif
    </div>

    <div class="stack">
        @if ($invoice->isIssued() && \App\Support\Money::isPositive($invoice->balance()))
            <section class="card">
                <div class="card-head"><h2>Record a payment</h2></div>
                <form method="POST" action="{{ route('payments.store', $invoice) }}" class="card-body stack">
                    @csrf
                    {{-- One key per page load, so a double click or a resent form books the money once. --}}
                    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $paymentKey) }}">
                    <div class="field">
                        <label for="amount">Amount (AED)</label>
                        <input id="amount" class="num" name="amount" inputmode="decimal" value="{{ old('amount', $invoice->balance()) }}" required>
                        <span class="hint">Deposits and part payments are fine. Balance due is @money($invoice->balance()).</span>
                        @error('amount')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="method">Method</label>
                            <select id="method" name="method">
                                @foreach ($methods as $method)
                                    <option value="{{ $method->value }}" @selected(old('method') === $method->value)>{{ $method->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="paid_on">Date</label>
                            <input id="paid_on" type="date" name="paid_on" value="{{ old('paid_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                        </div>
                    </div>
                    <div class="field">
                        <label for="reference">Reference</label>
                        <input id="reference" name="reference" value="{{ old('reference') }}" placeholder="Transfer or receipt number">
                    </div>
                    <button type="submit" class="btn btn-primary">Record payment</button>
                </form>
            </section>
        @endif

        <section class="card">
            <div class="card-head"><div><h2>Payments</h2><p>Entries are never edited. A mistake is reversed with a new entry.</p></div></div>
            <ul class="list">
                @forelse ($invoice->payments as $payment)
                    <li style="flex-wrap: wrap">
                        <div class="grow">
                            <div class="title">{{ $payment->isReversal() ? 'Reversal' : $payment->method->label() }}{{ $payment->reference ? ' · '.$payment->reference : '' }}</div>
                            <div class="sub">{{ $payment->paid_on->format('j M Y') }} &middot; {{ $payment->recorder?->name ?? 'System' }}{{ $payment->note ? ' · '.$payment->note : '' }}</div>
                        </div>
                        <span class="num {{ $payment->isReversal() ? 'neg' : '' }}">{{ \App\Support\Money::format($payment->amount, false) }}</span>
                        @if ($payment->reversal)
                            <span class="badge plain">Reversed</span>
                        @elseif (! $payment->isReversal())
                            <details style="width: 100%">
                                <summary class="small muted" style="cursor: pointer">Reverse this payment</summary>
                                <form method="POST" action="{{ route('payments.reverse', $payment) }}" style="display: flex; gap: 6px; margin-top: 8px">
                                    @csrf
                                    <label class="sr-only" for="reason-{{ $payment->id }}">Reason</label>
                                    <input class="input" id="reason-{{ $payment->id }}" name="reason" placeholder="Reason, e.g. card charge disputed" required style="height: 30px">
                                    <button type="submit" class="btn btn-sm btn-danger">Reverse</button>
                                </form>
                            </details>
                        @endif
                    </li>
                @empty
                    <li class="muted">No payments yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
@endsection
