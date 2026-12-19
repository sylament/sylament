<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\HandedDossiers;

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Dossiers with a list page, a create page, a custom record page under `view` and an edit page, whose form names a
 * dossier's owner, so a create or a save may hand it to someone else.
 */
final class HandedDossierResource extends TitledResource
{
    protected static ?string $recordClass = Dossier::class;

    protected static ?string $slug = 'handed-dossiers';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title'),
            TextInput::make('owner'),
        ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListDossiers::route('/'),
            'create' => CreateDossier::route('/create'),
            'view' => ViewDossier::route('/{record}'),
            'edit' => EditDossier::route('/{record}/edit'),
        ];
    }
}
