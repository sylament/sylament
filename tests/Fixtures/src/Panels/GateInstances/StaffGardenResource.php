<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GateInstances;

use Sylament\Forms\Components\TextInput;
use Sylament\Panels\Resources\RelationManagers\RelationGroup;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\ListGardens;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\SeedlingsRelationManager;

/**
 * A garden whose record page registers an open manager, the staff rows, and a group holding the staff rows beside the
 * open manager; the index is the garden list's own, since only its URL is read.
 */
final class StaffGardenResource extends Resource
{
    protected static ?string $recordClass = Garden::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'gardens';

    protected static bool $shouldRegisterNavigation = false;

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name'),
        ]);
    }

    public function getPages(): array
    {
        return [
            'index' => ListGardens::route('/'),
            'edit' => EditStaffGarden::route('/{record}/edit'),
        ];
    }

    public function getRelations(): array
    {
        return [
            'seedlings' => SeedlingsRelationManager::class,
            'staff' => StaffRowsRelationManager::class,
            'staffBeds' => RelationGroup::make('Staff beds', [StaffRowsRelationManager::class, SeedlingsRelationManager::class]),
        ];
    }
}
