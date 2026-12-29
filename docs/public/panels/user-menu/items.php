<?php

declare(strict_types=1);

namespace App\Panels;

use Psr\Log\LoggerInterface;
use Sylament\Actions\Action;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Symfony\Bundle\SecurityBundle\Security;

final class UserMenuItemsPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly Security $security,
        private readonly LoggerInterface $logger,
    ) {}

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('newsroom')
            ->path('newsroom')
            ->userMenuItems([
                Action::make('announceMaintenance')
                    ->icon('heroicons:exclamation-triangle')
                    ->requiresConfirmation()
                    ->visible(
                        fn(): bool => $this->security->isGranted('ROLE_ADMIN'),
                    )
                    ->action(function (): void {
                        $this->logger->notice('Maintenance announced.');
                    }),
            ]);
    }
}

return UserMenuItemsPanelProvider::class;
