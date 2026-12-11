<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts\RelationManagers;

use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

use function Symfony\Component\Translation\t;

#[AsLiveComponent]
final class TranslatedTitleTagsRelationManager extends RelationManager
{
    protected static string $relationship = 'tags';

    public static function getTitle(
        object $ownerRecord,
        string $pageClass,
    ): TranslatableInterface {
        return t('post.tags');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
            ]);
    }
}

return TranslatedTitleTagsRelationManager::class;
