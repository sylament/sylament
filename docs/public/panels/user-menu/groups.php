<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Actions\Action;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class UserMenuGroupsPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly UrlGeneratorInterface $urls,
    ) {}

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('warehouse')
            ->path('warehouse')
            ->userMenuItems([
                [
                    'help' => fn(): Action => Action::make('help')
                        ->url($this->urls->generate('app_help')),
                ],
                [
                    Action::make('status')
                        ->url('https://status.example.com')
                        ->sort(2),
                    Action::make('changelog')
                        ->url('https://changelog.example.com')
                        ->sort(1),
                ],
            ]);
    }
}

return UserMenuGroupsPanelProvider::class;
