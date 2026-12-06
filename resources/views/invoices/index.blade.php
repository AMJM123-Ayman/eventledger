@extends('layouts.app')
@section('title', 'Invoices')

@section('content')
<div class="page-head">
    <div><h1>Invoices</h1><p>Drafts can be changed freely. Once issued, an invoice is locked and numbered.</p></div>
    <div class="page-actions"><a class="btn btn-primary" href="{{ route('invoices.create') }}"><x-icon name="plus"/> New invoice</a></div>
</div>

<div class="card">
    <div class="toolbar">
        <nav class="tabs" aria-label="Filter">
            @foreach (['all' => 'All', 'open' => 'Unpaid', 'overdue' => 'Overdue', 'paid' => 'Paid', 'draft' => 'Drafts'] as $key => $label)
                <a href="{{ route('invoices.index', ['show' => $key, 'q' => $search ?: null]) }}" aria-current="{{ $filter === $key ? 'true' : 'false' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <form method="GET" class="search" role="search">
            <input type="hidden" name="show" value="{{ $filter }}">
            <x-icon name="search"/>
            <label class="sr-only" for="q">Search invoices</label>
            <input class="input" id="q" name="q" value="{{ $search }}" placeholder="Number or customer">
        </form>
    </div>

    @if ($invoices->isEmpty())
        <div class="empty">No invoices here.</div>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Number</th><th>Customer</th><th class="hide-sm">Issued</th><th class="hide-sm">Due</th><th class="right">Total</th><th class="right">Balance</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($invoices as $invoice)
                    <tr class="row-link" data-href="{{ route('invoices.show', $invoice) }}">
                        <td><a href="{{ route('invoices.show', $invoice) }}"><strong>{{ $invoice->displayNumber() }}</strong></a></td>
                        <td>{{ $invoice->customer_name }}</td>
                        <td class="hide-sm num">{{ $invoice->issue_date->format('j M Y') }}</td>
                        <td class="hide-sm num">{{ $invoice->due_date->format('j M Y') }}</td>
                        <td class="right num">{{ \App\Support\Money::format($invoice->total, false) }}</td>
                        <td class="right num {{ $invoice->isIssued() && \App\Support\Money::isPositive($invoice->balance()) ? '' : 'muted' }}">{{ $invoice->isIssued() ? \App\Support\Money::format($invoice->balance(), false) : '-' }}</td>
                        <td><x-payment-badge :invoice="$invoice"/></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <x-pager :items="$invoices"/>
    @endif
</div>
@endsection
