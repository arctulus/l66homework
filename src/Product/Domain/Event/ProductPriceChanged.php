<?php

declare(strict_types=1);

namespace App\Product\Domain\Event;

use App\Product\Domain\ValueObject\Money;
use Symfony\Component\Uid\Uuid;

final readonly class ProductPriceChanged
{
    public function __construct(
        public Uuid $productId,
        public Money $previousPrice,
        public Money $newPrice,
        public \DateTimeImmutable $changedAt,
    ) {}
}

