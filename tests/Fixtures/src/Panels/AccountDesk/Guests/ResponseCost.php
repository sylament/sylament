<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Symfony\Bridge\Doctrine\Middleware\Debug\DebugDataHolder;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Keeps what a password reset page had done when its response left, which a visitor could read off its time: whether it
 * had run a statement, and how many limiter windows it had written.
 */
final class ResponseCost
{
    public private(set) ?bool $ranStatement = null;

    public private(set) ?int $limiterWrites = null;

    public function __construct(
        #[Autowire(service: 'doctrine.debug_data_holder')]
        private readonly DebugDataHolder $collected,
        private readonly CountingLimiterStorage $limiters,
    ) {}

    #[AsEventListener(event: KernelEvents::RESPONSE)]
    public function onKernelResponse(ResponseEvent $event): void
    {
        if ($event->isMainRequest() && str_contains($event->getRequest()->getPathInfo(), '/password-reset/')) {
            $this->ranStatement = $this->collected->getData() !== [];
            $this->limiterWrites = $this->limiters->writes;
        }
    }
}
