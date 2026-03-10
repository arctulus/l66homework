<?php

declare(strict_types=1);

namespace App\Product\Application\Service;

use App\Product\Application\DTO\CreateProductDTO;
use App\Product\Application\DTO\UpdateProductDTO;
use App\Product\Domain\Entity\Product;
use App\Product\Domain\Enum\Currency;
use App\Product\Domain\Enum\ProductStatus;
use App\Product\Domain\Event\ProductPriceChanged;
use App\Product\Domain\ValueObject\Money;
use App\Product\Infrastructure\Repository\ProductRepository;
use App\User\Domain\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class ProductService
{
    public function __construct(
        private ProductRepository      $productRepository,
        private MessageBusInterface    $eventBus,
        private EntityManagerInterface $entityManager,
        private Security               $security,
    ) {}

    public function create(CreateProductDTO $dto): Product
    {
        $this->ensureSkuIsUnique($dto->sku);

        $product = new Product(
            name: $dto->name,
            sku: $dto->sku,
            price: Money::fromDecimal((string) $dto->price, Currency::from($dto->currency)),
            status: ProductStatus::from($dto->status),
        );

        $this->productRepository->save($product);

        return $product;
    }

    public function update(Product $product, UpdateProductDTO $dto): Product
    {
        if ($product->isDeleted()) {
            throw new NotFoundHttpException(sprintf('Product "%s" not found.', $product->getId()));
        }

        if ($dto->version !== null) {
            $this->entityManager->lock($product, LockMode::OPTIMISTIC, $dto->version);
        }

        if ($dto->name !== null) {
            $product->updateName($dto->name);
        }

        if ($dto->price !== null || $dto->currency !== null) {
            $user = $this->security->getUser();

            if (!$user instanceof User) {
                throw new \LogicException('Price change requires an authenticated user.');
            }

            $previousPrice = $product->getPrice();
            $currency = $dto->currency !== null ? Currency::from($dto->currency) : $previousPrice->getCurrency();
            $newPrice = $dto->price !== null
                ? Money::fromDecimal((string) $dto->price, $currency)
                : new Money($previousPrice->getAmount(), $currency);

            $product->updatePrice($newPrice, $user);

            $this->eventBus->dispatch(new ProductPriceChanged(
                productId: $product->getId(),
                previousPrice: $previousPrice,
                newPrice: $newPrice,
                changedAt: new \DateTimeImmutable(),
            ));
        }

        if ($dto->status !== null) {
            $product->updateStatus(ProductStatus::from($dto->status));
        }

        try {
            $this->productRepository->save($product);
        } catch (\Throwable $e) {
            $this->entityManager->rollback();

            throw $e;
        }


        return $product;
    }

    public function delete(Product $product): void
    {
        $product->softDelete();
        $this->productRepository->save($product);
    }

    public function getPaginated(int $page, int $limit, ?string $status): array
    {
        $statusEnum = $status !== null ? ProductStatus::from($status) : null;
        $products = $this->productRepository->findPaginated($page, $limit, $statusEnum);
        $total = $this->productRepository->countFiltered($statusEnum);

        return [
            'items' => $products,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => (int) ceil($total / $limit),
        ];
    }

    private function ensureSkuIsUnique(string $sku): void
    {
        $existing = $this->productRepository->findBySku($sku);

        if ($existing === null || $existing->isDeleted()) {
            return;
        }

        throw new ConflictHttpException(sprintf('Product with SKU "%s" already exists.', $sku));
    }
}

