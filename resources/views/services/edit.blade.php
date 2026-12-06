@extends('layouts.app')
@section('title', 'Edit '.$service->name)

@section('content')
<div class="page-head">
    <div>
        <div class="crumb"><a href="{{ route('services.index') }}">Services &amp; prices</a> /</div>
        <h1>{{ $service->name }}</h1>
        <p>A new price applies to new orders. Orders already placed keep the price they were agreed at.</p>
    </div>
</div>

<section class="card" style="max-width: 620px">
    <form method="POST" action="{{ route('services.update', $service) }}" class="card-body stack">
        @csrf @method('PUT')
        @include('services._fields')
        <input type="hidden" name="is_active" value="0">
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active))> Offer this service on new orders and invoices</label>
        <div class="form-actions" style="margin-top: 0">
            <a class="btn" href="{{ route('services.index') }}">Cancel</a>
            <button type="submit" class="btn btn-primary">Save</button>
        </div>
    </form>
</section>
@endsection
