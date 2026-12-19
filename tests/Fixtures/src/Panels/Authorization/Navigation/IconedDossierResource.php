<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Navigation;

use BackedEnum;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Dossiers with a list page and a navigation icon, so an item can name the resource as its parent.
 */
final class IconedDossierResource extends TitledResource
{
    protected static ?string $recordClass = Dossier::class;

    protected static ?string $slug = 'iconed-dossiers';

    protected static string|BackedEnum|null $navigationIcon = 'support:star';

    public function getPages(): array
    {
        return [
            'index' => ListIconedDossiers::route('/'),
        ];
    }
}
