<?php

declare(strict_types=1);

namespace App\Product\Application\EventHandler;

use App\Product\Domain\Event\ProductPriceChanged;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class ProductPriceChangedHandler
{
    public function __construct(private readonly LoggerInterface $logger) {}

    public function __invoke(ProductPriceChanged $event): void
    {
        $this->logger->info('Product price changed', [
            'product_id' => $event->productId->toRfc4122(),
            'previous_price' => $event->previousPrice->getAmount(),
            'previous_currency' => $event->previousPrice->getCurrency()->value,
            'new_price' => $event->newPrice->getAmount(),
            'new_currency' => $event->newPrice->getCurrency()->value,
            'changed_at' => $event->changedAt->format(\DateTimeInterface::ATOM),
        ]);
    }
}

