<?php

declare(strict_types=1);

namespace App\Product\Application\DTO;

use App\Product\Domain\Enum\Currency;
use App\Product\Domain\Enum\ProductStatus;
use Symfony\Component\Validator\Constraints as Assert;

final class CreateProductDTO
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public readonly string $name,

        #[Assert\NotBlank]
        #[Assert\Length(max: 100)]
        public readonly string $sku,

        #[Assert\NotBlank]
        #[Assert\Positive]
        public readonly float $price,

        #[Assert\NotBlank]
        #[Assert\Choice(callback: [Currency::class, 'values'])]
        public readonly string $currency,

        #[Assert\Choice(callback: [ProductStatus::class, 'values'])]
        public readonly string $status = ProductStatus::ACTIVE->value,
    ) {}
}

