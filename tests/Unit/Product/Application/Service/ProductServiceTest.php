<?php

declare(strict_types=1);

namespace App\Tests\Unit\Product\Application\Service;

use App\Product\Application\DTO\CreateProductDTO;
use App\Product\Application\DTO\UpdateProductDTO;
use App\Product\Application\Service\ProductService;
use App\Product\Domain\Entity\Product;
use App\Product\Domain\Event\ProductPriceChanged;
use App\Product\Infrastructure\Repository\ProductRepository;
use App\User\Domain\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

final class ProductServiceTest extends TestCase
{
    private ProductService $service;
    private array $dispatchedMessages = [];
    private array $savedProducts = [];

    protected function setUp(): void
    {
        $this->savedProducts = [];
        $this->dispatchedMessages = [];

        $repository = $this->createMock(ProductRepository::class);

        $repository
            ->method('save')
            ->willReturnCallback(function (Product $product): void {
                $this->savedProducts[$product->getId()->toRfc4122()] = $product;
            });

        $repository
            ->method('findBySku')
            ->willReturnCallback(function (string $sku): ?Product {
                foreach ($this->savedProducts as $product) {
                    if ($product->getSku() === $sku) {
                        return $product;
                    }
                }
                return null;
            });

        $messageBus = $this->createMock(MessageBusInterface::class);
        $messageBus
            ->method('dispatch')
            ->willReturnCallback(function (object $message): Envelope {
                $this->dispatchedMessages[] = $message;
                return new Envelope($message);
            });

        $entityManager = $this->createMock(EntityManagerInterface::class);

        $security = $this->createMock(Security::class);
        $security
            ->method('getUser')
            ->willReturn(new User('test@test.pl', 'hashed'));

        $this->service = new ProductService(
            $repository,
            $messageBus,
            $entityManager,
            $security,
        );
    }

    public function testCreateProduct(): void
    {
        $product = $this->service->create(new CreateProductDTO('Myszka', 'MS-001', 49.99, 'PLN'));

        self::assertSame('Myszka', $product->getName());
        self::assertSame('MS-001', $product->getSku());
        self::assertSame(4999, $product->getPrice()->getAmount());
        self::assertArrayHasKey($product->getId()->toRfc4122(), $this->savedProducts);
    }

    public function testCreateDuplicateSkuThrowsConflict(): void
    {
        $this->service->create(new CreateProductDTO('First', 'DUP-001', 10.00, 'PLN'));

        $this->expectException(ConflictHttpException::class);

        $this->service->create(new CreateProductDTO('Second', 'DUP-001', 20.00, 'PLN'));
    }

    public function testUpdatePriceDispatchesEvent(): void
    {
        $product = $this->service->create(new CreateProductDTO('Test', 'EV-001', 50.00, 'EUR'));
        $this->dispatchedMessages = [];

        $this->service->update(
            $product,
            new UpdateProductDTO(price: 75.00),
        );

        self::assertCount(1, $this->dispatchedMessages);
        self::assertInstanceOf(ProductPriceChanged::class, $this->dispatchedMessages[0]);

        $event = $this->dispatchedMessages[0];
        self::assertSame(5000, $event->previousPrice->getAmount());
        self::assertSame(7500, $event->newPrice->getAmount());
        self::assertTrue($product->getId()->equals($event->productId));
    }

    public function testUpdateNameDoesNotDispatchEvent(): void
    {
        $product = $this->service->create(new CreateProductDTO('Old', 'NE-001', 10.00, 'PLN'));
        $this->dispatchedMessages = [];

        $this->service->update(
            $product,
            new UpdateProductDTO(name: 'New'),
        );

        self::assertCount(0, $this->dispatchedMessages);
    }

    public function testDeleteSoftDeletesProduct(): void
    {
        $product = $this->service->create(new CreateProductDTO('Del', 'DEL-001', 5.00, 'USD'));

        $this->service->delete($product);

        self::assertTrue($product->isDeleted());
    }

    public function testUpdateDeletedProductThrowsNotFound(): void
    {
        $product = $this->service->create(new CreateProductDTO('Gone', 'G-001', 1.00, 'PLN'));
        $this->service->delete($product);

        $this->expectException(NotFoundHttpException::class);

        $this->service->update($product, new UpdateProductDTO(name: 'Nope'));
    }
}

