<?php

declare(strict_types=1);

namespace Sylament\Actions\Twig;

use LogicException;
use Sylament\Actions\Contracts\InteractsWithActions;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\UX\TwigComponent\MountedComponent;

/**
 * Fails the live request whose host mounted a modal action and rendered without the Modals tag.
 *
 * @internal
 */
class ModalsRequirementListener
{
    private const string NO_RENDER_HEADER = 'X-Live-No-Render';

    public function onKernelResponse(ResponseEvent $event): void
    {
        $response = $event->getResponse();

        if (! $event->isMainRequest() || ! $response->isSuccessful() || $response->headers->has(self::NO_RENDER_HEADER)) {
            return;
        }

        $mounted = $event->getRequest()->attributes->get('_mounted_component');

        if (! $mounted instanceof MountedComponent) {
            return;
        }

        $host = $mounted->getComponent();

        if (! $host instanceof InteractsWithActions || $host->hasRenderedActionModals()) {
            return;
        }

        if ($host->getMountedActions() === [] || ! $host->mountedActionShouldOpenModal()) {
            return;
        }

        throw new LogicException(sprintf("%s mounted the [%s] action, whose modal needs <twig:SylamentActions:Modals /> in the component's template.", $host::class, $host->getMountedAction()?->getName()));
    }
}
