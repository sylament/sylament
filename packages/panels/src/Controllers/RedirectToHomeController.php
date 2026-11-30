<?php

declare(strict_types=1);

namespace Sylament\Panels\Controllers;

use LogicException;
use Sylament\Panels\CurrentPanel;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * @internal
 */
final readonly class RedirectToHomeController
{
    public function __construct(
        private CurrentPanel $currentPanel,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function __invoke(Request $request): RedirectResponse
    {
        $panel = $this->currentPanel->get()
            ?? throw new LogicException('The home route must carry a `_sylament_panel` default that resolves to a registered panel.');

        $url = $panel->getRedirectUrl();
        $route = $request->attributes->getString('_route');

        if ($url === null || in_array($url, [
            $this->urlGenerator->generate($route, referenceType: UrlGeneratorInterface::ABSOLUTE_URL),
            $this->urlGenerator->generate($route),
        ], true)) {
            throw new NotFoundHttpException(sprintf('Panel "%s" has no page to redirect its home to.', $panel->getId()));
        }

        return new RedirectResponse($url);
    }
}
