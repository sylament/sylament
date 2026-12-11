<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Integrations extends Page {}

#[AsLiveComponent]
final class Webhooks extends Page
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {}

    public function getBreadcrumbs(): array
    {
        return [
            $this->urlGenerator->generate(
                Integrations::getRouteName($this->getPanel()),
            ) => 'Integrations',
            'Webhooks',
        ];
    }
}

return Webhooks::class;
