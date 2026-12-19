<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use Sylament\Actions\AttachAction;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class AttachingTagsRelationManager extends RelationManager
{
    protected static string $relationship = 'tags';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
            ])
            ->headerActions([
                AttachAction::make(),
            ]);
    }

    protected function getAttachAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponse(
            'update',
            $this->getOwnerRecord(),
        );
    }
}

return AttachingTagsRelationManager::class;
