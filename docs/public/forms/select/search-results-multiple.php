<?php

declare(strict_types=1);

namespace App\Sylament\Resources\Authors;

use App\Directory\StaffDirectory;
use App\Entity\Author;
use Sylament\Forms\Components\Select;
use Sylament\Panels\Resources\Resource;
use Sylament\Schemas\Schema;

final class MultipleServerSearchAuthorResource extends Resource
{
    protected static ?string $recordClass = Author::class;

    public function __construct(
        private readonly StaffDirectory $staff,
    ) {}

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('reviewers')
                    ->multiple()
                    ->getSearchResultsUsing(
                        fn(string $search): array => $this->staff->search($search),
                    )
                    ->getOptionLabelsUsing(
                        fn(array $values): array => $this->staff->findNames($values),
                    ),
            ]);
    }
}

return MultipleServerSearchAuthorResource::class;
