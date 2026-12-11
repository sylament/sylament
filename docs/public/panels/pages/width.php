<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Pages\Page;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;
use Sylament\Support\Enums\Width;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class Guidelines extends Page
{
    protected Width|string|null $maxContentWidth = Width::Medium;

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Posting')
                    ->components([
                        Text::make('Be kind, and keep posts on topic.'),
                    ]),
            ]);
    }
}

return Guidelines::class;
