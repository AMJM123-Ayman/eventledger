<?php

namespace App\Enums;

/**
 * UAE VAT: standard rated lines carry 5%, zero-rated and exempt lines carry
 * none. They are kept apart because the VAT return reports them separately.
 */
enum VatTreatment: string
{
    case Standard = 'standard';
    case ZeroRated = 'zero_rated';
    case Exempt = 'exempt';

    public function rate(): string
    {
        return match ($this) {
            self::Standard => (string) config('ledger.vat_rate'),
            self::ZeroRated, self::Exempt => '0.00',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Standard '.rtrim(rtrim((string) config('ledger.vat_rate'), '0'), '.').'%',
            self::ZeroRated => 'Zero-rated',
            self::Exempt => 'Exempt',
        };
    }
}
