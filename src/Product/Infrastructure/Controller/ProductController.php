<?php

declare(strict_types=1);

namespace App\Product\Infrastructure\Controller;

use App\Product\Application\DTO\CreateProductDTO;
use App\Product\Application\DTO\UpdateProductDTO;
use App\Product\Application\Service\ProductRequestHandler;
use App\Product\Domain\Entity\Product;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/products', name: 'api_products_')]
#[OA\Tag(name: 'Products')]
final readonly class ProductController
{
    public function __construct(
        private ProductRequestHandler $requestHandler,
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1))]
    #[OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', default: 20))]
    #[OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['active', 'inactive', 'deleted']))]
    #[OA\Response(response: 200, description: 'Paginated product list')]
    public function list(Request $request): JsonResponse
    {
        return new JsonResponse($this->requestHandler->handleList($request), Response::HTTP_OK, [], true);
    }

    #[Route('/{id}', name: 'get', methods: ['GET'])]
    #[OA\Response(response: 200, description: 'Product details with price history')]
    #[OA\Response(response: 404, description: 'Product not found')]
    public function get(Product $product): JsonResponse
    {
        return new JsonResponse($this->requestHandler->handleGet($product), Response::HTTP_OK, [], true);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[OA\RequestBody(content: new OA\JsonContent(ref: new Model(type: CreateProductDTO::class)))]
    #[OA\Response(response: 201, description: 'Product created')]
    #[OA\Response(response: 400, description: 'Validation error')]
    #[OA\Response(response: 409, description: 'SKU already exists')]
    public function create(Request $request): JsonResponse
    {
        return new JsonResponse($this->requestHandler->handleCreate($request), Response::HTTP_CREATED, [], true);
    }

    #[Route('/{id}', name: 'update', methods: ['PATCH'])]
    #[OA\RequestBody(content: new OA\JsonContent(ref: new Model(type: UpdateProductDTO::class)))]
    #[OA\Response(response: 200, description: 'Product updated')]
    #[OA\Response(response: 404, description: 'Product not found')]
    #[OA\Response(response: 409, description: 'Concurrent modification conflict')]
    public function update(Product $product, Request $request): JsonResponse
    {
        return new JsonResponse($this->requestHandler->handleUpdate($product, $request), Response::HTTP_OK, [], true);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Response(response: 204, description: 'Product deleted')]
    #[OA\Response(response: 404, description: 'Product not found')]
    public function delete(Product $product): JsonResponse
    {
        $this->requestHandler->handleDelete($product);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}

