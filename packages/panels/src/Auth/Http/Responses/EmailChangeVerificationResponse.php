<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Http\Responses;

use LogicException;
use Sylament\Panels\Auth\Http\Responses\Contracts\EmailChangeVerificationResponse as EmailChangeVerificationResponseContract;
use Sylament\Panels\CurrentPanel;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class EmailChangeVerificationResponse implements EmailChangeVerificationResponseContract
{
    public function __construct(
        private readonly CurrentPanel $currentPanel,
    ) {}

    public function toResponse(Request $request): Response
    {
        $panel = $this->currentPanel->get() ?? throw new LogicException('The request is on no panel, so it has no page to send the user to.');

        return new RedirectResponse($panel->getProfileUrl() ?? $panel->getUrl());
    }
}
