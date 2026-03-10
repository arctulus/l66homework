<?php

declare(strict_types=1);

namespace App\Product\Application\DTO;

use App\Product\Domain\Enum\Currency;
use App\Product\Domain\Enum\ProductStatus;
use Symfony\Component\Validator\Constraints as Assert;

final class UpdateProductDTO
{
    public function __construct(
        #[Assert\Length(max: 255)]
        public readonly ?string $name = null,

        #[Assert\Positive]
        public readonly ?float $price = null,

        #[Assert\Choice(callback: [Currency::class, 'values'])]
        public readonly ?string $currency = null,

        #[Assert\Choice(callback: [ProductStatus::class, 'values'])]
        public readonly ?string $status = null,

        #[Assert\Positive]
        public readonly ?int $version = null,
    ) {}
}

