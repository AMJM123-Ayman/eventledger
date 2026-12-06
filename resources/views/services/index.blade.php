@extends('layouts.app')
@section('title', 'Services & prices')

@section('content')
<div class="page-head">
    <div><h1>Services &amp; prices</h1><p>The catalog used on orders and invoices. New services work straight away, no developer needed.</p></div>
</div>

<div class="grid grid-main">
    <section class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Service</th><th class="hide-sm">Category</th><th class="right">Price</th><th>Creates task</th><th></th></tr></thead>
                <tbody>
                @foreach ($services as $item)
                    <tr @class(['muted' => ! $item->is_active])>
                        <td><strong>{{ $item->name }}</strong>@unless ($item->is_active) <span class="badge plain">Hidden</span>@endunless<div class="small muted">{{ $item->vat_treatment->label() }}</div></td>
                        <td class="hide-sm">{{ $item->revenue_category }}</td>
                        <td class="right num">{{ \App\Support\Money::format($item->unit_price, false) }}</td>
                        <td>@if ($item->createsTask()){{ $item->task_team->label() }}<div class="small muted">{{ $item->task_title }}</div>@else<span class="muted small">None</span>@endif</td>
                        <td class="right"><a class="btn btn-sm" href="{{ route('services.edit', $item) }}">Edit</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-head"><h2>Add a service</h2></div>
        <form method="POST" action="{{ route('services.store') }}" class="card-body stack">
            @csrf
            @include('services._fields')
            <button type="submit" class="btn btn-primary">Add to catalog</button>
        </form>
    </section>
</div>
@endsection
