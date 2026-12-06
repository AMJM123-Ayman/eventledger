<?php

namespace App\Reports;

use App\Models\Order;
use App\Support\Money;

/**
 * The money side of one event: what the customer is billed, net of VAT, and
 * every expense linked to this order, grouped by category.
 *
 * Costs come only from the expenses table. A purchase made for the event is
 * recorded there once and linked to the order, so it is counted once.
 */
class EventProfitability
{
    public function __construct(private Order $order) {}

    public function build(): array
    {
        $this->order->loadMissing(['invoices', 'expenses.category', 'items']);

        $invoices = $this->order->invoices->filter->isIssued();
        $revenue = Money::add('0', ...$invoices->map->netRevenue()->all());

        $quoted = Money::add('0', ...$this->order->items->map(
            fn ($item) => Money::mul($item->quantity, $item->unit_price)
        )->all());

        $costLines = $this->order->expenses
            ->groupBy(fn ($expense) => $expense->category->name)
            ->map(fn ($group, $category) => [
                'category' => $category,
                'amount' => Money::add('0', ...$group->pluck('net_amount')->all()),
                'expenses' => $group->sortBy('spent_on')->values(),
            ])
            ->sort(fn ($a, $b) => Money::compare($b['amount'], $a['amount']))
            ->values();

        $costs = Money::add('0', ...$costLines->pluck('amount')->all());
        $profit = Money::sub($revenue, $costs);

        return [
            'invoiced' => $invoices->isNotEmpty(),
            'revenue' => $revenue,
            'quoted' => $quoted,
            'cost_lines' => $costLines,
            'costs' => $costs,
            'profit' => $profit,
            'margin' => Money::ratio($profit, $revenue),
        ];
    }
}
