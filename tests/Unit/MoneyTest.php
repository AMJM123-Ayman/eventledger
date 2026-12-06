<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    #[Test]
    public function it_adds_amounts_that_break_floating_point(): void
    {
        // 0.1 + 0.2 is 0.30000000000000004 in float.
        $this->assertSame('0.30', Money::add('0.10', '0.20'));
        $this->assertSame('1000000.01', Money::add('999999.99', '0.02'));
    }

    #[Test]
    public function it_rounds_half_away_from_zero(): void
    {
        $this->assertSame('0.01', Money::percent('0.10', '5'));      // 0.005
        $this->assertSame('0.00', Money::percent('0.09', '5'));      // 0.0045
        $this->assertSame('-0.01', Money::sub('0', '0.005'));
        $this->assertSame('11.03', Money::percent('220.50', '5'));   // 11.025
    }

    #[Test]
    public function it_normalises_database_sums(): void
    {
        $this->assertSame('3300.00', Money::of('3299.9999999999995'));
        $this->assertSame('5000.00', Money::of(5000));
        $this->assertSame('0.00', Money::of(null));
    }

    #[Test]
    public function it_formats_for_display(): void
    {
        $this->assertSame('AED 1,234,567.50', Money::format('1234567.5'));
        $this->assertSame('-250.00', Money::format('-250', withCurrency: false));
    }

    #[Test]
    public function it_gives_a_margin_or_null_when_there_is_no_revenue(): void
    {
        $this->assertSame('66.0', Money::ratio('3300', '5000'));
        $this->assertNull(Money::ratio('100', '0'));
    }

    #[Test]
    public function it_rejects_text_that_is_not_an_amount(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Money::of('12,50');
    }
}
