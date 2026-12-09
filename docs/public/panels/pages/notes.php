<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use BackedEnum;
use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Notes extends Page
{
    protected static ?string $title = 'Team notes';

    protected static string|BackedEnum|null $navigationIcon = 'heroicons:document-text';

    protected ?string $subheading = 'What the team wrote down this week.';

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pinned')
                    ->components([
                        Text::make('Release notes go out on Friday.'),
                        Text::make('The staging database resets every night.'),
                    ]),
            ]);
    }
}

return Notes::class;
