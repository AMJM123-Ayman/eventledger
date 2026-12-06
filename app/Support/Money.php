<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Money math on decimal strings, two decimal places, never floats.
 *
 * bcmath truncates instead of rounding, so every result that drops precision
 * goes through round(), which rounds half away from zero (0.005 -> 0.01).
 */
final class Money
{
    private const SCALE = 2;

    private const WORK_SCALE = 6;

    public static function of(string|int|null $value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }

        $value = trim((string) $value);

        // SQLite hands back SUM() results like "3299.9999999999995" or "1.0E-3".
        if (str_contains(strtolower($value), 'e')) {
            $value = sprintf('%.6F', (float) $value);
        }

        if (! preg_match('/^-?\d+(\.\d+)?$/', $value)) {
            throw new InvalidArgumentException("Not a money amount: {$value}");
        }

        return self::round($value);
    }

    public static function add(string ...$amounts): string
    {
        $sum = '0';
        foreach ($amounts as $amount) {
            $sum = bcadd($sum, self::of($amount), self::WORK_SCALE);
        }

        return self::round($sum);
    }

    public static function sub(string $a, string $b): string
    {
        return self::round(bcsub(self::of($a), self::of($b), self::WORK_SCALE));
    }

    public static function mul(string $amount, string $factor): string
    {
        return self::round(bcmul($amount, $factor, self::WORK_SCALE));
    }

    /** $rate is a percentage, e.g. "5" or "5.00". */
    public static function percent(string $amount, string $rate): string
    {
        return self::round(bcdiv(bcmul($amount, $rate, self::WORK_SCALE), '100', self::WORK_SCALE));
    }

    public static function compare(string $a, string $b): int
    {
        return bccomp(self::of($a), self::of($b), self::SCALE);
    }

    public static function isZero(string $amount): bool
    {
        return self::compare($amount, '0') === 0;
    }

    public static function isPositive(string $amount): bool
    {
        return self::compare($amount, '0') === 1;
    }

    public static function max(string $a, string $b): string
    {
        return self::compare($a, $b) >= 0 ? self::of($a) : self::of($b);
    }

    /** Share of $part in $whole as a percentage with one decimal, or null when $whole is zero. */
    public static function ratio(string $part, string $whole): ?string
    {
        if (self::isZero($whole)) {
            return null;
        }

        $value = bcdiv(bcmul(self::of($part), '100', self::WORK_SCALE), self::of($whole), self::WORK_SCALE);
        $nudge = str_starts_with($value, '-') ? '-0.05' : '0.05';

        return bcadd($value, $nudge, 1);
    }

    public static function format(string|int|null $amount, bool $withCurrency = true): string
    {
        $value = self::of($amount);
        $negative = str_starts_with($value, '-');
        [$whole, $fraction] = explode('.', ltrim($value, '-'));
        $whole = strrev(implode(',', str_split(strrev($whole), 3)));
        $text = ($negative ? '-' : '').$whole.'.'.$fraction;

        return $withCurrency ? 'AED '.$text : $text;
    }

    private static function round(string $value): string
    {
        $nudge = str_starts_with($value, '-') ? '-0.005' : '0.005';
        $rounded = bcadd($value, $nudge, self::SCALE);

        return $rounded === '-0.00' ? '0.00' : $rounded;
    }
}
