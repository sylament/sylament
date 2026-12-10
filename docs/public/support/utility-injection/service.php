<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Posts;

use App\Directory\StaffDirectory;
use App\Entity\Post;
use Sylament\Forms\Components\Select;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;

final class ReviewerPostResource extends Resource
{
    protected static ?string $recordClass = Post::class;

    public function __construct(
        private readonly StaffDirectory $staff,
    ) {}

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('reviewer')
                    ->options(fn(): array => $this->staff->all()),
            ]);
    }
}

return ReviewerPostResource::class;
