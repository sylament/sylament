<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Actions\Action;
use Sylament\Panels\Pages\Page;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Workspace extends Page
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {}

    public function getHeaderActions(): array
    {
        return [
            Action::make('preferences')
                ->url(fn(): string => $this->urlGenerator->generate(
                    Preferences::getRouteName($this->getPanel()),
                )),
        ];
    }
}

#[AsLiveComponent]
final class Preferences extends Page
{
    protected static ?string $slug = 'account/preferences';
}

return Workspace::class;
