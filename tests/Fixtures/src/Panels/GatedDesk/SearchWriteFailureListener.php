<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedDesk;

use RuntimeException;
use Sylament\Panels\Twig\Components\GlobalSearch;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\UX\TwigComponent\Event\PreRenderEvent;
use Twig\Environment;

/**
 * On a main request asking `?fail_search_write`, fails while UX writes a global search's root element, between the two
 * listeners `LivePagePathListener` puts around that write, and answers the failure with the error page an application's
 * own listener would draw, holding a {@see TallyCounter}. A request without the query is left as it is.
 */
#[AutoconfigureTag('ux.twig_component.scoped_listener', ['metadata' => 'live'])]
final readonly class SearchWriteFailureListener
{
    public const string QUERY = 'fail_search_write';

    public function __construct(
        private RequestStack $requests,
        private Environment $twig,
    ) {}

    #[AsEventListener(event: PreRenderEvent::class)]
    public function onPreRender(PreRenderEvent $event): void
    {
        if ($event->getComponent() instanceof GlobalSearch && $this->requests->getMainRequest()?->query->has(self::QUERY) === true) {
            throw new RuntimeException('The global search’s root element fails to write.');
        }
    }

    #[AsEventListener(event: KernelEvents::EXCEPTION)]
    public function onException(ExceptionEvent $event): void
    {
        if ($event->isMainRequest() && $event->getRequest()->query->has(self::QUERY)) {
            $event->setResponse(new Response($this->twig->createTemplate("{{ component('Panels:TallyCounter') }}")->render()));
        }
    }
}
