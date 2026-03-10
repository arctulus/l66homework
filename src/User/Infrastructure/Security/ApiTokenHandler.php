<?php

declare(strict_types=1);

namespace App\User\Infrastructure\Security;

use App\User\Domain\Entity\ApiToken;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

final class ApiTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    public function getUserBadgeFrom(string $accessToken): UserBadge
    {
        $apiToken = $this->entityManager->getRepository(ApiToken::class)->findOneBy(['token' => $accessToken]);

        if ($apiToken === null) {
            throw new BadCredentialsException('Invalid API token.');
        }

        if ($apiToken->isExpired()) {
            throw new BadCredentialsException('API token has expired.');
        }

        return new UserBadge($apiToken->getUser()->getUserIdentifier());
    }
}

