<?php

declare(strict_types=1);

namespace App\Tests\Unit\Product\Application\EventHandler;

use App\Product\Application\EventHandler\ProductPriceChangedHandler;
use App\Product\Domain\Enum\Currency;
use App\Product\Domain\Event\ProductPriceChanged;
use App\Product\Domain\ValueObject\Money;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Uuid;

final class ProductPriceChangedHandlerTest extends TestCase
{
    public function testHandlerLogsEvent(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects(self::once())
            ->method('info')
            ->with('Product price changed', self::callback(function (array $context): bool {
                return isset($context['product_id'])
                    && $context['previous_price'] === 5000
                    && $context['new_price'] === 7500
                    && $context['previous_currency'] === 'PLN'
                    && $context['new_currency'] === 'PLN';
            }));

        $handler = new ProductPriceChangedHandler($logger);

        $handler(new ProductPriceChanged(
            productId: Uuid::v7(),
            previousPrice: new Money(5000, Currency::PLN),
            newPrice: new Money(7500, Currency::PLN),
            changedAt: new \DateTimeImmutable(),
        ));
    }
}

