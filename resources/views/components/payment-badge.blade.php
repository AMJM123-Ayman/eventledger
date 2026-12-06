@props(['invoice'])
@php $state = $invoice->paymentState(); @endphp
@if ($invoice->status === \App\Enums\InvoiceStatus::Draft)
    <span class="badge">Draft</span>
@elseif ($invoice->status === \App\Enums\InvoiceStatus::Void)
    <span class="badge plain muted">Void</span>
@else
    <span @class(['badge', 'ok' => $state === \App\Enums\PaymentState::Paid, 'warn' => $state === \App\Enums\PaymentState::Partial, 'bad' => $state === \App\Enums\PaymentState::Overdue, 'info' => $state === \App\Enums\PaymentState::Unpaid])>{{ $state->label() }}</span>
@endif
