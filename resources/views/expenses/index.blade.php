@extends('layouts.app')
@section('title', 'Expenses')

@section('content')
<div class="page-head">
    <div><h1>Expenses</h1><p>Every purchase is entered once. Link it to an order and it counts as that event's cost.</p></div>
</div>

<div class="grid grid-main">
    <section class="card">
        <div class="toolbar">
            <form method="GET" class="period">
                <label class="small muted" for="category">Category</label>
                <select class="input" id="category" name="category" data-autosubmit>
                    <option value="">All categories</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected($category === $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        @if ($expenses->isEmpty())
            <div class="empty">No expenses recorded.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Date</th><th>Description</th><th class="hide-sm">Category</th><th class="hide-sm">Order</th><th class="right">Net</th><th class="right hide-sm">VAT</th></tr></thead>
                    <tbody>
                    @foreach ($expenses as $expense)
                        <tr>
                            <td class="num">{{ $expense->spent_on->format('j M Y') }}</td>
                            <td>{{ $expense->description }}@if ($expense->supplier)<div class="small muted">{{ $expense->supplier }}</div>@endif</td>
                            <td class="hide-sm">{{ $expense->category->name }}</td>
                            <td class="hide-sm">
                                @if ($expense->order)
                                    <a class="link" href="{{ route('orders.profit', $expense->order) }}">{{ $expense->order->reference }}</a>
                                @else
                                    <span class="muted small">Overhead</span>
                                @endif
                            </td>
                            <td class="right num">{{ \App\Support\Money::format($expense->net_amount, false) }}</td>
                            <td class="right num muted hide-sm">{{ \App\Support\Money::format($expense->vat_amount, false) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <x-pager :items="$expenses"/>
        @endif
    </section>

    <div class="stack">
        <section class="card" id="new-expense">
            <div class="card-head"><h2>Record an expense</h2></div>
            <form method="POST" action="{{ route('expenses.store') }}" class="card-body stack">
                @csrf
                <div class="field">
                    <label for="description">Description</label>
                    <input id="description" name="description" value="{{ old('description') }}" required>
                    @error('description')<span class="error">{{ $message }}</span>@enderror
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="expense_category_id">Category</label>
                        <select id="expense_category_id" name="expense_category_id" required>
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}" @selected((string) old('expense_category_id') === (string) $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="spent_on">Date</label>
                        <input id="spent_on" type="date" name="spent_on" value="{{ old('spent_on', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                    </div>
                    <div class="field">
                        <label for="net_amount">Amount excl. VAT</label>
                        <input id="net_amount" class="num" name="net_amount" inputmode="decimal" value="{{ old('net_amount') }}" required>
                        @error('net_amount')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="vat_amount">VAT paid</label>
                        <input id="vat_amount" class="num" name="vat_amount" inputmode="decimal" value="{{ old('vat_amount') }}" placeholder="0.00">
                        @error('vat_amount')<span class="error">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="field">
                    <label for="supplier">Supplier</label>
                    <input id="supplier" name="supplier" value="{{ old('supplier') }}">
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="order_id">For order</label>
                        <select id="order_id" name="order_id">
                            <option value="">General overhead</option>
                            @foreach ($orders as $order)
                                <option value="{{ $order->id }}" @selected((string) old('order_id', $prefillOrder) === (string) $order->id)>{{ $order->reference }} &middot; {{ $order->customer_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="method">Paid by</label>
                        <select id="method" name="method">
                            @foreach ($methods as $method)
                                <option value="{{ $method->value }}" @selected(old('method') === $method->value)>{{ $method->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Save expense</button>
            </form>
        </section>

        <section class="card">
            <div class="card-head"><div><h2>Categories</h2><p>Add your own. No code change needed.</p></div></div>
            <form method="POST" action="{{ route('expense-categories.store') }}" class="card-body" style="display: flex; gap: 8px">
                @csrf
                <label class="sr-only" for="name">New category</label>
                <input class="input" id="name" name="name" placeholder="e.g. Licences and permits" required>
                <button type="submit" class="btn">Add</button>
            </form>
        </section>
    </div>
</div>
@endsection
