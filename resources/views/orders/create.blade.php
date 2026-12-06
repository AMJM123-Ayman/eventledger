@extends('layouts.app')
@section('title', 'New order')

@section('content')
@php $oldItems = old('items', [['service_id' => '', 'quantity' => 1], ['service_id' => '', 'quantity' => 1], ['service_id' => '', 'quantity' => 1]]); @endphp
<div class="page-head">
    <div>
        <div class="crumb"><a href="{{ route('orders.index') }}">Orders</a> /</div>
        <h1>New order</h1>
        <p>Pick the services. Each one that needs work creates a task for the right team.</p>
    </div>
</div>

<form method="POST" action="{{ route('orders.store') }}">
    @csrf
    <div class="grid grid-main">
        <div class="stack">
            <section class="card">
                <div class="card-head"><h2>Customer and event</h2></div>
                <div class="card-body form-grid">
                    <div class="field">
                        <label for="customer_name">Customer name</label>
                        <input id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required>
                        @error('customer_name')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="customer_phone">Phone</label>
                        <input id="customer_phone" name="customer_phone" value="{{ old('customer_phone') }}" placeholder="+971 50 000 0000" required>
                        @error('customer_phone')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="event_type">Event type</label>
                        <select id="event_type" name="event_type">
                            @foreach ($eventTypes as $type)
                                <option @selected(old('event_type') === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="event_date">Event date</label>
                        <input id="event_date" type="date" name="event_date" value="{{ old('event_date') }}" min="{{ today()->toDateString() }}" required>
                        @error('event_date')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="setup_time">Setup time</label>
                        <input id="setup_time" type="time" name="setup_time" value="{{ old('setup_time') }}">
                    </div>
                    <div class="field">
                        <label for="emirate">Emirate</label>
                        <select id="emirate" name="emirate">
                            @foreach ($emirates as $emirate)
                                <option @selected(old('emirate', 'Dubai') === $emirate)>{{ $emirate }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field span-2">
                        <label for="venue">Venue or hotel</label>
                        <input id="venue" name="venue" value="{{ old('venue') }}" placeholder="Hotel name and room, or villa area" required>
                        @error('venue')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field span-2">
                        <label for="maps_url">Google Maps link</label>
                        <input id="maps_url" type="url" name="maps_url" value="{{ old('maps_url') }}" placeholder="https://maps.google.com/...">
                        @error('maps_url')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="hotel_approval">Hotel approval</label>
                        <select id="hotel_approval" name="hotel_approval">
                            @foreach ($approvals as $approval)
                                <option value="{{ $approval->value }}" @selected(old('hotel_approval') === $approval->value)>{{ $approval->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field span-2">
                        <label for="instructions">Special instructions</label>
                        <textarea id="instructions" name="instructions" placeholder="Colours, guest count, access notes">{{ old('instructions') }}</textarea>
                    </div>
                </div>
            </section>
        </div>

        <div class="stack">
            <section class="card">
                <div class="card-head"><div><h2>Services</h2><p>Prices come from the catalog.</p></div></div>
                <div class="card-body stack" id="items">
                    @foreach ($oldItems as $i => $item)
                        <div class="grid" style="grid-template-columns: 1fr 76px; gap: 8px">
                            <div class="field">
                                <label for="item-{{ $i }}" @if ($i > 0) class="sr-only" @endif>Service</label>
                                <select id="item-{{ $i }}" name="items[{{ $i }}][service_id]">
                                    <option value="">Choose a service</option>
                                    @foreach ($services as $service)
                                        <option value="{{ $service->id }}" @selected((string) ($item['service_id'] ?? '') === (string) $service->id)>
                                            {{ $service->name }}{{ $service->createsTask() ? ' → '.$service->task_team->label() : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="qty-{{ $i }}" @if ($i > 0) class="sr-only" @endif>Qty</label>
                                <input id="qty-{{ $i }}" class="num" type="number" min="1" step="1" name="items[{{ $i }}][quantity]" value="{{ $item['quantity'] ?? 1 }}">
                            </div>
                        </div>
                    @endforeach
                    @error('items')<span class="error-text">{{ $message }}</span>@enderror
                    <button type="button" class="btn btn-sm" id="add-item"><x-icon name="plus"/> Another service</button>
                </div>
            </section>
            <button type="submit" class="btn btn-primary">Create order and tasks</button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.getElementById('add-item').addEventListener('click', (e) => {
    const rows = document.querySelectorAll('#items > .grid');
    const last = rows[rows.length - 1];
    const copy = last.cloneNode(true);
    const n = rows.length;
    copy.querySelectorAll('select, input').forEach((el) => {
        el.name = el.name.replace(/items\[\d+\]/, `items[${n}]`);
        el.id = el.id.replace(/\d+$/, n);
        if (el.tagName === 'SELECT') el.value = ''; else el.value = 1;
    });
    copy.querySelectorAll('label').forEach((l) => { l.htmlFor = l.htmlFor.replace(/\d+$/, n); l.classList.add('sr-only'); });
    last.after(copy);
});
</script>
@endpush
