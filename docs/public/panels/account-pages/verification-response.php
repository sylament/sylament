<?php

declare(strict_types=1);

namespace App\Security;

use Sylament\Panels\Auth\Http\Responses\Contracts\EmailVerificationResponse;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsAlias(EmailVerificationResponse::class)]
final readonly class OnboardingResponse implements EmailVerificationResponse
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
    ) {}

    public function toResponse(Request $request): RedirectResponse
    {
        return new RedirectResponse(
            $this->urlGenerator->generate('app_onboarding'),
        );
    }
}

return OnboardingResponse::class;
