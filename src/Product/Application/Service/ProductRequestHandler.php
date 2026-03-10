<?php

declare(strict_types=1);

namespace App\Product\Application\Service;

use App\Product\Application\DTO\CreateProductDTO;
use App\Product\Application\DTO\UpdateProductDTO;
use App\Product\Domain\Entity\Product;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ProductRequestHandler
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly ValidatorInterface $validator,
        private readonly SerializerInterface $serializer,
    ) {}

    public function handleCreate(Request $request): string
    {
        $dto = $this->deserialize($request, CreateProductDTO::class);
        $this->validate($dto);

        $product = $this->productService->create($dto);

        return $this->serializeProduct($product, ['product:list']);
    }

    public function handleUpdate(Product $product, Request $request): string
    {
        $dto = $this->deserialize($request, UpdateProductDTO::class);
        $this->validate($dto);

        $product = $this->productService->update($product, $dto);

        return $this->serializeProduct($product, ['product:list']);
    }

    public function handleList(Request $request): string
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = min(100, max(1, (int) $request->query->get('limit', 20)));
        $status = $request->query->get('status');

        $result = $this->productService->getPaginated($page, $limit, $status);

        return $this->serializer->serialize([
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'limit' => $result['limit'],
            'pages' => $result['pages'],
        ], 'json', ['groups' => ['product:list']]);
    }

    public function handleDelete(Product $product): void
    {
        $this->productService->delete($product);
    }

    public function handleGet(Product $product): string
    {
        return $this->serializeProduct($product, ['product:detail']);
    }

    private function deserialize(Request $request, string $dtoClass): object
    {
        $content = $request->getContent();

        if ($content === '') {
            throw new BadRequestHttpException('Request body is empty.');
        }

        try {
            return $this->serializer->deserialize($content, $dtoClass, 'json');
        } catch (\Throwable $e) {
            throw new BadRequestHttpException(sprintf('Invalid request body: %s', $e->getMessage()));
        }
    }

    private function validate(object $dto): void
    {
        $violations = $this->validator->validate($dto);

        if (count($violations) === 0) {
            return;
        }

        $errors = [];
        foreach ($violations as $violation) {
            $errors[$violation->getPropertyPath()] = $violation->getMessage();
        }

        throw new BadRequestHttpException(json_encode(['errors' => $errors]));
    }

    private function serializeProduct(Product $product, array $groups): string
    {
        return $this->serializer->serialize($product, 'json', ['groups' => $groups]);
    }
}

