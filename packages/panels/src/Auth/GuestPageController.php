<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth;

use Sylament\Panels\Controllers\PageController;
use Sylament\Panels\CurrentPanel;
use Sylament\Panels\Panel;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Answers a panel's registration and password reset pages: a visitor who is fully signed in is sent on to the panel,
 * as Filament's `mount()` does, and anyone else, a user the firewall only remembers included, gets the page.
 *
 * @internal
 */
readonly class GuestPageController
{
    public function __construct(
        private PageController $pages,
        private CurrentPanel $currentPanel,
        private CurrentUser $currentUser,
    ) {}

    public function __invoke(Request $request): Response
    {
        $panel = $this->currentPanel->get();

        if ($panel instanceof Panel && $this->currentUser->isFullyAuthenticated()) {
            return new RedirectResponse($panel->getUrl());
        }

        try {
            return ($this->pages)($request);
        } catch (HttpException $exception) {
            $location = $exception->getHeaders()['Location'] ?? null;

            // A page has no response to answer while it mounts, so one that sends its visitor on throws the redirect.
            if ($exception->getStatusCode() !== Response::HTTP_FOUND || ! is_string($location)) {
                throw $exception;
            }

            return new RedirectResponse($location);
        }
    }
}
