<?php

namespace App\Reports;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

/** A closed date range plus the bucket size its charts are drawn in. */
final class Period
{
    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly string $preset = 'custom',
    ) {
        if ($to->lt($from)) {
            throw new \InvalidArgumentException('The end date is before the start date.');
        }
    }

    public static function fromPreset(string $preset, ?CarbonImmutable $today = null): self
    {
        $today ??= CarbonImmutable::today();

        return match ($preset) {
            'month' => new self($today->startOfMonth(), $today->endOfMonth()->startOfDay(), 'month'),
            'quarter' => new self($today->startOfQuarter(), $today->endOfQuarter()->startOfDay(), 'quarter'),
            'year' => new self($today->startOfYear(), $today->endOfYear()->startOfDay(), 'year'),
            default => new self($today->subMonths(11)->startOfMonth(), $today->endOfMonth()->startOfDay(), '12m'),
        };
    }

    /** Daily up to a month, weekly up to four months, monthly beyond. */
    public function bucket(): string
    {
        $days = $this->from->diffInDays($this->to) + 1;

        return match (true) {
            $days <= 31 => 'day',
            $days <= 124 => 'week',
            default => 'month',
        };
    }

    public function bucketKey(CarbonImmutable $date): string
    {
        return match ($this->bucket()) {
            'day' => $date->format('Y-m-d'),
            'week' => $date->startOfWeek()->format('Y-m-d'),
            default => $date->format('Y-m'),
        };
    }

    /** @return array<string, string> bucket key => chart label, in order */
    public function buckets(): array
    {
        $step = match ($this->bucket()) {
            'day' => '1 day',
            'week' => '1 week',
            default => '1 month',
        };

        $start = match ($this->bucket()) {
            'week' => $this->from->startOfWeek(),
            'month' => $this->from->startOfMonth(),
            default => $this->from,
        };

        $labels = [];
        foreach (CarbonPeriod::create($start, $step, $this->to) as $date) {
            $date = CarbonImmutable::instance($date);
            $labels[$this->bucketKey($date)] = match ($this->bucket()) {
                'day' => $date->format('j M'),
                'week' => 'w/c '.$date->format('j M'),
                default => $date->format('M y'),
            };
        }

        return $labels;
    }

    public function label(): string
    {
        return $this->from->format('j M Y').' to '.$this->to->format('j M Y');
    }
}
