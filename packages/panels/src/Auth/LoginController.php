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
 * Answers `GET` on a panel's login route: a visitor who is already signed in is sent on to the panel, as Filament's
 * `mount()` does, and anyone else gets the login page. The `POST` never arrives here: `form_login` takes it first.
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

        if ($panel instanceof Panel && $this->currentUser->getUser() instanceof UserInterface) {
            return new RedirectResponse($panel->getUrl());
        }

        return ($this->pages)($request);
    }
}
