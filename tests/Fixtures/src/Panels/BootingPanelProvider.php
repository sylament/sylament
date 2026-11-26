<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Schemas\Components\Text;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Panels\Pages\BootedTextPage;
use Sylament\Tests\Fixtures\Panels\Resources\ArticleResource;
use Sylament\Tests\Fixtures\Schemas\HookLog;

/**
 * A panel whose boot records `boot` into the {@see HookLog} and makes every text read, and every
 * table head itself, `Booted in <panel id>`, its page showing a text and its resource listing
 * articles; a `null` boot callback follows.
 */
final class BootingPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly HookLog $hookLog,
    ) {
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('panel-booting')
            ->path('panel-booting')
            ->pages([BootedTextPage::class])
            ->resources([ArticleResource::class])
            ->bootUsing(function (Panel $panel): void {
                $this->hookLog->record('boot');

                Text::configureUsing(static fn (Text $text): Text => $text->content("Booted in {$panel->getId()}"));
                Table::configureUsing(static fn (Table $table): Table => $table->heading("Booted in {$panel->getId()}"));
            })
            ->bootUsing(null);
    }
}
