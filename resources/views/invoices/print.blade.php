<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->displayNumber() }}</title>
    <style>
        @page { size: A4; margin: 16mm; }
        body { font-family: "Segoe UI", Arial, sans-serif; font-size: 12.5px; color: #1b1a17; margin: 0; }
        .page { max-width: 780px; margin: 24px auto; padding: 0 16px; }
        header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0d5c55; padding-bottom: 16px; }
        h1 { margin: 0; font-size: 22px; letter-spacing: .02em; }
        .muted { color: #6f6a61; }
        .right { text-align: right; }
        .meta { display: flex; justify-content: space-between; margin: 22px 0; gap: 24px; }
        .meta h3 { margin: 0 0 4px; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: #6f6a61; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: #6f6a61; border-bottom: 1px solid #d6d2c8; padding: 8px 6px; }
        td { padding: 9px 6px; border-bottom: 1px solid #ece9e2; font-variant-numeric: tabular-nums; }
        th.right, td.right { text-align: right; }
        .totals { width: 280px; margin: 16px 0 0 auto; }
        .totals div { display: flex; justify-content: space-between; padding: 4px 0; }
        .totals .grand { border-top: 2px solid #1b1a17; margin-top: 6px; padding-top: 8px; font-size: 15px; font-weight: 700; }
        footer { margin-top: 36px; font-size: 11.5px; color: #6f6a61; border-top: 1px solid #ece9e2; padding-top: 12px; }
        .toolbar { text-align: right; margin: 12px auto; max-width: 780px; padding: 0 16px; }
        .toolbar button { font: inherit; padding: 7px 14px; border-radius: 6px; border: 1px solid #0d5c55; background: #0d5c55; color: #fff; cursor: pointer; }
        .stamp { display: inline-block; margin-top: 6px; padding: 2px 8px; border: 1.5px solid #b23c2b; color: #b23c2b; font-weight: 700; letter-spacing: .1em; }
        @media print { .toolbar { display: none; } .page { margin: 0; padding: 0; } }
    </style>
</head>
<body>
<div class="toolbar"><button type="button" onclick="window.print()">Print or save as PDF</button></div>
<div class="page">
    <header>
        <div>
            <strong style="font-size: 16px">{{ $company['name'] }}</strong>
            <div class="muted">{{ $company['address'] }}</div>
            <div class="muted">TRN {{ $company['trn'] }}</div>
        </div>
        <div class="right">
            <h1>TAX INVOICE</h1>
            <div><strong>{{ $invoice->displayNumber() }}</strong></div>
            @if ($invoice->status === \App\Enums\InvoiceStatus::Void)<div class="stamp">VOID</div>@endif
        </div>
    </header>

    <div class="meta">
        <div>
            <h3>Bill to</h3>
            <strong>{{ $invoice->customer_name }}</strong>
            @if ($invoice->customer_phone)<div>{{ $invoice->customer_phone }}</div>@endif
            @if ($invoice->customer_trn)<div>TRN {{ $invoice->customer_trn }}</div>@endif
        </div>
        <div class="right">
            <h3>Dates</h3>
            <div>Issued {{ $invoice->issue_date->format('j F Y') }}</div>
            <div>Due {{ $invoice->due_date->format('j F Y') }}</div>
        </div>
    </div>

    <table>
        <thead>
        <tr><th>Description</th><th class="right">Qty</th><th class="right">Unit price</th><th class="right">Discount</th><th class="right">Taxable</th><th class="right">VAT</th><th class="right">Amount (AED)</th></tr>
        </thead>
        <tbody>
        @foreach ($invoice->lines as $line)
            <tr>
                <td>{{ $line->description }}</td>
                <td class="right">{{ rtrim(rtrim($line->quantity, '0'), '.') }}</td>
                <td class="right">{{ \App\Support\Money::format($line->unit_price, false) }}</td>
                <td class="right">{{ \App\Support\Money::isZero($line->discount) ? '' : \App\Support\Money::format($line->discount, false) }}</td>
                <td class="right">{{ \App\Support\Money::format($line->net_amount, false) }}</td>
                <td class="right">{{ \App\Support\Money::format($line->vat_amount, false) }} <span class="muted">({{ $line->vat_treatment->label() }})</span></td>
                <td class="right">{{ \App\Support\Money::format($line->line_total, false) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div><span>Subtotal</span><span>{{ \App\Support\Money::format($invoice->subtotal, false) }}</span></div>
        @unless (\App\Support\Money::isZero($invoice->discount_total))
            <div><span>Discounts</span><span>-{{ \App\Support\Money::format($invoice->discount_total, false) }}</span></div>
        @endunless
        <div><span>Total excl. VAT</span><span>{{ \App\Support\Money::format($invoice->netRevenue(), false) }}</span></div>
        <div><span>VAT</span><span>{{ \App\Support\Money::format($invoice->vat_total, false) }}</span></div>
        <div class="grand"><span>Total</span><span>@money($invoice->total)</span></div>
        @if (\App\Support\Money::isPositive($invoice->amount_paid))
            <div><span>Paid</span><span>{{ \App\Support\Money::format($invoice->amount_paid, false) }}</span></div>
            <div><strong>Balance due</strong><strong>@money($invoice->balance())</strong></div>
        @endif
    </div>

    <footer>
        @if ($invoice->notes)<p>{!! nl2br(e($invoice->notes)) !!}</p>@endif
        @if ($invoice->terms)<p>{!! nl2br(e($invoice->terms)) !!}</p>@endif
    </footer>
</div>
</body>
</html>
