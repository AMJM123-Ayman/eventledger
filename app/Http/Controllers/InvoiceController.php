<?php

namespace App\Http\Controllers;

use App\Actions\IssueInvoice;
use App\Actions\SaveDraftInvoice;
use App\Actions\VoidInvoice;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\VatTreatment;
use App\Http\Requests\SaveInvoiceRequest;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('show', 'all');
        $search = trim((string) $request->query('q'));

        $invoices = Invoice::query()
            ->when($filter === 'draft', fn ($q) => $q->where('status', InvoiceStatus::Draft->value))
            ->when($filter === 'open', fn ($q) => $q->withBalance())
            ->when($filter === 'overdue', fn ($q) => $q->withBalance()->whereDate('due_date', '<', today()))
            ->when($filter === 'paid', fn ($q) => $q->issued()->whereColumn('amount_paid', '>=', 'total'))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('number', 'like', "%{$search}%")
                ->orWhere('customer_name', 'like', "%{$search}%")))
            ->orderByDesc('issue_date')->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('invoices.index', compact('invoices', 'filter', 'search'));
    }

    public function create(Request $request): View
    {
        $invoice = new Invoice([
            'issue_date' => today(),
            'due_date' => today()->addDays(config('ledger.default_payment_terms_days')),
            'terms' => 'Payment due within '.config('ledger.default_payment_terms_days').' days. Bank transfer details on request.',
        ]);
        $lines = [];

        // Starting from an order copies the customer and the agreed lines across.
        if ($order = Order::query()->with('items.service')->find($request->integer('order'))) {
            $invoice->fill([
                'order_id' => $order->id,
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
            ]);
            $lines = $order->items->map(fn ($item) => [
                'service_id' => $item->service_id,
                'description' => $item->description,
                'revenue_category' => $item->service?->revenue_category,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'discount' => '',
                'vat_treatment' => ($item->service?->vat_treatment ?? VatTreatment::Standard)->value,
            ])->all();
        }

        return $this->form($invoice, $lines);
    }

    public function store(SaveInvoiceRequest $request, SaveDraftInvoice $save): RedirectResponse
    {
        $invoice = $save->handle($request->user(), $request->validated());

        return redirect()->route('invoices.show', $invoice)->with('status', 'Draft saved. Check it, then issue it to give it a number.');
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['lines', 'order', 'payments.recorder', 'payments.reversal']);

        return view('invoices.show', [
            'invoice' => $invoice,
            'methods' => PaymentMethod::cases(),
            'paymentKey' => (string) Str::uuid(),
        ]);
    }

    public function edit(Invoice $invoice): View|RedirectResponse
    {
        if (! $invoice->isDraft()) {
            return redirect()->route('invoices.show', $invoice)->withErrors(['action' => 'Issued invoices cannot be edited.']);
        }

        $invoice->load('lines');

        return $this->form($invoice, $invoice->lines->map(fn ($line) => [
            'service_id' => $line->service_id,
            'description' => $line->description,
            'revenue_category' => $line->revenue_category,
            'quantity' => $line->quantity,
            'unit_price' => $line->unit_price,
            'discount' => $line->discount === '0.00' ? '' : $line->discount,
            'vat_treatment' => $line->vat_treatment->value,
        ])->all());
    }

    public function update(SaveInvoiceRequest $request, Invoice $invoice, SaveDraftInvoice $save): RedirectResponse
    {
        $save->handle($request->user(), $request->validated(), $invoice);

        return redirect()->route('invoices.show', $invoice)->with('status', 'Draft updated.');
    }

    public function issue(Request $request, Invoice $invoice, IssueInvoice $issue): RedirectResponse
    {
        $invoice = $issue->handle($request->user(), $invoice);

        return redirect()->route('invoices.show', $invoice)->with('status', "Issued as {$invoice->number}.");
    }

    public function void(Request $request, Invoice $invoice, VoidInvoice $void): RedirectResponse
    {
        $void->handle($request->user(), $invoice);

        return redirect()->route('invoices.show', $invoice)->with('status', 'Invoice voided. Its number stays in the series.');
    }

    public function print(Invoice $invoice): View
    {
        $invoice->load(['lines', 'payments']);

        return view('invoices.print', ['invoice' => $invoice, 'company' => config('ledger.company')]);
    }

    private function form(Invoice $invoice, array $lines): View
    {
        $services = Service::query()->active()->orderBy('name')->get();

        return view('invoices.form', [
            'invoice' => $invoice,
            'lines' => old('lines', $lines ?: [['description' => '', 'quantity' => '1', 'unit_price' => '', 'discount' => '', 'vat_treatment' => 'standard']]),
            'services' => $services,
            'orders' => Order::query()->orderByDesc('event_date')->limit(100)->get(['id', 'reference', 'customer_name']),
            'treatments' => VatTreatment::cases(),
            'catalog' => $services->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'price' => $s->unit_price,
                'category' => $s->revenue_category,
                'vat' => $s->vat_treatment->value,
            ])->values(),
            'rates' => collect(VatTreatment::cases())->mapWithKeys(fn ($t) => [$t->value => $t->rate()]),
        ]);
    }
}
