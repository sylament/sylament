<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Checks;

use Sylament\Panels\Panel;
use Sylament\Panels\Resources\Resource;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\Garden;

/**
 * A resource that asks for a verified address whatever its panel does, on no panel the kernel registers.
 */
final class AskingGardenResource extends Resource
{
    protected static ?string $recordClass = Garden::class;

    protected static ?string $slug = 'asking-gardens';

    public static function isEmailVerificationRequired(Panel $panel): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('name')]);
    }

    public function getPages(): array
    {
        return ['index' => ListAskingGardens::route('/')];
    }
}
