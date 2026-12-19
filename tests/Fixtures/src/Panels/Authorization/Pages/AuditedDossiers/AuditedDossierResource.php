<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\AuditedDossiers;

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Entity\Dossier;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\TitledResource;

/**
 * Dossiers with a list page, an edit page whose form hands a dossier to another owner, and their folios managed on a
 * page of their own, which an auditor may open on any dossier while only its owner may edit it, and nobody one titled
 * "Sealed", which the resource refuses to edit on top of the voter's answer.
 */
final class AuditedDossierResource extends TitledResource
{
    public const string SEALED = 'Sealed';

    protected static ?string $recordClass = Dossier::class;

    protected static ?string $slug = 'audited-dossiers';

    public function canEdit(object $record): bool
    {
        return $record instanceof Dossier && $record->title !== self::SEALED && parent::canEdit($record);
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
            'edit' => EditDossier::route('/{record}/edit'),
            'folios' => ManageFolios::route('/{record}/folios'),
        ];
    }
}
