<?php

declare(strict_types=1);

namespace App\Tests\Unit\Product\Domain\ValueObject;

use App\Product\Domain\Enum\Currency;
use App\Product\Domain\ValueObject\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testFromDecimalConvertsToMinorUnits(): void
    {
        $money = Money::fromDecimal('29.99', Currency::PLN);

        self::assertSame(2999, $money->getAmount());
        self::assertSame(Currency::PLN, $money->getCurrency());
    }

    public function testFromDecimalRoundsCorrectly(): void
    {
        $money = Money::fromDecimal('10.555', Currency::EUR);

        self::assertSame(1056, $money->getAmount());
    }

    public function testFromDecimalWholeNumber(): void
    {
        $money = Money::fromDecimal('100', Currency::USD);

        self::assertSame(10000, $money->getAmount());
    }

    public function testToDecimalFormatsCorrectly(): void
    {
        $money = new Money(2999, Currency::PLN);

        self::assertSame('29.99', $money->toDecimal());
    }

    public function testToDecimalZero(): void
    {
        $money = new Money(0, Currency::EUR);

        self::assertSame('0.00', $money->toDecimal());
    }

    public function testToDecimalEvenAmount(): void
    {
        $money = new Money(5000, Currency::USD);

        self::assertSame('50.00', $money->toDecimal());
    }

    public function testEqualsReturnsTrueForSameValues(): void
    {
        $a = new Money(1500, Currency::PLN);
        $b = new Money(1500, Currency::PLN);

        self::assertTrue($a->equals($b));
    }

    public function testEqualsReturnsFalseForDifferentAmount(): void
    {
        $a = new Money(1500, Currency::PLN);
        $b = new Money(2000, Currency::PLN);

        self::assertFalse($a->equals($b));
    }

    public function testEqualsReturnsFalseForDifferentCurrency(): void
    {
        $a = new Money(1500, Currency::PLN);
        $b = new Money(1500, Currency::EUR);

        self::assertFalse($a->equals($b));
    }

    public function testNegativeAmountThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Money(-1, Currency::PLN);
    }

    public function testFromDecimalInvalidStringThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Money::fromDecimal('abc', Currency::PLN);
    }
}

