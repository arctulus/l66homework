<?php

declare(strict_types=1);

namespace App\Product\Domain\Entity;

use App\Product\Domain\Enum\ProductStatus;
use App\Product\Domain\ValueObject\Money;
use App\User\Domain\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'products')]
class Product
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[Groups(['product:list', 'product:detail'])]
    private Uuid $id;

    #[ORM\Column(length: 255)]
    #[Groups(['product:list', 'product:detail'])]
    private string $name;

    #[ORM\Column(length: 100, unique: true)]
    #[Groups(['product:list', 'product:detail'])]
    private string $sku;

    #[ORM\Embedded(class: Money::class, columnPrefix: false)]
    #[Groups(['product:list', 'product:detail'])]
    private Money $price;

    #[ORM\Column(length: 20, enumType: ProductStatus::class)]
    #[Groups(['product:list', 'product:detail'])]
    private ProductStatus $status;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['product:list', 'product:detail'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['product:list', 'product:detail'])]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Version]
    #[ORM\Column(type: 'integer')]
    #[Groups(['product:list', 'product:detail'])]
    private int $version = 1;

    #[ORM\OneToMany(targetEntity: PriceHistory::class, mappedBy: 'product', cascade: ['persist'])]
    #[Groups(['product:detail'])]
    private Collection $priceHistory;

    public function __construct(
        string $name,
        string $sku,
        Money $price,
        ProductStatus $status = ProductStatus::ACTIVE,
    ) {
        $this->id = Uuid::v7();
        $this->name = $name;
        $this->sku = $sku;
        $this->price = $price;
        $this->status = $status;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->priceHistory = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function getPrice(): Money
    {
        return $this->price;
    }

    public function getStatus(): ProductStatus
    {
        return $this->status;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function getPriceHistory(): Collection
    {
        return $this->priceHistory;
    }

    public function updateName(string $name): void
    {
        $this->name = $name;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function updatePrice(Money $newPrice, User $changedBy): void
    {
        $previousPrice = $this->price;
        $this->price = $newPrice;
        $this->updatedAt = new \DateTimeImmutable();
        $this->priceHistory->add(new PriceHistory($this, $previousPrice, $newPrice, $changedBy));
    }

    public function updateStatus(ProductStatus $status): void
    {
        $this->status = $status;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function softDelete(): void
    {
        $this->status = ProductStatus::DELETED;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function isDeleted(): bool
    {
        return $this->status === ProductStatus::DELETED;
    }
}

