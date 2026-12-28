<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Http\Responses;

use LogicException;
use Sylament\Panels\Auth\CurrentUser;
use Sylament\Panels\Auth\Http\Responses\Contracts\EmailVerificationResponse as EmailVerificationResponseContract;
use Sylament\Panels\CurrentPanel;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

class EmailVerificationResponse implements EmailVerificationResponseContract
{
    use TargetPathTrait;

    public function __construct(
        private readonly CurrentPanel $currentPanel,
        private readonly CurrentUser $currentUser,
    ) {}

    public function toResponse(Request $request): Response
    {
        $panel = $this->currentPanel->get() ?? throw new LogicException('The request is on no panel, so it has no page to send the user to.');

        return new RedirectResponse($this->pullTargetPath($request) ?? $panel->getUrl());
    }

    /**
     * The page the firewall keeps for the user, once.
     */
    private function pullTargetPath(Request $request): ?string
    {
        $firewall = $this->currentUser->getFirewallName();

        if ($firewall === null || ! $request->hasSession()) {
            return null;
        }

        $path = $this->getTargetPath($request->getSession(), $firewall);
        $this->removeTargetPath($request->getSession(), $firewall);

        return $path;
    }
}
