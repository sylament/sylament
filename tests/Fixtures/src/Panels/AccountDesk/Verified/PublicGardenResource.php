<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Panel;
use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Garden;

/**
 * A resource whose pages open to a user whose address is not verified.
 */
final class PublicGardenResource extends Resource
{
    protected static ?string $recordClass = Garden::class;

    protected static ?string $slug = 'public-gardens';

    public static function isEmailVerificationRequired(Panel $panel): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')]);
    }

    public function getPages(): array
    {
        return ['index' => ListPublicGardens::route('/')];
    }
}
