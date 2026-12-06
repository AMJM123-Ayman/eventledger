<?php

namespace App\Actions;

use App\Enums\VatTreatment;
use App\Support\Money;

/**
 * Works out every line and the invoice totals from what the user typed.
 *
 * VAT is calculated per line on the amount after discount, then rounded, and the
 * invoice totals are plain sums of the rounded line amounts. That way the
 * printed lines always add up to the printed total.
 */
class InvoiceCalculator
{
    /**
     * @param  array<int, array{description: string, quantity: string, unit_price: string, discount?: string|null, vat_treatment: string, revenue_category?: string|null, service_id?: int|null}>  $lines
     * @return array{lines: array<int, array<string, mixed>>, subtotal: string, discount_total: string, vat_total: string, total: string}
     */
    public function calculate(array $lines): array
    {
        $result = [];
        $subtotal = $discountTotal = $vatTotal = $total = '0.00';

        foreach (array_values($lines) as $position => $line) {
            $treatment = VatTreatment::from($line['vat_treatment']);
            $gross = Money::mul(Money::of($line['quantity']), Money::of($line['unit_price']));
            $discount = Money::of($line['discount'] ?? '0');

            if (Money::compare($discount, $gross) === 1) {
                throw new \DomainException("Line {$position}: discount is larger than the line amount.");
            }

            $net = Money::sub($gross, $discount);
            $rate = Money::of($treatment->rate());
            $vat = Money::percent($net, $rate);

            $result[] = [
                'service_id' => $line['service_id'] ?? null,
                'position' => $position,
                'description' => $line['description'],
                'revenue_category' => ($line['revenue_category'] ?? null) ?: 'Other income',
                'quantity' => Money::of($line['quantity']),
                'unit_price' => Money::of($line['unit_price']),
                'discount' => $discount,
                'vat_treatment' => $treatment->value,
                'vat_rate' => $rate,
                'net_amount' => $net,
                'vat_amount' => $vat,
                'line_total' => Money::add($net, $vat),
            ];

            $subtotal = Money::add($subtotal, $gross);
            $discountTotal = Money::add($discountTotal, $discount);
            $vatTotal = Money::add($vatTotal, $vat);
            $total = Money::add($total, $net, $vat);
        }

        return [
            'lines' => $result,
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'vat_total' => $vatTotal,
            'total' => $total,
        ];
    }
}
