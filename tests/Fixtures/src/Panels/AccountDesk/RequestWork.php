<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk;

use Closure;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Runs the work a test sets as the controller of the first request of its client, behind the request's own firewall and
 * rules, for a case about what one request leaves in the session for the next; the client's reboot forgets the work.
 */
#[AsController]
final class RequestWork
{
    /**
     * @var (Closure(): ?Response)|null
     */
    public ?Closure $work = null;

    #[AsEventListener(event: KernelEvents::CONTROLLER, priority: -1000)]
    public function onKernelController(ControllerEvent $event): void
    {
        $work = $this->work;

        if ($work instanceof Closure && $event->isMainRequest()) {
            $event->setController(static fn(): Response => $work() ?? new Response());
        }
    }
}
