<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * Sets a main request's `_locale` from its `?locale=` query before Symfony's `LocaleListener` (priority 16) reads it, as a route default
 * would; and, from `?switch_locale=`, the {@see LocaleSwitcher}'s locale alone once the controller is resolved, leaving the request's own,
 * as a boot callback calling only the switcher would. A request with neither query is left as it is.
 */
final readonly class LocaleQueryListener
{
    public function __construct(
        private LocaleSwitcher $localeSwitcher,
    ) {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 20)]
    public function onRequest(RequestEvent $event): void
    {
        $locale = $event->getRequest()->query->get('locale');

        if ($event->isMainRequest() && is_string($locale)) {
            $event->getRequest()->attributes->set('_locale', $locale);
        }
    }

    #[AsEventListener(event: KernelEvents::CONTROLLER)]
    public function onController(ControllerEvent $event): void
    {
        $locale = $event->getRequest()->query->get('switch_locale');

        if ($event->isMainRequest() && is_string($locale)) {
            $this->localeSwitcher->setLocale($locale);
        }
    }
}
