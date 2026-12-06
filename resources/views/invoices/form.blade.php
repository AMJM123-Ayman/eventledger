@extends('layouts.app')
@section('title', $invoice->exists ? 'Edit draft' : 'New invoice')

@section('content')
<div class="page-head">
    <div>
        <div class="crumb"><a href="{{ route('invoices.index') }}">Invoices</a> /</div>
        <h1>{{ $invoice->exists ? 'Edit draft' : 'New invoice' }}</h1>
        <p>Pick from the catalog or type any line. Totals are worked out again on the server when you save.</p>
    </div>
</div>

<form method="POST" action="{{ $invoice->exists ? route('invoices.update', $invoice) : route('invoices.store') }}" id="invoice-form">
    @csrf
    @if ($invoice->exists) @method('PUT') @endif

    <section class="card" style="margin-bottom: 16px">
        <div class="card-head"><h2>Customer</h2></div>
        <div class="card-body form-grid">
            <div class="field">
                <label for="customer_name">Bill to</label>
                <input id="customer_name" name="customer_name" value="{{ old('customer_name', $invoice->customer_name) }}" required>
                @error('customer_name')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="order_id">Linked order</label>
                <select id="order_id" name="order_id">
                    <option value="">None</option>
                    @foreach ($orders as $order)
                        <option value="{{ $order->id }}" @selected((string) old('order_id', $invoice->order_id) === (string) $order->id)>{{ $order->reference }} &middot; {{ $order->customer_name }}</option>
                    @endforeach
                </select>
                <span class="hint">Linking makes this invoice count as the event's revenue.</span>
            </div>
            <div class="field">
                <label for="customer_phone">Phone</label>
                <input id="customer_phone" name="customer_phone" value="{{ old('customer_phone', $invoice->customer_phone) }}">
            </div>
            <div class="field">
                <label for="customer_trn">Customer TRN</label>
                <input id="customer_trn" name="customer_trn" inputmode="numeric" maxlength="15" value="{{ old('customer_trn', $invoice->customer_trn) }}" placeholder="Only for VAT-registered businesses">
                @error('customer_trn')<span class="error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="issue_date">Issue date</label>
                <input id="issue_date" type="date" name="issue_date" value="{{ old('issue_date', $invoice->issue_date?->toDateString()) }}" required>
            </div>
            <div class="field">
                <label for="due_date">Due date</label>
                <input id="due_date" type="date" name="due_date" value="{{ old('due_date', $invoice->due_date?->toDateString()) }}" required>
                @error('due_date')<span class="error">{{ $message }}</span>@enderror
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-head" style="flex-wrap: wrap">
            <div><h2>Lines</h2><p>Discount is an amount off the line. VAT is worked out on what is left.</p></div>
            <div class="period">
                <label class="small muted" for="catalog-pick">Add from catalog</label>
                <select class="input" id="catalog-pick" style="width: 240px">
                    <option value="">Choose a service</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}">{{ $service->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table lines-editor">
                <thead>
                <tr>
                    <th class="col-desc">Description</th>
                    <th class="col-qty right">Qty</th>
                    <th class="col-num right">Unit price</th>
                    <th class="col-num right">Discount</th>
                    <th class="col-vat">VAT</th>
                    <th class="right">Amount</th>
                    <th><span class="sr-only">Remove</span></th>
                </tr>
                </thead>
                <tbody id="lines">
                @foreach (array_values($lines) as $i => $line)
                    <tr class="line">
                        <td class="col-desc">
                            <input type="hidden" name="lines[{{ $i }}][service_id]" value="{{ $line['service_id'] ?? '' }}" data-k="service_id">
                            <input type="hidden" name="lines[{{ $i }}][revenue_category]" value="{{ $line['revenue_category'] ?? '' }}" data-k="revenue_category">
                            <input class="input" name="lines[{{ $i }}][description]" value="{{ $line['description'] ?? '' }}" data-k="description" aria-label="Description">
                            @error("lines.$i.description")<div class="error-text">{{ $message }}</div>@enderror
                        </td>
                        <td>
                            <input class="input num" name="lines[{{ $i }}][quantity]" value="{{ $line['quantity'] ?? '1' }}" inputmode="decimal" data-k="quantity" aria-label="Quantity">
                            @error("lines.$i.quantity")<div class="error-text">{{ $message }}</div>@enderror
                        </td>
                        <td>
                            <input class="input num" name="lines[{{ $i }}][unit_price]" value="{{ $line['unit_price'] ?? '' }}" inputmode="decimal" data-k="unit_price" aria-label="Unit price">
                            @error("lines.$i.unit_price")<div class="error-text">{{ $message }}</div>@enderror
                        </td>
                        <td>
                            <input class="input num" name="lines[{{ $i }}][discount]" value="{{ $line['discount'] ?? '' }}" inputmode="decimal" data-k="discount" placeholder="0.00" aria-label="Discount">
                            @error("lines.$i.discount")<div class="error-text">{{ $message }}</div>@enderror
                        </td>
                        <td>
                            <select class="input" name="lines[{{ $i }}][vat_treatment]" data-k="vat_treatment" aria-label="VAT">
                                @foreach ($treatments as $t)
                                    <option value="{{ $t->value }}" @selected(($line['vat_treatment'] ?? 'standard') === $t->value)>{{ $t->label() }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="line-total" data-out>0.00</td>
                        <td><button type="button" class="btn btn-sm btn-icon remove" data-remove aria-label="Remove line"><x-icon name="x"/></button></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-body" style="display: flex; gap: 24px; flex-wrap: wrap; align-items: flex-start">
            <button type="button" class="btn btn-sm" id="add-line"><x-icon name="plus"/> Add line</button>
            <div class="totals" aria-live="polite">
                <div><span class="muted">Subtotal</span><span class="num" id="t-sub">0.00</span></div>
                <div><span class="muted">Discounts</span><span class="num" id="t-disc">0.00</span></div>
                <div><span class="muted">VAT</span><span class="num" id="t-vat">0.00</span></div>
                <div class="grand"><span>Total</span><span class="num" id="t-total">AED 0.00</span></div>
            </div>
        </div>
    </section>

    <section class="card mt">
        <div class="card-body form-grid">
            <div class="field">
                <label for="notes">Notes to customer</label>
                <textarea id="notes" name="notes">{{ old('notes', $invoice->notes) }}</textarea>
            </div>
            <div class="field">
                <label for="terms">Payment terms</label>
                <textarea id="terms" name="terms">{{ old('terms', $invoice->terms) }}</textarea>
            </div>
        </div>
    </section>

    <div class="form-actions">
        <a class="btn" href="{{ $invoice->exists ? route('invoices.show', $invoice) : route('invoices.index') }}">Cancel</a>
        <button type="submit" class="btn btn-primary">Save draft</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const catalog = @json($catalog);
    const rates = @json($rates);
    const body = document.getElementById('lines');

    // The preview counts in whole fils (hundredths) so it never shows float noise.
    // The server does the real calculation with bcmath when the form is saved.
    const toFils = (v) => {
        const m = String(v ?? '').trim().match(/^(\d*)(?:\.(\d{0,2}))?/);
        if (!m || (m[1] === '' && !m[2])) return 0;
        return Number(m[1] || 0) * 100 + Number((m[2] || '').padEnd(2, '0'));
    };
    const roundDiv = (n, d) => Math.sign(n) * Math.floor((Math.abs(n) * 2 + d) / (2 * d));
    const fmt = (f) => (f < 0 ? '-' : '') + (Math.abs(f) / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const blank = (k) => (k === 'quantity' ? '1' : k === 'vat_treatment' ? 'standard' : '');

    function recalc() {
        let sub = 0, disc = 0, vat = 0;
        body.querySelectorAll('tr.line').forEach((row) => {
            const get = (k) => row.querySelector(`[data-k="${k}"]`).value;
            const gross = roundDiv(toFils(get('quantity')) * toFils(get('unit_price')), 100);
            const d = toFils(get('discount'));
            const net = gross - d;
            const v = roundDiv(net * toFils(rates[get('vat_treatment')]), 10000);
            sub += gross; disc += d; vat += v;
            row.querySelector('[data-out]').textContent = fmt(net + v);
        });
        document.getElementById('t-sub').textContent = fmt(sub);
        document.getElementById('t-disc').textContent = disc ? '-' + fmt(disc) : '0.00';
        document.getElementById('t-vat').textContent = fmt(vat);
        document.getElementById('t-total').textContent = 'AED ' + fmt(sub - disc + vat);
    }

    function renumber() {
        body.querySelectorAll('tr.line').forEach((row, i) => {
            row.querySelectorAll('[name]').forEach((el) => el.name = el.name.replace(/lines\[\d+\]/, `lines[${i}]`));
        });
    }

    function addLine(values = {}) {
        const rows = body.querySelectorAll('tr.line');
        const copy = rows[rows.length - 1].cloneNode(true);
        copy.querySelectorAll('.error-text').forEach((e) => e.remove());
        copy.querySelectorAll('[data-k]').forEach((el) => el.value = values[el.dataset.k] ?? blank(el.dataset.k));
        body.appendChild(copy);
        renumber();
        recalc();
        copy.querySelector('[data-k="description"]').focus();
    }

    document.getElementById('add-line').addEventListener('click', () => addLine());

    document.getElementById('catalog-pick').addEventListener('change', (e) => {
        const s = catalog.find((c) => String(c.id) === e.target.value);
        if (!s) return;
        const values = { service_id: s.id, description: s.name, unit_price: s.price, revenue_category: s.category, vat_treatment: s.vat, quantity: '1', discount: '' };
        const rows = body.querySelectorAll('tr.line');
        const last = rows[rows.length - 1];
        const lastEmpty = !last.querySelector('[data-k="description"]').value && !last.querySelector('[data-k="unit_price"]').value;
        if (lastEmpty) {
            last.querySelectorAll('[data-k]').forEach((el) => el.value = values[el.dataset.k] ?? el.value);
            recalc();
        } else {
            addLine(values);
        }
        e.target.value = '';
    });

    body.addEventListener('click', (e) => {
        if (!e.target.closest('[data-remove]')) return;
        const row = e.target.closest('tr');
        if (body.querySelectorAll('tr.line').length === 1) {
            row.querySelectorAll('[data-k]').forEach((el) => el.value = blank(el.dataset.k));
        } else {
            row.remove();
        }
        renumber();
        recalc();
    });

    // A description typed by hand means the line is no longer that catalog item.
    body.addEventListener('input', (e) => {
        if (e.target.dataset.k === 'description') {
            e.target.closest('tr').querySelector('[data-k="service_id"]').value = '';
        }
        recalc();
    });
    body.addEventListener('change', recalc);

    recalc();
})();
</script>
@endpush
