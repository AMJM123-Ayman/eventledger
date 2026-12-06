<?php

namespace App\Reports;

use App\Enums\InvoiceStatus;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every figure on the finance dashboard, read straight from the ledger tables.
 * Nothing is cached, so a payment or expense shows up on the next page load.
 *
 * Revenue is counted when an invoice is issued (accrual), net of VAT.
 * Cash collected is counted on the payment date. Both are shown, because an
 * owner needs to see what was earned and what actually came in.
 */
class FinanceReport
{
    public function __construct(private Period $period) {}

    public function summary(): array
    {
        $invoiced = Invoice::query()
            ->issued()
            ->whereBetween('issue_date', [$this->from(), $this->to()])
            ->selectRaw('COALESCE(SUM(total), 0) as total, COALESCE(SUM(vat_total), 0) as vat, COUNT(*) as count')
            ->first();

        $expenses = Expense::query()
            ->whereBetween('spent_on', [$this->from(), $this->to()])
            ->selectRaw('COALESCE(SUM(net_amount), 0) as net, COALESCE(SUM(vat_amount), 0) as vat')
            ->selectRaw('COALESCE(SUM(CASE WHEN order_id IS NOT NULL THEN net_amount ELSE 0 END), 0) as direct')
            ->first();

        $collected = Payment::query()
            ->whereBetween('paid_on', [$this->from(), $this->to()])
            ->sum('amount');

        $outstanding = Invoice::query()->withBalance()
            ->selectRaw('COALESCE(SUM(total - amount_paid), 0) as balance, COUNT(*) as count')
            ->first();

        $overdue = Invoice::query()->withBalance()
            ->where('due_date', '<', CarbonImmutable::today()->toDateString())
            ->selectRaw('COALESCE(SUM(total - amount_paid), 0) as balance, COUNT(*) as count')
            ->first();

        $revenue = Money::sub(Money::of($invoiced->total), Money::of($invoiced->vat));
        $expenseNet = Money::of($expenses->net);
        $directCosts = Money::of($expenses->direct);

        return [
            'revenue' => $revenue,
            'invoiced' => Money::of($invoiced->total),
            'invoice_count' => (int) $invoiced->count,
            'collected' => Money::of((string) $collected),
            'expenses' => $expenseNet,
            'direct_costs' => $directCosts,
            'gross_profit' => Money::sub($revenue, $directCosts),
            'net_profit' => Money::sub($revenue, $expenseNet),
            'net_margin' => Money::ratio(Money::sub($revenue, $expenseNet), $revenue),
            'vat_output' => Money::of($invoiced->vat),
            'vat_input' => Money::of($expenses->vat),
            'vat_payable' => Money::sub(Money::of($invoiced->vat), Money::of($expenses->vat)),
            'outstanding' => Money::of($outstanding->balance),
            'outstanding_count' => (int) $outstanding->count,
            'overdue' => Money::of($overdue->balance),
            'overdue_count' => (int) $overdue->count,
        ];
    }

    /**
     * Revenue, expenses, profit and cash in per bucket. Rows are bucketed in PHP
     * so the same code runs on MySQL, MariaDB and SQLite without date functions.
     */
    public function trend(): array
    {
        $buckets = $this->period->buckets();
        $empty = array_fill_keys(array_keys($buckets), '0.00');
        $revenue = $expenses = $cash = $empty;

        Invoice::query()->issued()
            ->whereBetween('issue_date', [$this->from(), $this->to()])
            ->get(['issue_date', 'total', 'vat_total'])
            ->each(function (Invoice $invoice) use (&$revenue) {
                $key = $this->period->bucketKey(CarbonImmutable::instance($invoice->issue_date));
                $revenue[$key] = Money::add($revenue[$key] ?? '0', $invoice->netRevenue());
            });

        Expense::query()
            ->whereBetween('spent_on', [$this->from(), $this->to()])
            ->get(['spent_on', 'net_amount'])
            ->each(function (Expense $expense) use (&$expenses) {
                $key = $this->period->bucketKey(CarbonImmutable::instance($expense->spent_on));
                $expenses[$key] = Money::add($expenses[$key] ?? '0', $expense->net_amount);
            });

        Payment::query()
            ->whereBetween('paid_on', [$this->from(), $this->to()])
            ->get(['paid_on', 'amount'])
            ->each(function (Payment $payment) use (&$cash) {
                $key = $this->period->bucketKey(CarbonImmutable::instance($payment->paid_on));
                $cash[$key] = Money::add($cash[$key] ?? '0', $payment->amount);
            });

        $profit = [];
        foreach (array_keys($buckets) as $key) {
            $profit[$key] = Money::sub($revenue[$key], $expenses[$key]);
        }

        return [
            'bucket' => $this->period->bucket(),
            'labels' => array_values($buckets),
            'revenue' => array_values($revenue),
            'expenses' => array_values($expenses),
            'profit' => array_values($profit),
            'cash_in' => array_values($cash),
        ];
    }

    /** @return Collection<int, array{label: string, amount: string}> */
    public function revenueByCategory(): Collection
    {
        return DB::table('invoice_lines')
            ->join('invoices', 'invoices.id', '=', 'invoice_lines.invoice_id')
            ->where('invoices.status', InvoiceStatus::Issued->value)
            ->whereBetween('invoices.issue_date', [$this->from(), $this->to()])
            ->groupBy('invoice_lines.revenue_category')
            ->selectRaw('invoice_lines.revenue_category as label, SUM(invoice_lines.net_amount) as amount')
            ->orderByDesc('amount')
            ->get()
            ->map(fn ($row) => ['label' => $row->label, 'amount' => Money::of((string) $row->amount)]);
    }

    /** @return Collection<int, array{label: string, amount: string}> */
    public function expensesByCategory(): Collection
    {
        return DB::table('expenses')
            ->join('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
            ->whereBetween('expenses.spent_on', [$this->from(), $this->to()])
            ->groupBy('expense_categories.name')
            ->selectRaw('expense_categories.name as label, SUM(expenses.net_amount) as amount')
            ->orderByDesc('amount')
            ->get()
            ->map(fn ($row) => ['label' => $row->label, 'amount' => Money::of((string) $row->amount)]);
    }

    /**
     * Events held in the period, ranked by profit. Revenue and cost are summed in
     * separate subqueries; joining both tables at once would multiply the rows.
     */
    public function mostProfitableEvents(int $limit = 5): Collection
    {
        $revenue = DB::table('invoices')
            ->where('status', InvoiceStatus::Issued->value)
            ->whereNotNull('order_id')
            ->groupBy('order_id')
            ->selectRaw('order_id, SUM(total - vat_total) as revenue');

        $costs = DB::table('expenses')
            ->whereNotNull('order_id')
            ->groupBy('order_id')
            ->selectRaw('order_id, SUM(net_amount) as costs');

        return Order::query()
            ->joinSub($revenue, 'r', 'r.order_id', '=', 'orders.id')
            ->leftJoinSub($costs, 'c', 'c.order_id', '=', 'orders.id')
            ->whereBetween('orders.event_date', [$this->from(), $this->to()])
            ->select('orders.id', 'orders.reference', 'orders.customer_name', 'orders.event_type', 'orders.event_date')
            ->selectRaw('r.revenue as revenue, COALESCE(c.costs, 0) as costs, r.revenue - COALESCE(c.costs, 0) as profit')
            ->orderByDesc('profit')
            ->limit($limit)
            ->get()
            ->map(function (Order $order) {
                $revenue = Money::of((string) $order->getAttribute('revenue'));
                $costs = Money::of((string) $order->getAttribute('costs'));
                $profit = Money::sub($revenue, $costs);

                return [
                    'order' => $order,
                    'revenue' => $revenue,
                    'costs' => $costs,
                    'profit' => $profit,
                    'margin' => Money::ratio($profit, $revenue),
                ];
            });
    }

    private function from(): string
    {
        return $this->period->from->toDateString();
    }

    private function to(): string
    {
        return $this->period->to->toDateString();
    }
}
