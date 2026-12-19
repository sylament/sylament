<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\VeiledDossiers;

use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Dossiers with a list page, a custom record page under `view` and an edit page, whose record pages share a band listing
 * both, whose resource refuses to view a dossier titled "Veiled" on top of the voter's answer, so its owner may edit it
 * but not view it, and whose form hands a dossier to another owner; their folios nested under them.
 */
final class VeiledDossierResource extends TitledResource
{
    public const string VEILED = 'Veiled';

    protected static ?string $recordClass = Dossier::class;

    protected static ?string $slug = 'veiled-dossiers';

    public function canView(object $record): bool
    {
        return $record instanceof Dossier && $record->title !== self::VEILED && parent::canView($record);
    }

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
            'view' => ViewDossier::route('/{record}'),
            'edit' => EditDossier::route('/{record}/edit'),
        ];
    }

    public function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([ViewDossier::class, EditDossier::class]);
    }
}
