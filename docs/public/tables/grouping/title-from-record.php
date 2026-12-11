<?php

declare(strict_types=1);

namespace App\Enum;

use App\Entity\Post;
use Sylament\Support\Contracts\HasLabel;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Grouping\Group;
use Sylament\Tables\Table;

enum PostStatus: string implements HasLabel
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Published = 'published';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::InReview => 'In review',
            self::Published => 'Published',
        };
    }
}

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->groups([
        Group::make('status')
            ->getTitleFromRecordUsing(
                fn(Post $record): PostStatus => PostStatus::from(
                    $record->getStatus(),
                ),
            ),
    ]);
