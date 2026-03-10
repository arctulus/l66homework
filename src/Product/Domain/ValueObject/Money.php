<?php

declare(strict_types=1);

namespace App\Product\Domain\ValueObject;

use App\Product\Domain\Enum\Currency;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Embeddable]
final readonly class Money
{
    #[ORM\Column(type: 'integer')]
    #[Groups(['product:list', 'product:detail'])]
    private int $amount;

    #[ORM\Column(length: 3, enumType: Currency::class)]
    #[Groups(['product:list', 'product:detail'])]
    private Currency $currency;

    public function __construct(int $amount, Currency $currency)
    {
        if ($amount < 0) {
            throw new \InvalidArgumentException('Monetary amount cannot be negative.');
        }

        $this->amount = $amount;
        $this->currency = $currency;
    }

    public static function fromDecimal(string $decimal, Currency $currency): self
    {
        if (!is_numeric($decimal)) {
            throw new \InvalidArgumentException(sprintf('Invalid monetary value: "%s".', $decimal));
        }

        return new self((int) round((float) $decimal * 100), $currency);
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function toDecimal(): string
    {
        return number_format($this->amount / 100, 2, '.', '');
    }

    public function getCurrency(): Currency
    {
        return $this->currency;
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }
}

