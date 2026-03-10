<?php

declare(strict_types=1);

namespace App\Product\Infrastructure\EventListener;

use Doctrine\ORM\OptimisticLockException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::EXCEPTION, priority: 100)]
final class ExceptionListener
{
    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if ($exception instanceof OptimisticLockException) {
            $event->setResponse(new JsonResponse(
                ['error' => 'Conflict: The resource was modified by another request. Please retry with the latest version.'],
                Response::HTTP_CONFLICT
            ));
            return;
        }

        if ($exception instanceof HttpExceptionInterface) {
            $message = $exception->getMessage();
            $decoded = json_decode($message, true);
            $body = $decoded !== null ? $decoded : ['error' => $message];

            $event->setResponse(new JsonResponse($body, $exception->getStatusCode()));
        }
    }
}

