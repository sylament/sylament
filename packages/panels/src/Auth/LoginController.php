<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth;

use Sylament\Panels\Controllers\PageController;
use Sylament\Panels\CurrentPanel;
use Sylament\Panels\Panel;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Answers a request to a panel's login route that no authenticator took: a visitor who is fully signed in is sent on
 * to the panel, as Filament's `mount()` does, unless the firewall sent them here to re-authenticate. Anyone else,
 * a user the firewall only remembers included, gets the login page.
 *
 * @internal
 */
readonly class LoginController
{
    public function __construct(
        private PageController $pages,
        private CurrentPanel $currentPanel,
        private CurrentUser $currentUser,
    ) {}

    public function __invoke(Request $request): Response
    {
        $panel = $this->currentPanel->get();

        if ($panel instanceof Panel && $this->currentUser->getUser() instanceof UserInterface && $this->currentUser->isFullyAuthenticated() && $this->currentUser->getReAuthenticationAttribute() === null) {
            return new RedirectResponse($panel->getUrl());
        }

        return ($this->pages)($request);
    }
}
