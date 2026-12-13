<?php

declare(strict_types=1);

namespace Sylament\Actions\Twig;

use LogicException;
use Sylament\Actions\Contracts\InteractsWithActions;
use Symfony\UX\TwigComponent\Event\PostRenderEvent;

/**
 * Fails the render of a host that mounts a modal action without drawing the Modals tag.
 *
 * @internal
 */
class ModalsRequirementListener
{
    public function onPostRender(PostRenderEvent $event): void
    {
        $host = $event->getMountedComponent()->getComponent();

        if (! $host instanceof InteractsWithActions || $host->hasRenderedActionModals()) {
            return;
        }

        if ($host->getMountedActions() === [] || ! $host->mountedActionShouldOpenModal()) {
            return;
        }

        throw new LogicException(sprintf("%s mounted the [%s] action, whose modal needs <twig:SylamentActions:Modals /> in the component's template.", $host::class, $host->getMountedAction()?->getName()));
    }
}
