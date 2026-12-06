@props(['done', 'total'])
@php $pct = $total > 0 ? round($done / $total * 100) : 0; @endphp
<div class="progress {{ $total > 0 && $done === $total ? 'done' : '' }}" title="{{ $done }} of {{ $total }} tasks ready">
    <div class="bar"><span style="width: {{ $pct }}%"></span></div>
    <small>{{ $done }}/{{ $total }}</small>
</div>
