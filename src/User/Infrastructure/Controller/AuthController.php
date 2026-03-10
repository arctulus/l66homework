<?php

declare(strict_types=1);

namespace App\User\Infrastructure\Controller;

use App\User\Domain\Entity\ApiToken;
use App\User\Domain\Entity\User;
use App\User\Infrastructure\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;

#[Route('/api/auth', name: 'api_auth_')]
#[OA\Tag(name: 'Auth')]
final readonly class AuthController
{
    public function __construct(
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private EntityManagerInterface $entityManager,
    ) {}

    #[Route('/register', name: 'register', methods: ['POST'])]
    #[OA\RequestBody(content: new OA\JsonContent(
        required: ['email', 'password'],
        properties: [
            new OA\Property(property: 'email', type: 'string', format: 'email'),
            new OA\Property(property: 'password', type: 'string', minLength: 6),
        ],
    ))]
    #[OA\Response(response: 201, description: 'User registered')]
    #[OA\Response(response: 409, description: 'Email already exists')]
    public function register(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;

        if ($email === null || $password === null) {
            throw new BadRequestHttpException('Email and password are required.');
        }

        if (strlen($password) < 6) {
            throw new BadRequestHttpException('Password must be at least 6 characters.');
        }

        if ($this->userRepository->findByEmail($email) !== null) {
            throw new ConflictHttpException('User with this email already exists.');
        }

        $user = new User($email, '');
        $hashedPassword = $this->passwordHasher->hashPassword($user, $password);
        $user = new User($email, $hashedPassword);

        $this->userRepository->save($user);

        return new JsonResponse([
            'id' => $user->getId()->toRfc4122(),
            'email' => $user->getEmail(),
        ], Response::HTTP_CREATED);
    }

    #[Route('/login', name: 'login', methods: ['POST'])]
    #[OA\RequestBody(content: new OA\JsonContent(
        required: ['email', 'password'],
        properties: [
            new OA\Property(property: 'email', type: 'string', format: 'email'),
            new OA\Property(property: 'password', type: 'string'),
        ],
    ))]
    #[OA\Response(response: 200, description: 'Login successful, returns API token')]
    #[OA\Response(response: 401, description: 'Invalid credentials')]
    public function login(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;

        if ($email === null || $password === null) {
            throw new BadRequestHttpException('Email and password are required.');
        }

        $user = $this->userRepository->findByEmail($email);

        if ($user === null || !$this->passwordHasher->isPasswordValid($user, $password)) {
            throw new BadCredentialsException('Invalid credentials.');
        }

        $apiToken = new ApiToken($user, new \DateTimeImmutable('+30 days'));
        $this->entityManager->persist($apiToken);
        $this->entityManager->flush();

        return new JsonResponse([
            'token' => $apiToken->getToken(),
            'expires_at' => $apiToken->getExpiresAt()->format(\DateTimeInterface::ATOM),
        ]);
    }
}

