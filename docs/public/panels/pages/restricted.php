<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Billing extends Page
{
    public function __construct(
        private readonly AuthorizationCheckerInterface $authorization,
    ) {}

    public function canAccess(): bool
    {
        return $this->authorization->isGranted('ROLE_ADMIN');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Text::make('Invoices'),
            ]);
    }
}

return Billing::class;
