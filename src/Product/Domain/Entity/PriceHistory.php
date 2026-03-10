<?php

declare(strict_types=1);

namespace App\Product\Domain\Entity;

use App\Product\Domain\ValueObject\Money;
use App\User\Domain\Entity\User;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'price_history')]
class PriceHistory
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[Groups(['product:detail'])]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Product::class, inversedBy: 'priceHistory')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Product $product;

    #[ORM\Embedded(class: Money::class, columnPrefix: 'previous_')]
    #[Groups(['product:detail'])]
    private Money $previousPrice;

    #[ORM\Embedded(class: Money::class, columnPrefix: 'new_')]
    #[Groups(['product:detail'])]
    private Money $newPrice;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['product:detail'])]
    private User $changedBy;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['product:detail'])]
    private \DateTimeImmutable $changedAt;

    public function __construct(
        Product $product,
        Money $previousPrice,
        Money $newPrice,
        User $changedBy,
    ) {
        $this->id = Uuid::v7();
        $this->product = $product;
        $this->previousPrice = $previousPrice;
        $this->newPrice = $newPrice;
        $this->changedBy = $changedBy;
        $this->changedAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getPreviousPrice(): Money
    {
        return $this->previousPrice;
    }

    public function getNewPrice(): Money
    {
        return $this->newPrice;
    }

    public function getChangedBy(): User
    {
        return $this->changedBy;
    }

    public function getChangedAt(): \DateTimeImmutable
    {
        return $this->changedAt;
    }
}

