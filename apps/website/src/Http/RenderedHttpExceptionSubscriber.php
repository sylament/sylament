<?php

declare(strict_types=1);

namespace Sylament\Website\Http;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Twig\Error\RuntimeError;

/**
 * Answers a client error (an HTTP exception below 500) that Twig wrapped while a template rendered
 * as that exception, before UX (priority 20) and the error listener (0) read it: a host's first
 * query often runs inside its template, so a preview's replayed writes or its `record` fail there,
 * and must answer the client error they throw rather than a 500. A server error stays wrapped.
 */
final readonly class RenderedHttpExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => ['onKernelException', 64]];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $throwable = $event->getThrowable();
        $previous = $throwable->getPrevious();

        if ($throwable instanceof RuntimeError && $previous instanceof HttpExceptionInterface && $previous->getStatusCode() < 500) {
            $event->setThrowable($previous);
        }
    }
}
