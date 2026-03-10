<?php

declare(strict_types=1);

namespace App\Product\Infrastructure\Repository;

use App\Product\Domain\Entity\Product;
use App\Product\Domain\Enum\ProductStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

class ProductRepository
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    public function findBySku(string $sku): ?Product
    {
        return $this->entityManager->getRepository(Product::class)->findOneBy(['sku' => $sku]);
    }

    public function save(Product $product): void
    {
        $this->entityManager->persist($product);
        $this->entityManager->flush();
    }

    public function findPaginated(int $page, int $limit, ?ProductStatus $status): array
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('p')
            ->from(Product::class, 'p')
            ->orderBy('p.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        if ($status !== null) {
            $qb->andWhere('p.status = :status')
                ->setParameter('status', $status->value);
        } else {
            $qb->andWhere('p.status != :deleted')
                ->setParameter('deleted', ProductStatus::DELETED->value);
        }

        return $qb->getQuery()->getResult();
    }

    public function countFiltered(?ProductStatus $status): int
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('COUNT(p.id)')
            ->from(Product::class, 'p');

        if ($status !== null) {
            $qb->andWhere('p.status = :status')
                ->setParameter('status', $status->value);
        } else {
            $qb->andWhere('p.status != :deleted')
                ->setParameter('deleted', ProductStatus::DELETED->value);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}

